<?php

namespace Tests\Feature;

use App\Models\CommercialCustomer;
use App\Models\CommercialLicense;
use App\Models\CommercialLicenseActivation;
use App\Models\CommercialPlan;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class CustomerLicensePortalTest extends TestCase
{
    use RefreshDatabase;

    public function test_verified_customer_can_view_and_deactivate_their_own_license_installation(): void
    {
        config(['commercial.saas.enabled' => true]);

        $user = User::factory()->create(['email_verified_at' => now()]);
        $customer = CommercialCustomer::query()->create([
            'name' => $user->name,
            'email' => $user->email,
        ]);
        $plan = CommercialPlan::query()->where('slug', 'self-hosted-standard')->firstOrFail();
        $license = CommercialLicense::query()->create([
            'customer_id' => $customer->id,
            'plan_id' => $plan->id,
            'key_hash' => hash('sha256', 'SIT-PORTAL-TEST-KEY'),
            'key_prefix' => 'SIT-PORTAL',
            'deployment_type' => 'self_hosted',
            'status' => 'active',
            'max_activations' => 2,
            'starts_at' => now(),
        ]);
        $activation = CommercialLicenseActivation::query()->create([
            'license_id' => $license->id,
            'instance_id' => 'portal-instance-000001',
            'domain' => 'portal.example.com',
            'activated_at' => now(),
            'last_seen_at' => now(),
        ]);

        $this->actingAs($user)
            ->get(route('saas.licenses.index'))
            ->assertOk()
            ->assertSee('My software licenses')
            ->assertSee('portal.example.com');

        $this->actingAs($user)
            ->post(route('saas.licenses.activations.deactivate', [$license, $activation]))
            ->assertRedirect()
            ->assertSessionHas('success');

        $this->assertNotNull($activation->fresh()->deactivated_at);
        $this->assertSame($user->id, $customer->fresh()->user_id);
        $this->assertDatabaseHas('commercial_license_events', [
            'license_id' => $license->id,
            'actor_user_id' => $user->id,
            'action' => 'customer_deactivated',
        ]);
    }

    public function test_customer_cannot_deactivate_another_customers_license(): void
    {
        config(['commercial.saas.enabled' => true]);

        $owner = User::factory()->create(['email_verified_at' => now()]);
        $other = User::factory()->create(['email_verified_at' => now()]);
        $customer = CommercialCustomer::query()->create([
            'user_id' => $other->id,
            'name' => $other->name,
            'email' => $other->email,
        ]);
        $plan = CommercialPlan::query()->where('slug', 'self-hosted-standard')->firstOrFail();
        $license = CommercialLicense::query()->create([
            'customer_id' => $customer->id,
            'plan_id' => $plan->id,
            'key_hash' => hash('sha256', 'SIT-PORTAL-OTHER-KEY'),
            'key_prefix' => 'SIT-OTHER',
            'deployment_type' => 'self_hosted',
            'status' => 'active',
            'max_activations' => 1,
        ]);
        $activation = CommercialLicenseActivation::query()->create([
            'license_id' => $license->id,
            'instance_id' => 'other-instance-000001',
            'domain' => 'other.example.com',
            'activated_at' => now(),
        ]);

        $this->actingAs($owner)
            ->post(route('saas.licenses.activations.deactivate', [$license, $activation]))
            ->assertNotFound();

        $this->assertNull($activation->fresh()->deactivated_at);
    }

    public function test_single_admin_can_revoke_license_with_reason_and_deactivate_all_installations(): void
    {
        $admin = User::factory()->create(['is_admin' => true]);
        $customer = CommercialCustomer::query()->create([
            'name' => 'Revocation Customer',
            'email' => 'revocation@example.com',
        ]);
        $plan = CommercialPlan::query()->where('slug', 'self-hosted-standard')->firstOrFail();
        $license = CommercialLicense::query()->create([
            'customer_id' => $customer->id,
            'plan_id' => $plan->id,
            'key_hash' => hash('sha256', 'SIT-REVOKE-TEST-KEY'),
            'key_prefix' => 'SIT-REVOKE',
            'deployment_type' => 'self_hosted',
            'status' => 'active',
            'max_activations' => 2,
        ]);
        $activation = CommercialLicenseActivation::query()->create([
            'license_id' => $license->id,
            'instance_id' => 'revoke-instance-0001',
            'domain' => 'revoke.example.com',
            'activated_at' => now(),
        ]);

        $this->actingAs($admin)
            ->post(route('admin.commercial.licenses.revoke', $license), [
                'reason' => 'Customer requested license cancellation.',
            ])
            ->assertRedirect()
            ->assertSessionHas('success');

        $this->assertSame('revoked', $license->fresh()->status);
        $this->assertNotNull($license->fresh()->revoked_at);
        $this->assertNotNull($activation->fresh()->deactivated_at);
        $this->assertDatabaseHas('commercial_license_events', [
            'license_id' => $license->id,
            'actor_user_id' => $admin->id,
            'action' => 'admin_revoked',
            'reason' => 'Customer requested license cancellation.',
        ]);
    }
}
