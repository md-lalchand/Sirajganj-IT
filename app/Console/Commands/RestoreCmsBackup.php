<?php

namespace App\Console\Commands;

use App\Support\Backups\CmsBackupService;
use Illuminate\Console\Command;
use RuntimeException;
use Throwable;

class RestoreCmsBackup extends Command
{
    protected $signature = 'cms:backup:restore {archive} {--force : Create a safety backup and replace the current database}';

    protected $description = 'Restore a verified CMS backup; this replaces the current database';

    public function handle(CmsBackupService $backups): int
    {
        if (! $this->option('force')) {
            $this->error('Restore is destructive. Re-run with --force after reviewing the archive name.');

            return self::FAILURE;
        }

        try {
            $backups->restore((string) $this->argument('archive'));
        } catch (RuntimeException $exception) {
            $this->error($exception->getMessage());

            return self::FAILURE;
        } catch (Throwable $exception) {
            report($exception);
            $this->error('Restore failed. The application may remain in maintenance mode; inspect the server log before bringing it online.');

            return self::FAILURE;
        }

        $this->info('Backup restored. Database restored, private files merged, and application brought online.');

        return self::SUCCESS;
    }
}
