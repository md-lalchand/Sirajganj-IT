<?php

namespace App\Support\Readiness;

use Aws\S3\S3Client;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\File;
use Illuminate\Support\Facades\Schema;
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
            'scheduler' => [
                'label' => 'Scheduled backups',
                'ready' => true,
                'detail' => 'A daily backup schedule is registered. Configure the host cron to run php artisan schedule:run every minute.',
            ],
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

        return [
            'label' => 'Offsite backup storage',
            'ready' => $configured,
            'detail' => $configured
                ? 'S3 adapter and bucket settings are present. Run cms:backup:create to verify remote access.'
                : 'Install league/flysystem-aws-s3-v3 and configure private S3-compatible credentials, region and bucket.',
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
