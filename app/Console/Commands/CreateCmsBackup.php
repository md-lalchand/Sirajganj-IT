<?php

namespace App\Console\Commands;

use App\Support\Backups\CmsBackupService;
use Illuminate\Console\Command;

class CreateCmsBackup extends Command
{
    protected $signature = 'cms:backup:create';

    protected $description = 'Create and retain a signed database and private-file backup on both backup disks';

    public function handle(CmsBackupService $backups): int
    {
        $name = $backups->create();
        $this->info("Backup saved to both configured disks: {$name}");

        return self::SUCCESS;
    }
}
