<?php

namespace App\Console\Commands;

use App\Support\Commercial\LicenseClient;
use Illuminate\Console\Command;
use RuntimeException;

class ActivateCommercialLicense extends Command
{
    protected $signature = 'commercial:license:activate {key? : Commercial license key}';

    protected $description = 'Activate this installation with the Sirajganj-IT commercial license server';

    public function handle(LicenseClient $licenses): int
    {
        $key = $this->argument('key') ?: env('COMMERCIAL_LICENSE_KEY');
        if (! is_string($key) || trim($key) === '') {
            $this->error('Provide a license key or set COMMERCIAL_LICENSE_KEY in the server environment.');

            return self::FAILURE;
        }

        try {
            $license = $licenses->activate($key);
            $this->info('License activated successfully.');
            $this->line('License ID: '.$license['license_id']);
            $this->line('Domain: '.$license['domain']);
            $this->line('Features: '.implode(', ', $license['features'] ?? []));
            $this->line('Expires: '.($license['expires_at'] ?? 'Lifetime'));

            return self::SUCCESS;
        } catch (RuntimeException $exception) {
            $this->error($exception->getMessage());

            return self::FAILURE;
        }
    }
}
