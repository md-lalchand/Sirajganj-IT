<?php

namespace Tests\Feature;

use App\Models\CommercialTenant;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Sirajganj\CmsAddons\Models\Product;
use Sirajganj\CmsAddons\Support\TenantContext;
use Tests\TestCase;

class AdminTenantContentTest extends TestCase
{
    use RefreshDatabase;

    public function test_single_admin_can_inspect_only_the_selected_tenants_content(): void
    {
        config(['commercial.saas.enabled' => true]);

        $admin = User::factory()->create(['is_admin' => true]);
        $owner = User::factory()->create();
        $first = CommercialTenant::query()->create([
            'owner_id' => $owner->id,
            'name' => 'Tenant Alpha',
            'slug' => 'tenant-alpha',
            'status' => 'active',
        ]);
        $second = CommercialTenant::query()->create([
            'owner_id' => $owner->id,
            'name' => 'Tenant Beta',
            'slug' => 'tenant-beta',
            'status' => 'active',
        ]);

        $context = app(TenantContext::class);
        $context->set($first->id);
        Product::query()->create([
            'name' => 'Alpha Private Product',
            'slug' => 'alpha-private-product',
            'type' => 'software',
            'summary' => 'Owned by tenant alpha',
            'price' => 100,
            'is_active' => true,
        ]);

        $context->set($second->id);
        Product::query()->create([
            'name' => 'Beta Private Product',
            'slug' => 'beta-private-product',
            'type' => 'software',
            'summary' => 'Owned by tenant beta',
            'price' => 200,
            'is_active' => true,
        ]);
        $context->set(null);

        $this->actingAs($admin)
            ->get(route('admin.workspaces.content', $first))
            ->assertOk()
            ->assertSee('Alpha Private Product')
            ->assertDontSee('Beta Private Product');

        $this->get(route('admin.workspaces.content', $second))
            ->assertOk()
            ->assertSee('Beta Private Product')
            ->assertDontSee('Alpha Private Product');
    }

    public function test_customer_cannot_access_admin_tenant_content_explorer(): void
    {
        config(['commercial.saas.enabled' => true]);

        $owner = User::factory()->create();
        $customer = User::factory()->create(['is_admin' => false]);
        $tenant = CommercialTenant::query()->create([
            'owner_id' => $owner->id,
            'name' => 'Private Tenant',
            'slug' => 'private-tenant-content',
            'status' => 'active',
        ]);

        $this->actingAs($customer)
            ->get(route('admin.workspaces.content', $tenant))
            ->assertForbidden();
    }
}
