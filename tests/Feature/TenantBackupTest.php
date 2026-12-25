<?php

namespace Tests\Feature;

use App\Models\CommercialTenant;
use App\Models\User;
use App\Support\Backups\TenantBackupService;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Storage;
use RuntimeException;
use Sirajganj\CmsAddons\Models\Product;
use Tests\TestCase;

class TenantBackupTest extends TestCase
{
    use RefreshDatabase;

    public function test_tenant_backup_restores_only_selected_workspace_records_and_private_files(): void
    {
        Storage::fake('local');
        Storage::fake('cms_backups_local');
        Storage::fake('cms_backups_remote');
        config([
            'cms-backups.local_disk' => 'cms_backups_local',
            'cms-backups.remote_disk' => 'cms_backups_remote',
            'app.key' => 'base64:'.base64_encode(str_repeat('k', 32)),
        ]);

        $owner = User::factory()->create();
        $alpha = CommercialTenant::query()->create([
            'owner_id' => $owner->id,
            'name' => 'Alpha Backup',
            'slug' => 'alpha-backup',
            'status' => 'active',
        ]);
        $beta = CommercialTenant::query()->create([
            'owner_id' => $owner->id,
            'name' => 'Beta Backup',
            'slug' => 'beta-backup',
            'status' => 'active',
        ]);

        Storage::disk('local')->put('downloads/alpha-installer.zip', 'original-private-installer');
        Product::withoutGlobalScope('commercial_tenant')->create([
            'tenant_id' => $alpha->id,
            'name' => 'Alpha Original',
            'slug' => 'alpha-original',
            'type' => 'software',
            'summary' => 'Alpha product summary',
            'price' => 500,
            'is_active' => true,
            'download_path' => 'downloads/alpha-installer.zip',
        ]);
        Product::withoutGlobalScope('commercial_tenant')->create([
            'tenant_id' => $beta->id,
            'name' => 'Beta Private Product',
            'slug' => 'beta-private-product',
            'type' => 'software',
            'summary' => 'Beta product summary',
            'price' => 900,
            'is_active' => true,
        ]);

        $backups = app(TenantBackupService::class);
        $archive = $backups->create($alpha);

        $this->assertStringStartsWith('tenant-backup-alpha-backup-', $archive);
        Storage::disk('cms_backups_local')->assertExists('tenant-backups/alpha-backup/'.$archive);
        Storage::disk('cms_backups_remote')->assertExists('tenant-backups/alpha-backup/'.$archive);

        DB::table('cms_addon_products')
            ->where('tenant_id', $alpha->id)
            ->where('slug', 'alpha-original')
            ->update(['name' => 'Changed after backup']);
        DB::table('cms_addon_products')->insert([
            'tenant_id' => $alpha->id,
            'name' => 'New Alpha Product',
            'slug' => 'new-alpha-product',
            'type' => 'software',
            'summary' => 'Created after backup',
            'price' => 100,
            'is_active' => 1,
            'created_at' => now(),
            'updated_at' => now(),
        ]);
        Storage::disk('local')->put('downloads/alpha-installer.zip', 'changed-private-installer');

        $backups->restore($alpha, $archive);

        $this->assertSame('Alpha Original', DB::table('cms_addon_products')->where('tenant_id', $alpha->id)->where('slug', 'alpha-original')->value('name'));
        $this->assertDatabaseMissing('cms_addon_products', ['tenant_id' => $alpha->id, 'slug' => 'new-alpha-product']);
        $this->assertDatabaseHas('cms_addon_products', ['tenant_id' => $beta->id, 'slug' => 'beta-private-product']);
        $this->assertSame('original-private-installer', Storage::disk('local')->get('downloads/alpha-installer.zip'));
    }

    public function test_tenant_backup_cannot_be_restored_into_a_different_workspace(): void
    {
        Storage::fake('local');
        Storage::fake('cms_backups_local');
        Storage::fake('cms_backups_remote');
        config([
            'cms-backups.local_disk' => 'cms_backups_local',
            'cms-backups.remote_disk' => 'cms_backups_remote',
            'app.key' => 'base64:'.base64_encode(str_repeat('z', 32)),
        ]);

        $owner = User::factory()->create();
        $alpha = CommercialTenant::query()->create(['owner_id' => $owner->id, 'name' => 'Alpha', 'slug' => 'alpha-source', 'status' => 'active']);
        $beta = CommercialTenant::query()->create(['owner_id' => $owner->id, 'name' => 'Beta', 'slug' => 'beta-target', 'status' => 'active']);
        $archive = app(TenantBackupService::class)->create($alpha);

        $this->expectException(RuntimeException::class);
        $this->expectExceptionMessage('does not belong to the selected workspace');
        app(TenantBackupService::class)->restore($beta, $archive);
    }
}
