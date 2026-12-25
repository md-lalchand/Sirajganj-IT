<?php

namespace App\Support\Backups;

use Illuminate\Filesystem\Filesystem;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\Artisan;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Str;
use PharData;
use RecursiveDirectoryIterator;
use RecursiveIteratorIterator;
use RuntimeException;
use SplFileInfo;
use Symfony\Component\Process\Process;
use Throwable;

class CmsBackupService
{
    private const MAX_ARCHIVE_BYTES = 10_000_000_000;

    public function create(): string
    {
        $key = $this->applicationKey();
        $workspace = sys_get_temp_dir().'/cms-backup-'.Str::uuid();
        $this->makePrivateDirectory($workspace);

        try {
            $databasePath = $workspace.'/database';
            $privatePath = $workspace.'/private';
            $this->makePrivateDirectory($databasePath);
            $this->makePrivateDirectory($privatePath);
            $databaseFile = $this->dumpDatabase($databasePath);
            $files = [
                'database/'.$databaseFile => hash_file('sha256', $databasePath.'/'.$databaseFile),
            ];
            $this->copyPrivateFiles($privatePath, $files);
            ksort($files);

            $manifest = json_encode([
                'format' => 1,
                'created_at' => now()->toIso8601String(),
                'database_driver' => DB::connection()->getDriverName(),
                'files' => $files,
            ], JSON_PRETTY_PRINT | JSON_UNESCAPED_SLASHES | JSON_THROW_ON_ERROR);
            $archiveName = 'cms-backup-'.now()->format('Ymd-His').'-'.Str::lower(Str::random(8)).'.zip';
            $archivePath = $workspace.'/'.$archiveName;
            $archive = new PharData($archivePath, 0, null, \Phar::ZIP);
            $archive->addFile($databasePath.'/'.$databaseFile, 'database/'.$databaseFile);

            foreach ($files as $path => $hash) {
                if (str_starts_with($path, 'private/')) {
                    $archive->addFile($privatePath.substr($path, strlen('private')), $path);
                }
            }

            $archive->addFromString('backup.json', $manifest);
            $archive->addFromString('backup.sig', hash_hmac('sha256', $manifest, $key));

            $this->upload($archivePath, $archiveName, config('cms-backups.local_disk'), 'Local backup could not be saved.');
            $this->upload($archivePath, $archiveName, config('cms-backups.remote_disk'), 'Remote backup could not be saved; local copy has been retained.');

            $this->prune(config('cms-backups.local_disk'));
            $this->prune(config('cms-backups.remote_disk'));

            return $archiveName;
        } finally {
            (new Filesystem)->deleteDirectory($workspace);
        }
    }

    public function restore(string $archiveName): void
    {
        if (! preg_match('/^cms-backup-\d{8}-\d{6}-[a-z0-9]{8}\.zip$/', $archiveName)) {
            throw new RuntimeException('Backup name is not valid.');
        }

        $workspace = sys_get_temp_dir().'/cms-restore-'.Str::uuid();
        $this->makePrivateDirectory($workspace);

        try {
            $archivePath = $workspace.'/'.$archiveName;
            $this->downloadBackup($archiveName, $archivePath);
            $extracted = $this->verifyAndExtract($archivePath, $workspace.'/contents');
            $this->create();
            Artisan::call('down');

            $restoreSucceeded = false;

            try {
                $this->restoreDatabase($extracted);
                $this->restorePrivateFiles($extracted);
                $restoreSucceeded = true;
            } finally {
                if ($restoreSucceeded) {
                    Artisan::call('up');
                }
            }
        } finally {
            (new Filesystem)->deleteDirectory($workspace);
        }
    }

    private function dumpDatabase(string $directory): string
    {
        $driver = DB::connection()->getDriverName();

        if ($driver === 'sqlite') {
            $databasePath = $this->sqliteDatabasePath();

            if (! is_file($databasePath)) {
                throw new RuntimeException('SQLite backups require a file-based database.');
            }

            $dumpPath = $directory.'/database.sqlite';
            $quotedPath = DB::connection()->getPdo()->quote($dumpPath);
            DB::connection()->getPdo()->exec("VACUUM INTO {$quotedPath}");

            return 'database.sqlite';
        }

        if (in_array($driver, ['mysql', 'mariadb'], true)) {
            $optionsFile = $this->mysqlOptionsFile($directory);
            $dumpPath = $directory.'/database.sql';
            $process = new Process([
                config('cms-backups.mysql_dump_binary'),
                '--defaults-extra-file='.$optionsFile,
                '--single-transaction',
                '--routines',
                '--triggers',
                '--quick',
                DB::connection()->getDatabaseName(),
            ]);
            $this->runToFile($process, $dumpPath);

            return 'database.sql';
        }

        if ($driver === 'pgsql') {
            $connection = config('database.connections.'.config('database.default'));
            $dumpPath = $directory.'/database.sql';
            $process = new Process([
                config('cms-backups.pgsql_dump_binary'),
                '--format=plain',
                '--clean',
                '--if-exists',
                '--no-owner',
                '--no-acl',
                '--dbname='.$connection['database'],
                '--host='.$connection['host'],
                '--port='.$connection['port'],
                '--username='.$connection['username'],
            ], null, [
                'PGPASSWORD' => $connection['password'],
                'PGSSLMODE' => $connection['sslmode'] ?? 'prefer',
            ]);
            $this->runToFile($process, $dumpPath);

            return 'database.sql';
        }

        throw new RuntimeException("Database driver [{$driver}] is not supported by CMS backups.");
    }

    private function runToFile(Process $process, string $path): void
    {
        $stream = fopen($path, 'wb');

        if ($stream === false) {
            throw new RuntimeException('Could not create database dump.');
        }

        chmod($path, 0600);
        $stderr = '';

        try {
            $process->setTimeout(600);
            $process->run(function (string $type, string $buffer) use ($stream, &$stderr): void {
                if ($type === Process::ERR) {
                    $stderr = substr($stderr.$buffer, -4000);
                } elseif (fwrite($stream, $buffer) === false) {
                    throw new RuntimeException('Could not write the database dump.');
                }
            });
        } catch (Throwable $exception) {
            throw new RuntimeException('Database backup command could not run. Verify the required database client is installed.', previous: $exception);
        } finally {
            fclose($stream);
        }

        if (! $process->isSuccessful() || filesize($path) === 0) {
            throw new RuntimeException('Database backup command failed: '.trim($stderr));
        }
    }

    private function mysqlOptionsFile(string $directory): string
    {
        $connection = config('database.connections.'.config('database.default'));
        $values = [
            'host' => $connection['host'] ?? 'localhost',
            'port' => $connection['port'] ?? 3306,
            'user' => $connection['username'] ?? '',
            'password' => $connection['password'] ?? '',
        ];

        if (filled($connection['unix_socket'] ?? null)) {
            $values['socket'] = $connection['unix_socket'];
        }

        $contents = "[client]\n";

        foreach ($values as $name => $value) {
            $escaped = str_replace(['\\', '"', "\r", "\n"], ['\\\\', '\\"', '\\r', '\\n'], (string) $value);
            $contents .= "{$name}=\"{$escaped}\"\n";
        }

        $path = $directory.'/mysql.cnf';

        if (file_put_contents($path, $contents, LOCK_EX) === false) {
            throw new RuntimeException('Could not create the private MySQL client configuration.');
        }

        chmod($path, 0600);

        return $path;
    }

    private function copyPrivateFiles(string $targetRoot, array &$files): void
    {
        $sourceRoot = storage_path('app/private');

        if (! is_dir($sourceRoot)) {
            return;
        }

        $iterator = new RecursiveIteratorIterator(
            new RecursiveDirectoryIterator($sourceRoot, RecursiveDirectoryIterator::SKIP_DOTS),
        );

        foreach ($iterator as $entry) {
            if (! $entry instanceof SplFileInfo || $entry->isLink() || ! $entry->isFile()) {
                continue;
            }

            $relative = str_replace(DIRECTORY_SEPARATOR, '/', substr($entry->getPathname(), strlen($sourceRoot) + 1));

            if (str_starts_with($relative, 'cms-backups/')) {
                continue;
            }

            $target = $targetRoot.'/'.$relative;
            $targetDirectory = dirname($target);

            if (! is_dir($targetDirectory) && ! mkdir($targetDirectory, 0700, true) && ! is_dir($targetDirectory)) {
                throw new RuntimeException('Could not create a private backup directory.');
            }

            if (! copy($entry->getPathname(), $target)) {
                throw new RuntimeException('Could not copy a private application file into the backup.');
            }

            chmod($target, 0600);
            $files['private/'.$relative] = hash_file('sha256', $target);
        }
    }

    private function verifyAndExtract(string $archivePath, string $destination): string
    {
        $key = $this->applicationKey();
        $archive = new PharData($archivePath);
        $prefix = 'phar://'.realpath($archivePath).DIRECTORY_SEPARATOR;
        $entries = [];
        $totalBytes = 0;

        foreach (new RecursiveIteratorIterator($archive, RecursiveIteratorIterator::SELF_FIRST) as $entry) {
            if (! $entry instanceof SplFileInfo || $entry->isLink()) {
                throw new RuntimeException('Backup archive contains an unsupported entry.');
            }

            if ($entry->isDir()) {
                continue;
            }

            $entryPath = $entry->getPathname();

            if (! str_starts_with($entryPath, $prefix)) {
                throw new RuntimeException('Backup archive contains an invalid path.');
            }

            $relative = substr($entryPath, strlen($prefix));
            $this->validateArchivePath($relative);
            $totalBytes += $entry->getSize();

            if ($totalBytes > self::MAX_ARCHIVE_BYTES || isset($entries[$relative])) {
                throw new RuntimeException('Backup archive is too large or contains duplicate paths.');
            }

            $entries[$relative] = $entryPath;
        }

        if (! isset($entries['backup.json'], $entries['backup.sig'])) {
            throw new RuntimeException('Backup manifest is missing.');
        }

        $manifestJson = file_get_contents($entries['backup.json']);
        $signature = file_get_contents($entries['backup.sig']);
        $manifest = json_decode($manifestJson, true, flags: JSON_THROW_ON_ERROR);

        if (
            ! is_array($manifest)
            || ($manifest['format'] ?? null) !== 1
            || ! is_array($manifest['files'] ?? null)
            || ! is_string($signature)
            || ! hash_equals(hash_hmac('sha256', $manifestJson, $key), $signature)
        ) {
            throw new RuntimeException('Backup signature or manifest is invalid.');
        }

        if (count($manifest['files']) !== count($entries) - 2) {
            throw new RuntimeException('Backup archive contents do not match its manifest.');
        }

        foreach ($manifest['files'] as $path => $hash) {
            $this->validateArchivePath($path);

            if (
                ! is_string($hash)
                || ! preg_match('/^[a-f0-9]{64}$/', $hash)
                || ! isset($entries[$path])
                || ! hash_equals($hash, hash_file('sha256', $entries[$path]))
            ) {
                throw new RuntimeException('Backup file verification failed.');
            }
        }

        if (($manifest['database_driver'] ?? null) !== DB::connection()->getDriverName()) {
            throw new RuntimeException('Backup database driver does not match the current application.');
        }

        $this->makePrivateDirectory($destination);

        foreach ($manifest['files'] as $path => $hash) {
            $target = $destination.'/'.$path;
            $directory = dirname($target);

            if (! is_dir($directory) && ! mkdir($directory, 0700, true) && ! is_dir($directory)) {
                throw new RuntimeException('Could not extract a verified backup file.');
            }

            if (! copy($entries[$path], $target)) {
                throw new RuntimeException('Could not extract a verified backup file.');
            }

            chmod($target, 0600);
        }

        return $destination;
    }

    private function restoreDatabase(string $contents): void
    {
        $driver = DB::connection()->getDriverName();

        if ($driver === 'sqlite') {
            $source = $contents.'/database/database.sqlite';
            $target = $this->sqliteDatabasePath();

            if (! is_file($source)) {
                throw new RuntimeException('SQLite restore requires a file-based database.');
            }

            $temporaryTarget = $target.'.restore-'.Str::uuid();

            if (! copy($source, $temporaryTarget)) {
                throw new RuntimeException('Could not prepare the SQLite restore file.');
            }

            DB::purge();

            if (! rename($temporaryTarget, $target)) {
                throw new RuntimeException('Could not replace the SQLite database file.');
            }

            return;
        }

        if (in_array($driver, ['mysql', 'mariadb'], true)) {
            $connection = config('database.connections.'.config('database.default'));
            $optionsFile = $this->mysqlOptionsFile(dirname($contents));
            $process = new Process([
                config('cms-backups.mysql_client_binary'),
                '--defaults-extra-file='.$optionsFile,
                $connection['database'],
            ]);
            $this->runFromFile($process, $contents.'/database/database.sql');

            return;
        }

        if ($driver === 'pgsql') {
            $connection = config('database.connections.'.config('database.default'));
            $process = new Process([
                config('cms-backups.pgsql_client_binary'),
                '--set',
                'ON_ERROR_STOP=on',
                '--dbname='.$connection['database'],
                '--host='.$connection['host'],
                '--port='.$connection['port'],
                '--username='.$connection['username'],
            ], null, ['PGPASSWORD' => $connection['password']]);
            $this->runFromFile($process, $contents.'/database/database.sql');

            return;
        }

        throw new RuntimeException("Database driver [{$driver}] is not supported by CMS restore.");
    }

    private function runFromFile(Process $process, string $path): void
    {
        $input = fopen($path, 'r');

        if ($input === false) {
            throw new RuntimeException('Database restore dump is missing.');
        }

        $process->setInput($input);
        $process->setTimeout(600);

        try {
            $process->mustRun();
        } catch (Throwable $exception) {
            throw new RuntimeException('Database restore command failed. The application remains in maintenance mode.', previous: $exception);
        } finally {
            fclose($input);
        }
    }

    private function restorePrivateFiles(string $contents): void
    {
        $sourceRoot = $contents.'/private';

        if (! is_dir($sourceRoot)) {
            return;
        }

        $disk = Storage::disk('local');
        $iterator = new RecursiveIteratorIterator(
            new RecursiveDirectoryIterator($sourceRoot, RecursiveDirectoryIterator::SKIP_DOTS),
        );

        foreach ($iterator as $entry) {
            if (! $entry instanceof SplFileInfo || $entry->isLink() || ! $entry->isFile()) {
                continue;
            }

            $relative = str_replace(DIRECTORY_SEPARATOR, '/', substr($entry->getPathname(), strlen($sourceRoot) + 1));
            $this->validateArchivePath($relative);
            $stream = fopen($entry->getPathname(), 'r');

            if ($stream === false) {
                throw new RuntimeException("Could not restore private file [{$relative}]. The application remains in maintenance mode.");
            }

            try {
                if (! $disk->put($relative, $stream, ['visibility' => 'private'])) {
                    throw new RuntimeException("Could not restore private file [{$relative}]. The application remains in maintenance mode.");
                }
            } finally {
                fclose($stream);
            }
        }
    }

    private function downloadBackup(string $archiveName, string $destination): void
    {
        foreach ([config('cms-backups.local_disk'), config('cms-backups.remote_disk')] as $diskName) {
            $disk = Storage::disk($diskName);

            if (! $disk->exists($archiveName)) {
                continue;
            }

            $source = $disk->readStream($archiveName);
            $target = fopen($destination, 'wb');

            try {
                if ($source === false || $target === false || stream_copy_to_stream($source, $target) === false) {
                    throw new RuntimeException('Could not read the selected backup.');
                }
            } finally {
                if (is_resource($source)) {
                    fclose($source);
                }

                if (is_resource($target)) {
                    fclose($target);
                }
            }

            if (! is_file($destination)) {
                throw new RuntimeException('Could not read the selected backup.');
            }

            return;
        }

        throw new RuntimeException('Selected backup was not found on either configured backup disk.');
    }

    private function prune(string $diskName): void
    {
        $retentionDays = max(1, (int) config('cms-backups.retention_days', 7));
        $cutoff = now()->subDays($retentionDays);
        $disk = Storage::disk($diskName);

        foreach ($disk->files() as $path) {
            if (! preg_match('/(?:^|\/)cms-backup-(\d{8}-\d{6})-[a-z0-9]{8}\.zip$/', $path, $matches)) {
                continue;
            }

            $createdAt = Carbon::createFromFormat('Ymd-His', $matches[1]);

            if ($createdAt !== false && $createdAt->lt($cutoff) && ! $disk->delete($path)) {
                throw new RuntimeException("Could not prune expired backup [{$path}] from disk [{$diskName}].");
            }
        }
    }

    private function applicationKey(): string
    {
        $configuredKey = (string) config('app.key');
        $key = str_starts_with($configuredKey, 'base64:')
            ? base64_decode(substr($configuredKey, 7), true)
            : $configuredKey;

        if (! is_string($key) || strlen($key) < 32) {
            throw new RuntimeException('A valid APP_KEY is required to verify backups.');
        }

        return $key;
    }

    private function sqliteDatabasePath(): string
    {
        $path = DB::connection()->getDatabaseName();

        if ($path === ':memory:') {
            throw new RuntimeException('SQLite backups require a file-based database.');
        }

        return str_starts_with($path, DIRECTORY_SEPARATOR) ? $path : base_path($path);
    }

    private function upload(string $archivePath, string $archiveName, string $diskName, string $message): void
    {
        $stream = fopen($archivePath, 'r');

        if ($stream === false) {
            throw new RuntimeException('Could not read the completed backup archive.');
        }

        try {
            if (! Storage::disk($diskName)->put($archiveName, $stream, ['visibility' => 'private'])) {
                throw new RuntimeException($message);
            }
        } finally {
            fclose($stream);
        }
    }

    private function makePrivateDirectory(string $path): void
    {
        if (! is_dir($path) && ! mkdir($path, 0700, true) && ! is_dir($path)) {
            throw new RuntimeException('Could not create a private backup workspace.');
        }
    }

    private function validateArchivePath(mixed $path): void
    {
        if (
            ! is_string($path)
            || $path === ''
            || str_contains($path, '\\')
            || str_contains($path, "\0")
            || str_starts_with($path, '/')
            || preg_match('/[\x00-\x1F]/', $path)
        ) {
            throw new RuntimeException('Backup archive contains an invalid path.');
        }

        foreach (explode('/', $path) as $part) {
            if ($part === '' || $part === '.' || $part === '..') {
                throw new RuntimeException('Backup archive contains an invalid path.');
            }
        }
    }
}
