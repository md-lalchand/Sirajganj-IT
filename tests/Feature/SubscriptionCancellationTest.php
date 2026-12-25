<?php

namespace Tests\Feature;

use App\Models\CommercialCustomer;
use App\Models\CommercialPlan;
use App\Models\CommercialSubscription;
use App\Models\CommercialTenant;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class SubscriptionCancellationTest extends TestCase
{
    use RefreshDatabase;

    public function test_owner_can_schedule_cancellation_without_losing_access_before_period_end(): void
    {
        config(['commercial.saas.enabled' => true]);

        $owner = User::factory()->create(['email_verified_at' => now()]);
        $tenant = CommercialTenant::query()->create([
            'owner_id' => $owner->id,
            'name' => 'Cancellation Workspace',
            'slug' => 'cancellation-workspace',
            'status' => 'active',
        ]);
        $tenant->members()->attach($owner->id, ['role' => 'owner']);
        $customer = CommercialCustomer::query()->create([
            'user_id' => $owner->id,
            'name' => $owner->name,
            'email' => $owner->email,
        ]);
        $plan = CommercialPlan::query()->where('slug', 'saas-starter')->firstOrFail();
        $periodEnd = now()->addDays(10);
        $subscription = CommercialSubscription::query()->create([
            'customer_id' => $customer->id,
            'plan_id' => $plan->id,
            'tenant_id' => $tenant->id,
            'status' => 'active',
            'current_period_starts_at' => now()->subDays(20),
            'current_period_ends_at' => $periodEnd,
        ]);

        $this->actingAs($owner)
            ->post(route('saas.workspace.billing.cancel', $tenant), [
                'reason' => 'We are moving this workspace to another provider.',
            ])
            ->assertRedirect()
            ->assertSessionHas('success');

        $this->assertTrue($subscription->fresh()->cancel_at_period_end);
        $this->assertSame('active', $subscription->fresh()->status);
        $this->assertSame('active', $tenant->fresh()->status);
        $this->assertSame('We are moving this workspace to another provider.', $subscription->fresh()->cancellation_reason);

        $this->artisan('commercial:subscriptions:expire')->assertSuccessful();
        $this->assertSame('active', $subscription->fresh()->status);

        $this->travel(11)->days();
        $this->artisan('commercial:subscriptions:expire')->assertSuccessful();

        $this->assertSame('cancelled', $subscription->fresh()->status);
        $this->assertNotNull($subscription->fresh()->cancelled_at);
        $this->assertSame('suspended', $tenant->fresh()->status);
    }

    public function test_user_without_workspace_owner_or_admin_role_cannot_cancel_subscription(): void
    {
        config(['commercial.saas.enabled' => true]);

        $owner = User::factory()->create();
        $other = User::factory()->create(['email_verified_at' => now()]);
        $tenant = CommercialTenant::query()->create([
            'owner_id' => $owner->id,
            'name' => 'Private Workspace',
            'slug' => 'private-cancellation-workspace',
            'status' => 'active',
        ]);
        $customer = CommercialCustomer::query()->create([
            'user_id' => $owner->id,
            'name' => $owner->name,
            'email' => $owner->email,
        ]);
        $plan = CommercialPlan::query()->where('slug', 'saas-starter')->firstOrFail();
        $subscription = CommercialSubscription::query()->create([
            'customer_id' => $customer->id,
            'plan_id' => $plan->id,
            'tenant_id' => $tenant->id,
            'status' => 'active',
            'current_period_ends_at' => now()->addDays(5),
        ]);

        $this->actingAs($other)
            ->post(route('saas.workspace.billing.cancel', $tenant), [
                'reason' => 'I should not be able to cancel this workspace.',
            ])
            ->assertForbidden();

        $this->assertFalse($subscription->fresh()->cancel_at_period_end);
    }

    public function test_pending_subscription_cannot_be_cancelled_from_customer_portal(): void
    {
        config(['commercial.saas.enabled' => true]);

        $owner = User::factory()->create(['email_verified_at' => now()]);
        $tenant = CommercialTenant::query()->create([
            'owner_id' => $owner->id,
            'name' => 'Pending Workspace',
            'slug' => 'pending-cancellation-workspace',
            'status' => 'trial',
        ]);
        $tenant->members()->attach($owner->id, ['role' => 'owner']);
        $customer = CommercialCustomer::query()->create([
            'user_id' => $owner->id,
            'name' => $owner->name,
            'email' => $owner->email,
        ]);
        $plan = CommercialPlan::query()->where('slug', 'saas-starter')->firstOrFail();
        $subscription = CommercialSubscription::query()->create([
            'customer_id' => $customer->id,
            'plan_id' => $plan->id,
            'tenant_id' => $tenant->id,
            'status' => 'pending',
            'current_period_ends_at' => now()->addDays(5),
        ]);

        $this->actingAs($owner)
            ->post(route('saas.workspace.billing.cancel', $tenant), [
                'reason' => 'Cancel this pending checkout attempt.',
            ])
            ->assertRedirect()
            ->assertSessionHasErrors('cancellation');

        $this->assertSame('pending', $subscription->fresh()->status);
        $this->assertFalse($subscription->fresh()->cancel_at_period_end);
    }
}
