<?php

namespace App\Support\Backups;

use App\Models\CommercialTenant;
use Illuminate\Filesystem\Filesystem;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Str;
use PharData;
use RecursiveIteratorIterator;
use RuntimeException;
use SplFileInfo;
use Throwable;

class TenantBackupService
{
    private const TABLES = ['cms_addon_products', 'cms_addon_service_inquiries', 'cms_addon_orders'];

    private const MAX_ARCHIVE_BYTES = 2_000_000_000;

    public function create(CommercialTenant $tenant): string
    {
        $workspace = sys_get_temp_dir().'/cms-tenant-backup-'.Str::uuid();
        $this->makePrivateDirectory($workspace);

        try {
            $tables = [];
            $files = [];

            foreach (self::TABLES as $table) {
                if (! Schema::hasTable($table) || ! Schema::hasColumn($table, 'tenant_id')) {
                    throw new RuntimeException("Tenant backup table [{$table}] is not ready.");
                }

                $rows = DB::table($table)->where('tenant_id', $tenant->id)->orderBy('id')->get()
                    ->map(static fn ($row): array => (array) $row)
                    ->all();
                $tables[$table] = $rows;

                foreach ($rows as $row) {
                    $path = $row['download_path'] ?? null;
                    if (! filled($path)) {
                        continue;
                    }

                    $this->validateRelativePath($path);
                    $disk = Storage::disk('local');
                    if (! $disk->exists($path)) {
                        throw new RuntimeException("Tenant private file [{$path}] is missing; backup was stopped.");
                    }

                    $target = $workspace.'/private/'.$path;
                    $this->makePrivateDirectory(dirname($target));
                    $source = $disk->readStream($path);
                    $output = fopen($target, 'wb');

                    try {
                        if ($source === false || $output === false || stream_copy_to_stream($source, $output) === false) {
                            throw new RuntimeException("Could not copy tenant file [{$path}] into the backup.");
                        }
                    } finally {
                        if (is_resource($source)) {
                            fclose($source);
                        }
                        if (is_resource($output)) {
                            fclose($output);
                        }
                    }

                    chmod($target, 0600);
                    $files[$path] = hash_file('sha256', $target);
                }
            }

            ksort($files);
            $manifest = json_encode([
                'format' => 1,
                'created_at' => now()->toIso8601String(),
                'database_driver' => DB::connection()->getDriverName(),
                'tenant_id' => $tenant->id,
                'tenant_slug' => $tenant->slug,
                'tables' => $tables,
                'files' => $files,
            ], JSON_PRETTY_PRINT | JSON_UNESCAPED_SLASHES | JSON_THROW_ON_ERROR);

            $archiveName = 'tenant-backup-'.$tenant->slug.'-'.now()->format('Ymd-His').'-'.Str::lower(Str::random(8)).'.zip';
            $archivePath = $workspace.'/'.$archiveName;
            $archive = new PharData($archivePath, 0, null, \Phar::ZIP);

            foreach ($files as $path => $hash) {
                $archive->addFile($workspace.'/private/'.$path, 'private/'.$path);
            }

            $archive->addFromString('tenant-backup.json', $manifest);
            $archive->addFromString('tenant-backup.sig', hash_hmac('sha256', $manifest, $this->applicationKey()));

            $storagePath = 'tenant-backups/'.$tenant->slug.'/'.$archiveName;
            $this->upload($archivePath, $storagePath, config('cms-backups.local_disk'));
            $this->upload($archivePath, $storagePath, config('cms-backups.remote_disk'));

            return $archiveName;
        } finally {
            (new Filesystem)->deleteDirectory($workspace);
        }
    }

    public function restore(CommercialTenant $tenant, string $archiveName): void
    {
        $expected = '/^tenant-backup-'.preg_quote($tenant->slug, '/').'-\d{8}-\d{6}-[a-z0-9]{8}\.zip$/';
        if (! preg_match($expected, $archiveName)) {
            throw new RuntimeException('Backup name does not belong to the selected workspace.');
        }

        $workspace = sys_get_temp_dir().'/cms-tenant-restore-'.Str::uuid();
        $this->makePrivateDirectory($workspace);

        try {
            $archivePath = $workspace.'/'.$archiveName;
            $storagePath = 'tenant-backups/'.$tenant->slug.'/'.$archiveName;
            $this->download($storagePath, $archivePath);
            [$manifest, $entries] = $this->verifyArchive($archivePath, $tenant);

            // Keep a signed point-in-time copy before replacing this tenant's data.
            $this->create($tenant);

            foreach ($manifest['files'] as $path => $hash) {
                $target = $workspace.'/private/'.$path;
                $this->makePrivateDirectory(dirname($target));
                if (! copy($entries['private/'.$path], $target)) {
                    throw new RuntimeException("Could not stage tenant file [{$path}] for restore.");
                }
                $stream = fopen($target, 'r');
                try {
                    if ($stream === false || ! Storage::disk('local')->put($path, $stream, ['visibility' => 'private'])) {
                        throw new RuntimeException("Could not restore tenant file [{$path}].");
                    }
                } finally {
                    if (is_resource($stream)) {
                        fclose($stream);
                    }
                }
            }

            DB::transaction(function () use ($tenant, $manifest): void {
                DB::table('cms_addon_orders')->where('tenant_id', $tenant->id)->delete();
                DB::table('cms_addon_service_inquiries')->where('tenant_id', $tenant->id)->delete();
                DB::table('cms_addon_products')->where('tenant_id', $tenant->id)->delete();

                foreach (['cms_addon_products', 'cms_addon_service_inquiries', 'cms_addon_orders'] as $table) {
                    $rows = $manifest['tables'][$table];
                    foreach (array_chunk($rows, 100) as $chunk) {
                        DB::table($table)->insert($chunk);
                    }
                }
            });
        } finally {
            (new Filesystem)->deleteDirectory($workspace);
        }
    }

    private function verifyArchive(string $archivePath, CommercialTenant $tenant): array
    {
        $archive = new PharData($archivePath);
        $prefix = 'phar://'.realpath($archivePath).DIRECTORY_SEPARATOR;
        $entries = [];
        $totalBytes = 0;

        foreach (new RecursiveIteratorIterator($archive, RecursiveIteratorIterator::SELF_FIRST) as $entry) {
            if (! ($entry instanceof SplFileInfo) || $entry->isLink()) {
                throw new RuntimeException('Tenant backup contains an unsupported archive entry.');
            }

            if ($entry->isDir()) {
                continue;
            }

            $pathname = $entry->getPathname();
            if (! str_starts_with($pathname, $prefix)) {
                throw new RuntimeException('Tenant backup contains an invalid archive path.');
            }

            $relative = substr($pathname, strlen($prefix));
            $this->validateRelativePath($relative);
            $totalBytes += $entry->getSize();
            if ($totalBytes > self::MAX_ARCHIVE_BYTES || isset($entries[$relative])) {
                throw new RuntimeException('Tenant backup is too large or contains duplicate files.');
            }

            $entries[$relative] = $pathname;
        }

        if (! isset($entries['tenant-backup.json'], $entries['tenant-backup.sig'])) {
            throw new RuntimeException('Tenant backup manifest is missing.');
        }

        $json = file_get_contents($entries['tenant-backup.json']);
        $signature = file_get_contents($entries['tenant-backup.sig']);
        $manifest = json_decode($json, true, flags: JSON_THROW_ON_ERROR);

        if (
            ! is_array($manifest)
            || ($manifest['format'] ?? null) !== 1
            || (int) ($manifest['tenant_id'] ?? 0) !== $tenant->id
            || ($manifest['tenant_slug'] ?? null) !== $tenant->slug
            || ($manifest['database_driver'] ?? null) !== DB::connection()->getDriverName()
            || ! is_array($manifest['tables'] ?? null)
            || ! is_array($manifest['files'] ?? null)
            || ! is_string($signature)
            || ! hash_equals(hash_hmac('sha256', $json, $this->applicationKey()), $signature)
        ) {
            throw new RuntimeException('Tenant backup signature, identity or manifest is invalid.');
        }

        if (array_keys($manifest['tables']) !== self::TABLES) {
            throw new RuntimeException('Tenant backup table list is invalid.');
        }

        $allowedEntries = ['tenant-backup.json', 'tenant-backup.sig'];
        foreach (array_keys($manifest['files']) as $path) {
            $this->validateRelativePath($path);
            $allowedEntries[] = 'private/'.$path;
        }

        if (array_diff(array_keys($entries), $allowedEntries) !== []) {
            throw new RuntimeException('Tenant backup contains files that are not listed in its manifest.');
        }

        foreach (self::TABLES as $table) {
            if (! is_array($manifest['tables'][$table])) {
                throw new RuntimeException('Tenant backup table data is invalid.');
            }

            foreach ($manifest['tables'][$table] as $row) {
                if (! is_array($row) || (int) ($row['tenant_id'] ?? 0) !== $tenant->id) {
                    throw new RuntimeException('Tenant backup contains data for another workspace.');
                }

                $downloadPath = $row['download_path'] ?? null;
                if (filled($downloadPath) && ! isset($manifest['files'][$downloadPath])) {
                    throw new RuntimeException('Tenant backup is missing a referenced private file.');
                }
            }
        }

        if (count($manifest['files']) !== count(array_filter(array_keys($entries), static fn ($path): bool => str_starts_with($path, 'private/')))) {
            throw new RuntimeException('Tenant backup files do not match the manifest.');
        }

        foreach ($manifest['files'] as $path => $hash) {
            $this->validateRelativePath($path);
            $entry = 'private/'.$path;
            if (
                ! is_string($hash)
                || ! preg_match('/^[a-f0-9]{64}$/', $hash)
                || ! isset($entries[$entry])
                || ! hash_equals($hash, hash_file('sha256', $entries[$entry]))
            ) {
                throw new RuntimeException('Tenant backup file verification failed.');
            }
        }

        return [$manifest, $entries];
    }

    private function download(string $path, string $destination): void
    {
        foreach ([config('cms-backups.local_disk'), config('cms-backups.remote_disk')] as $diskName) {
            $disk = Storage::disk($diskName);
            if (! $disk->exists($path)) {
                continue;
            }

            $source = $disk->readStream($path);
            $target = fopen($destination, 'wb');
            try {
                if ($source === false || $target === false || stream_copy_to_stream($source, $target) === false) {
                    throw new RuntimeException('Could not read the selected tenant backup.');
                }
            } finally {
                if (is_resource($source)) {
                    fclose($source);
                }
                if (is_resource($target)) {
                    fclose($target);
                }
            }

            return;
        }

        throw new RuntimeException('Selected tenant backup was not found on configured backup disks.');
    }

    private function upload(string $sourcePath, string $destination, string $diskName): void
    {
        $stream = fopen($sourcePath, 'r');
        if ($stream === false) {
            throw new RuntimeException('Could not read the completed tenant backup archive.');
        }

        try {
            if (! Storage::disk($diskName)->put($destination, $stream, ['visibility' => 'private'])) {
                throw new RuntimeException("Tenant backup could not be saved to disk [{$diskName}].");
            }
        } finally {
            fclose($stream);
        }
    }

    private function applicationKey(): string
    {
        $configuredKey = (string) config('app.key');
        $key = str_starts_with($configuredKey, 'base64:')
            ? base64_decode(substr($configuredKey, 7), true)
            : $configuredKey;

        if (! is_string($key) || strlen($key) < 32) {
            throw new RuntimeException('A valid APP_KEY is required to sign tenant backups.');
        }

        return $key;
    }

    private function validateRelativePath(mixed $path): void
    {
        if (
            ! is_string($path)
            || $path === ''
            || str_contains($path, '\\')
            || str_contains($path, "\0")
            || str_starts_with($path, '/')
            || preg_match('/[\x00-\x1F]/', $path)
        ) {
            throw new RuntimeException('Tenant backup contains an invalid file path.');
        }

        foreach (explode('/', $path) as $part) {
            if ($part === '' || $part === '.' || $part === '..') {
                throw new RuntimeException('Tenant backup contains an invalid file path.');
            }
        }
    }

    private function makePrivateDirectory(string $path): void
    {
        if (! is_dir($path) && ! mkdir($path, 0700, true) && ! is_dir($path)) {
            throw new RuntimeException('Could not create a private tenant backup workspace.');
        }
    }
}
