<?php

namespace App\Console\Commands;

use App\Models\CommercialTenant;
use App\Support\Backups\TenantBackupService;
use Illuminate\Console\Command;
use RuntimeException;
use Throwable;

class RestoreTenantBackup extends Command
{
    protected $signature = 'cms:tenant-backup:restore {tenant : Workspace slug} {archive : Tenant backup archive name} {--force : Create a safety backup and replace this tenant CMS data}';

    protected $description = 'Restore a verified tenant backup without changing other workspaces';

    public function handle(TenantBackupService $backups): int
    {
        if (! $this->option('force')) {
            $this->error('Tenant restore is destructive. Re-run with --force after reviewing the workspace and archive.');

            return self::FAILURE;
        }

        try {
            $tenant = CommercialTenant::query()->where('slug', (string) $this->argument('tenant'))->firstOrFail();
            $backups->restore($tenant, (string) $this->argument('archive'));
        } catch (RuntimeException $exception) {
            $this->error($exception->getMessage());

            return self::FAILURE;
        } catch (Throwable $exception) {
            report($exception);
            $this->error('Tenant restore failed. Inspect the server log and safety backup before retrying.');

            return self::FAILURE;
        }

        $this->info('Tenant backup restored. Other workspaces were not modified.');

        return self::SUCCESS;
    }
}
