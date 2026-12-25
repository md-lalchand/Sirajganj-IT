<?php

namespace Tests\Feature;

use App\Models\CommercialCustomer;
use App\Models\CommercialLicense;
use App\Models\CommercialPlan;
use App\Models\CommercialTenant;
use App\Models\User;
use App\Support\Commercial\LicenseService;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class CommercialEditionTest extends TestCase
{
    use RefreshDatabase;

    public function test_license_keys_are_stored_as_hashes_and_activation_is_domain_bound(): void
    {
        $keyPair = openssl_pkey_new(['private_key_bits' => 2048, 'private_key_type' => OPENSSL_KEYTYPE_RSA]);
        openssl_pkey_export($keyPair, $privateKey);
        config(['commercial.license.private_key' => $privateKey]);

        $plan = CommercialPlan::query()->where('slug', 'self-hosted-standard')->firstOrFail();
        $customer = CommercialCustomer::query()->create(['name' => 'Test Customer', 'email' => 'license@example.com']);
        $issued = app(LicenseService::class)->issue($customer, $plan, 'customer.example.com');

        $this->assertNotSame($issued['license_key'], $issued['license']->key_hash);
        $this->assertSame(hash('sha256', $issued['license_key']), $issued['license']->key_hash);

        $activation = app(LicenseService::class)->activate($issued['license_key'], 'instance-test-00000001', 'https://customer.example.com');
        $this->assertSame('RS256', $activation['algorithm']);
        $this->assertSame('customer.example.com', $activation['payload']['domain']);
        $this->assertSame(1, $issued['license']->activations()->count());

        $this->expectException(\RuntimeException::class);
        app(LicenseService::class)->activate($issued['license_key'], 'instance-test-00000002', 'other.example.com');
    }

    public function test_license_activation_limit_is_enforced(): void
    {
        $keyPair = openssl_pkey_new(['private_key_bits' => 2048, 'private_key_type' => OPENSSL_KEYTYPE_RSA]);
        openssl_pkey_export($keyPair, $privateKey);
        config(['commercial.license.private_key' => $privateKey]);

        $plan = CommercialPlan::query()->where('slug', 'self-hosted-standard')->firstOrFail();
        $customer = CommercialCustomer::query()->create(['name' => 'Limit Customer', 'email' => 'limit@example.com']);
        $issued = app(LicenseService::class)->issue($customer, $plan, 'limit.example.com');

        app(LicenseService::class)->activate($issued['license_key'], 'instance-limit-00001', 'limit.example.com');
        $this->expectException(\RuntimeException::class);
        app(LicenseService::class)->activate($issued['license_key'], 'instance-limit-00002', 'limit.example.com');
    }

    public function test_authenticated_customer_can_create_a_trial_saas_workspace(): void
    {
        $user = User::factory()->create();
        $this->actingAs($user)->post(route('saas.workspace.store'), [
            'name' => 'Acme Workspace',
            'slug' => 'acme-workspace',
        ])->assertRedirect();

        $tenant = CommercialTenant::query()->where('slug', 'acme-workspace')->firstOrFail();
        $this->assertSame($user->id, $tenant->owner_id);
        $this->assertDatabaseHas('commercial_tenant_user', ['tenant_id' => $tenant->id, 'user_id' => $user->id, 'role' => 'owner']);
        $this->assertDatabaseHas('commercial_subscriptions', ['tenant_id' => $tenant->id, 'status' => 'trialing']);
    }
}
