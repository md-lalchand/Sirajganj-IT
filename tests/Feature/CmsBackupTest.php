<?php

namespace Tests\Feature;

use App\Support\Backups\CmsBackupService;
use Illuminate\Filesystem\Filesystem;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Storage;
use PDO;
use PharData;
use RuntimeException;
use Tests\TestCase;

class CmsBackupTest extends TestCase
{
    private string $databasePath;

    private string $privateFilePath;

    protected function setUp(): void
    {
        parent::setUp();

        $this->databasePath = sys_get_temp_dir().'/cms-backup-test-'.bin2hex(random_bytes(8)).'.sqlite';
        $pdo = new PDO('sqlite:'.$this->databasePath);
        $pdo->exec('CREATE TABLE backup_probe (value TEXT NOT NULL)');
        $pdo->exec("INSERT INTO backup_probe (value) VALUES ('before')");
        $pdo = null;
        config([
            'database.default' => 'sqlite',
            'database.connections.sqlite.database' => $this->databasePath,
            'filesystems.disks.cms_backups_local.root' => sys_get_temp_dir().'/cms-backups-local-'.bin2hex(random_bytes(8)),
        ]);
        DB::purge('sqlite');
        Storage::fake('cms_backups_local');
        Storage::fake('cms_backups_remote');

        $this->privateFilePath = storage_path('app/private/backup-smoke/test.txt');
        if (! is_dir(dirname($this->privateFilePath))) {
            mkdir(dirname($this->privateFilePath), 0700, true);
        }
        file_put_contents($this->privateFilePath, 'before file');
    }

    protected function tearDown(): void
    {
        DB::purge('sqlite');
        @unlink($this->databasePath);
        @unlink($this->privateFilePath);
        (new Filesystem)->deleteDirectory(dirname($this->privateFilePath));
        parent::tearDown();
    }

    public function test_backup_is_signed_and_saved_to_local_and_remote_disks(): void
    {
        $archiveName = app(CmsBackupService::class)->create();

        Storage::disk('cms_backups_local')->assertExists($archiveName);
        Storage::disk('cms_backups_remote')->assertExists($archiveName);

        $archivePath = Storage::disk('cms_backups_local')->path($archiveName);
        $archive = new PharData($archivePath);

        $this->assertSame('before file', $archive['private/backup-smoke/test.txt']->getContent());
        $this->assertNotEmpty($archive['backup.sig']->getContent());
        $this->assertNotEmpty($archive['database/database.sqlite']->getContent());
    }

    public function test_restore_replaces_database_and_restores_private_files_after_safety_backup(): void
    {
        $archiveName = app(CmsBackupService::class)->create();
        DB::table('backup_probe')->update(['value' => 'after']);
        file_put_contents($this->privateFilePath, 'after file');

        app(CmsBackupService::class)->restore($archiveName);

        $this->assertSame('before', DB::table('backup_probe')->value('value'));
        $this->assertSame('before file', file_get_contents($this->privateFilePath));
        Storage::disk('cms_backups_local')->assertExists($archiveName);
    }

    public function test_restore_rejects_a_tampered_backup_without_changing_the_database(): void
    {
        $archiveName = app(CmsBackupService::class)->create();
        Storage::disk('cms_backups_local')->put($archiveName, 'tampered archive');

        try {
            app(CmsBackupService::class)->restore($archiveName);
            $this->fail('Restore accepted a tampered backup.');
        } catch (RuntimeException) {
            $this->assertSame('before', DB::table('backup_probe')->value('value'));
        }
    }
}
