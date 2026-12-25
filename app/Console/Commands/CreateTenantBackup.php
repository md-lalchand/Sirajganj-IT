<?php

namespace App\Console\Commands;

use App\Models\CommercialTenant;
use App\Support\Backups\TenantBackupService;
use Illuminate\Console\Command;

class CreateTenantBackup extends Command
{
    protected $signature = 'cms:tenant-backup:create {tenant : Workspace slug}';

    protected $description = 'Create a signed backup of one workspace CMS catalog, orders, inquiries and referenced private files';

    public function handle(TenantBackupService $backups): int
    {
        $tenant = CommercialTenant::query()->where('slug', (string) $this->argument('tenant'))->firstOrFail();
        $name = $backups->create($tenant);
        $this->info("Tenant backup saved to both configured disks: {$name}");

        return self::SUCCESS;
    }
}
