<?php

namespace Tests\Feature;

use App\Models\CommercialTenant;
use App\Models\CommercialTenantContentEvent;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Sirajganj\CmsAddons\Models\Product;
use Tests\TestCase;

class AdminTenantContentEditingTest extends TestCase
{
    use RefreshDatabase;

    public function test_single_admin_can_update_tenant_product_and_change_is_audited(): void
    {
        $admin = User::factory()->create(['is_admin' => true]);
        $owner = User::factory()->create();
        $tenant = CommercialTenant::query()->create([
            'owner_id' => $owner->id,
            'name' => 'Editable Tenant',
            'slug' => 'editable-tenant',
            'status' => 'active',
        ]);
        $product = Product::withoutGlobalScope('commercial_tenant')->create([
            'tenant_id' => $tenant->id,
            'name' => 'Old Product Name',
            'slug' => 'old-product-name',
            'type' => 'software',
            'summary' => 'Old product summary',
            'description' => 'Old description',
            'price' => 100,
            'is_active' => true,
        ]);

        $this->actingAs($admin)
            ->get(route('admin.workspaces.content.edit', [$tenant, $product->id]))
            ->assertOk()
            ->assertSee('Old Product Name');

        $this->actingAs($admin)
            ->patch(route('admin.workspaces.content.update', [$tenant, $product->id]), [
                'name' => 'Updated Product Name',
                'slug' => 'updated-product-name',
                'type' => 'service',
                'summary' => 'Updated product summary with clear details.',
                'description' => 'Updated long description.',
                'price' => 250,
                'is_active' => 1,
            ])
            ->assertRedirect(route('admin.workspaces.content', $tenant))
            ->assertSessionHas('success');

        $this->assertDatabaseHas('cms_addon_products', [
            'id' => $product->id,
            'tenant_id' => $tenant->id,
            'name' => 'Updated Product Name',
            'slug' => 'updated-product-name',
            'price' => 250,
            'is_active' => true,
        ]);

        $event = CommercialTenantContentEvent::query()->where('product_id', $product->id)->firstOrFail();
        $this->assertSame($admin->id, $event->actor_user_id);
        $this->assertSame('product_updated', $event->action);
        $this->assertSame('Old Product Name', $event->before_values['name']);
        $this->assertSame('Updated Product Name', $event->after_values['name']);
    }

    public function test_admin_cannot_edit_a_product_through_another_tenants_route(): void
    {
        $admin = User::factory()->create(['is_admin' => true]);
        $owner = User::factory()->create();
        $alpha = CommercialTenant::query()->create([
            'owner_id' => $owner->id,
            'name' => 'Alpha Content',
            'slug' => 'alpha-content',
            'status' => 'active',
        ]);
        $beta = CommercialTenant::query()->create([
            'owner_id' => $owner->id,
            'name' => 'Beta Content',
            'slug' => 'beta-content',
            'status' => 'active',
        ]);
        $product = Product::withoutGlobalScope('commercial_tenant')->create([
            'tenant_id' => $beta->id,
            'name' => 'Beta Only Product',
            'slug' => 'beta-only-product',
            'type' => 'software',
            'summary' => 'Belongs only to beta tenant.',
            'price' => 100,
            'is_active' => true,
        ]);

        $this->actingAs($admin)
            ->get(route('admin.workspaces.content.edit', [$alpha, $product->id]))
            ->assertNotFound();

        $this->actingAs($admin)
            ->patch(route('admin.workspaces.content.update', [$alpha, $product->id]), [
                'name' => 'Attempted Cross Tenant Edit',
                'slug' => 'attempted-cross-tenant-edit',
                'type' => 'software',
                'summary' => 'This edit must not be applied to another workspace.',
                'price' => 1,
                'is_active' => 1,
            ])
            ->assertNotFound();

        $this->assertSame('Beta Only Product', $product->fresh()->name);
        $this->assertDatabaseMissing('commercial_tenant_content_events', ['product_id' => $product->id]);
    }

    public function test_customer_cannot_edit_products_from_admin_content_management(): void
    {
        $customer = User::factory()->create(['is_admin' => false]);
        $owner = User::factory()->create();
        $tenant = CommercialTenant::query()->create([
            'owner_id' => $owner->id,
            'name' => 'Protected Tenant',
            'slug' => 'protected-tenant',
            'status' => 'active',
        ]);
        $product = Product::withoutGlobalScope('commercial_tenant')->create([
            'tenant_id' => $tenant->id,
            'name' => 'Protected Product',
            'slug' => 'protected-product',
            'type' => 'software',
            'summary' => 'Protected product summary.',
            'price' => 100,
            'is_active' => true,
        ]);

        $this->actingAs($customer)
            ->get(route('admin.workspaces.content.edit', [$tenant, $product->id]))
            ->assertForbidden();
    }
}
