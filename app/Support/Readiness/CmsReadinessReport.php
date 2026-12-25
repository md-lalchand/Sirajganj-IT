<?php

namespace App\Support\Readiness;

use Aws\S3\S3Client;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\File;
use Illuminate\Support\Facades\Schema;
use Illuminate\Support\Facades\Storage;
use Sirajganj\CmsAddons\Services\CmsAddonSettings;
use Throwable;

class CmsReadinessReport
{
    public function checks(): array
    {
        return [
            'application' => [
                'label' => 'Application environment',
                'ready' => config('app.env') === 'production' && ! config('app.debug'),
                'detail' => config('app.env') === 'production' && ! config('app.debug')
                    ? 'Production mode; debug output is disabled.'
                    : 'Set APP_ENV=production and APP_DEBUG=false before public launch.',
            ],
            'app_key' => [
                'label' => 'Application encryption key',
                'ready' => $this->validAppKey(),
                'detail' => $this->validAppKey()
                    ? 'APP_KEY is present.'
                    : 'Generate a unique APP_KEY and keep it stable; it protects sessions and signed backups.',
            ],
            'https' => [
                'label' => 'Public HTTPS URL',
                'ready' => str_starts_with((string) config('app.url'), 'https://'),
                'detail' => str_starts_with((string) config('app.url'), 'https://')
                    ? 'APP_URL uses HTTPS.'
                    : 'Set APP_URL to the public HTTPS domain and configure TLS at the web server.',
            ],
            'database' => $this->databaseCheck(),
            'migrations' => $this->migrationCheck(),
            'mail' => $this->mailCheck(),
            'sslcommerz' => $this->sslCommerzCheck(),
            'remote_backup' => $this->remoteBackupCheck(),
            'scheduler' => $this->schedulerCheck(),
            'private_storage' => [
                'label' => 'Private storage',
                'ready' => $this->privateStorageReady(),
                'detail' => $this->privateStorageReady()
                    ? 'Private storage directory is writable.'
                    : 'Ensure storage/app/private exists and is writable by the application user.',
            ],
        ];
    }

    private function databaseCheck(): array
    {
        try {
            DB::connection()->getPdo();
            $productionDatabase = DB::connection()->getDriverName() !== 'sqlite'
                || config('app.env') !== 'production';

            return [
                'label' => 'Database connection',
                'ready' => $productionDatabase,
                'detail' => $productionDatabase
                    ? 'Database connection succeeded.'
                    : 'SQLite is suitable for development, but use a managed production database for launch.',
            ];
        } catch (Throwable) {
            return [
                'label' => 'Database connection',
                'ready' => false,
                'detail' => 'Database connection failed. Check DB_CONNECTION and the database credentials on the server.',
            ];
        }
    }

    private function mailCheck(): array
    {
        $configured = config('mail.default') !== 'log'
            && config('mail.default') !== 'array'
            && filled(config('mail.from.address'));

        return [
            'label' => 'Transactional email',
            'ready' => $configured,
            'detail' => $configured
                ? 'A non-log mailer and sender address are configured. Send a test order email before launch.'
                : 'Configure SMTP or another production mailer and MAIL_FROM_ADDRESS; test license delivery.',
        ];
    }

    private function sslCommerzCheck(): array
    {
        if (! $this->hasCmsSettingsTable()) {
            return [
                'label' => 'SSLCommerz live checkout',
                'ready' => false,
                'detail' => 'Run the reviewed Laravel migrations before checking admin-configured payment modules.',
            ];
        }

        $enabled = app(CmsAddonSettings::class)->enabled('sslcommerz');
        $configured = filled(config('cms-addons.sslcommerz.store_id'))
            && filled(config('cms-addons.sslcommerz.store_password'));
        $live = config('cms-addons.sslcommerz.mode') === 'live';

        return [
            'label' => 'SSLCommerz live checkout',
            'ready' => ! $enabled || ($configured && $live),
            'detail' => ! $enabled
                ? 'SSLCommerz is disabled in CMS module settings.'
                : ($configured && $live
                    ? 'Live mode and merchant credentials are configured. Complete a merchant-approved live callback test.'
                    : 'Set live merchant credentials and SSLCOMMERZ_MODE=live after sandbox verification. Values are never displayed here.'),
        ];
    }

    private function migrationCheck(): array
    {
        try {
            $migrated = Schema::hasTable('migrations')
                && Schema::hasTable('users')
                && $this->hasCmsSettingsTable();
        } catch (Throwable) {
            $migrated = false;
        }

        return [
            'label' => 'Application migrations',
            'ready' => $migrated,
            'detail' => $migrated
                ? 'Core authentication and CMS tables are present.'
                : 'Run reviewed migrations with php artisan migrate --force before opening the admin panel.',
        ];
    }

    private function hasCmsSettingsTable(): bool
    {
        try {
            return Schema::hasTable('cms_addon_settings');
        } catch (Throwable) {
            return false;
        }
    }

    private function remoteBackupCheck(): array
    {
        $disk = config('cms-backups.remote_disk');
        $diskConfig = config("filesystems.disks.{$disk}", []);
        $adapterAvailable = class_exists(S3Client::class);
        $configured = $adapterAvailable
            && filled($diskConfig['key'] ?? null)
            && filled($diskConfig['secret'] ?? null)
            && filled($diskConfig['region'] ?? null)
            && filled($diskConfig['bucket'] ?? null);
        $latestBackupReadable = false;

        if ($configured) {
            try {
                $localFiles = Storage::disk(config('cms-backups.local_disk'))->files();
                $backups = array_values(array_filter(
                    $localFiles,
                    fn (string $path): bool => preg_match('/(?:^|\/)cms-backup-\d{8}-\d{6}-[a-z0-9]{8}\.zip$/', $path) === 1,
                ));
                rsort($backups);
                $latestBackup = $backups[0] ?? null;
                $latestBackupReadable = is_string($latestBackup)
                    && Storage::disk($disk)->exists($latestBackup);
            } catch (Throwable) {
                $latestBackupReadable = false;
            }
        }

        return [
            'label' => 'Offsite backup storage',
            'ready' => $configured && $latestBackupReadable,
            'detail' => ! $configured
                ? 'Install league/flysystem-aws-s3-v3 and configure private S3-compatible credentials, region and bucket.'
                : ($latestBackupReadable
                    ? 'The latest local backup is present on the remote disk. A successful cms:backup:create run is still required to verify remote writes.'
                    : 'Remote credentials are configured, but no latest local backup could be verified on the remote disk. Run cms:backup:create and check bucket permissions.'),
        ];
    }

    private function schedulerCheck(): array
    {
        try {
            $heartbeat = Cache::get('cms.scheduler.last_heartbeat');
            $lastHeartbeat = is_string($heartbeat) ? Carbon::parse($heartbeat) : null;
            $ready = $lastHeartbeat !== null
                && $lastHeartbeat->greaterThanOrEqualTo(now()->subMinutes(3))
                && $lastHeartbeat->lessThanOrEqualTo(now()->addMinute());
        } catch (Throwable) {
            $ready = false;
        }

        return [
            'label' => 'Scheduled backups',
            'ready' => $ready,
            'detail' => $ready
                ? 'The scheduler heartbeat is recent. Confirm the daily backup completes successfully.'
                : 'No recent scheduler heartbeat. Configure a persistent shared cache and host cron to run php artisan schedule:run every minute.',
        ];
    }

    private function privateStorageReady(): bool
    {
        $path = storage_path('app/private');

        return (is_dir($path) || File::makeDirectory($path, 0750, true, true))
            && is_writable($path);
    }

    private function validAppKey(): bool
    {
        $value = (string) config('app.key');
        $key = str_starts_with($value, 'base64:')
            ? base64_decode(substr($value, 7), true)
            : $value;

        return is_string($key) && strlen($key) >= 32;
    }
}
