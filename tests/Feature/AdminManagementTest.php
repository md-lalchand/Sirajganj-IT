<?php

namespace Tests\Feature;

use App\Models\CommercialCustomer;
use App\Models\CommercialInvoice;
use App\Models\CommercialPayment;
use App\Models\CommercialPlan;
use App\Models\CommercialSubscription;
use App\Models\CommercialTenant;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class AdminManagementTest extends TestCase
{
    use RefreshDatabase;

    public function test_single_admin_can_view_customer_workspace_payment_and_invoice_registers(): void
    {
        $admin = User::factory()->create(['is_admin' => true]);
        $owner = User::factory()->create();
        $customer = CommercialCustomer::query()->create([
            'user_id' => $owner->id,
            'name' => 'Admin Test Customer',
            'email' => 'admin-customer@example.com',
            'company' => 'Example Company',
        ]);
        $plan = CommercialPlan::query()->where('slug', 'saas-starter')->firstOrFail();
        $tenant = CommercialTenant::query()->create([
            'owner_id' => $owner->id,
            'plan_id' => $plan->id,
            'name' => 'Admin Test Workspace',
            'slug' => 'admin-test-workspace',
            'status' => 'active',
        ]);
        $tenant->members()->attach($owner->id, ['role' => 'owner']);
        $subscription = CommercialSubscription::query()->create([
            'customer_id' => $customer->id,
            'plan_id' => $plan->id,
            'tenant_id' => $tenant->id,
            'status' => 'active',
        ]);
        $invoice = CommercialInvoice::query()->create([
            'customer_id' => $customer->id,
            'subscription_id' => $subscription->id,
            'invoice_number' => 'SIT-ADMIN-INV-001',
            'amount' => 750,
            'currency' => 'BDT',
            'status' => 'paid',
        ]);
        CommercialPayment::query()->create([
            'invoice_id' => $invoice->id,
            'gateway' => 'sslcommerz',
            'transaction_id' => 'SIT-ADMIN-TXN-001',
            'amount' => 750,
            'currency' => 'BDT',
            'status' => 'success',
            'paid_at' => now(),
        ]);

        $this->actingAs($admin)
            ->get(route('admin.customers.index'))
            ->assertOk()
            ->assertSee('Admin Test Customer')
            ->assertSee('admin-customer@example.com');

        $this->get(route('admin.workspaces.index'))
            ->assertOk()
            ->assertSee('Admin Test Workspace')
            ->assertSee('admin-test-workspace');

        $this->get(route('admin.payments.index'))
            ->assertOk()
            ->assertSee('SIT-ADMIN-TXN-001')
            ->assertSee('SSLCOMMERZ');

        $this->get(route('admin.invoices.index'))
            ->assertOk()
            ->assertSee('SIT-ADMIN-INV-001')
            ->assertSee('Admin Test Customer');

        $this->get(route('admin.customers.show', $customer))
            ->assertOk()
            ->assertSee('SaaS subscriptions & invoices', false)
            ->assertSee('SIT-ADMIN-INV-001');

        $this->get(route('admin.workspaces.show', $tenant))
            ->assertOk()
            ->assertSee('Admin Test Workspace')
            ->assertSee('Subscription history');

        $this->get(route('admin.subscriptions.index'))
            ->assertOk()
            ->assertSee('Subscription Monitoring')
            ->assertSee('Admin Test Customer')
            ->assertSee('Renewing in 30 days');
    }

    public function test_customer_cannot_access_the_single_admin_management_pages(): void
    {
        $customer = User::factory()->create(['is_admin' => false]);

        $this->actingAs($customer)
            ->get(route('admin.customers.index'))
            ->assertForbidden();
    }
}
