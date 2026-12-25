<?php

namespace Tests\Feature;

use App\Models\CommercialCustomer;
use App\Models\CommercialInvoice;
use App\Models\CommercialPayment;
use App\Models\CommercialPlan;
use App\Models\CommercialSubscription;
use App\Models\CommercialTenant;
use App\Models\User;
use App\Support\Commercial\CommercialBillingService;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Http;
use Tests\TestCase;

class CommercialRenewalInvoiceTest extends TestCase
{
    use RefreshDatabase;

    public function test_scheduled_command_creates_one_invoice_per_due_active_subscription_period(): void
    {
        $owner = User::factory()->create();
        $tenant = CommercialTenant::query()->create([
            'owner_id' => $owner->id,
            'name' => 'Renewal Workspace',
            'slug' => 'renewal-workspace',
            'status' => 'active',
        ]);
        $customer = CommercialCustomer::query()->create([
            'user_id' => $owner->id,
            'name' => $owner->name,
            'email' => $owner->email,
            'phone' => '01712345678',
        ]);
        $plan = CommercialPlan::query()->where('slug', 'saas-starter')->firstOrFail();
        $plan->update(['price' => 500, 'billing_cycle' => 'monthly']);
        $periodEnd = now()->addDays(5)->startOfSecond();

        $subscription = CommercialSubscription::query()->create([
            'customer_id' => $customer->id,
            'plan_id' => $plan->id,
            'tenant_id' => $tenant->id,
            'status' => 'active',
            'current_period_starts_at' => now()->subDays(25),
            'current_period_ends_at' => $periodEnd,
        ]);
        CommercialSubscription::query()->create([
            'customer_id' => $customer->id,
            'plan_id' => $plan->id,
            'tenant_id' => $tenant->id,
            'status' => 'active',
            'cancel_at_period_end' => true,
            'current_period_ends_at' => now()->addDays(3),
        ]);

        $this->artisan('commercial:renewal-invoices --days=7')->assertSuccessful();
        $this->artisan('commercial:renewal-invoices --days=7')->assertSuccessful();

        $this->assertSame(1, CommercialInvoice::query()->where('subscription_id', $subscription->id)->count());
        $invoice = CommercialInvoice::query()->where('subscription_id', $subscription->id)->firstOrFail();
        $this->assertSame('open', $invoice->status);
        $this->assertEquals($periodEnd, $invoice->period_starts_at);
        $this->assertEquals($periodEnd->copy()->addMonthNoOverflow(), $invoice->period_ends_at);
        $this->assertSame(500.0, (float) $invoice->amount);
    }

    public function test_customer_can_pay_open_renewal_invoice_and_extend_existing_subscription(): void
    {
        config([
            'commercial.saas.enabled' => true,
            'cms-addons.modules.sslcommerz.enabled' => true,
            'cms-addons.sslcommerz.mode' => 'sandbox',
            'cms-addons.sslcommerz.store_id' => 'test-store',
            'cms-addons.sslcommerz.store_password' => 'test-secret',
        ]);

        $owner = User::factory()->create(['email_verified_at' => now()]);
        $tenant = CommercialTenant::query()->create([
            'owner_id' => $owner->id,
            'name' => 'Pay Renewal Workspace',
            'slug' => 'pay-renewal-workspace',
            'status' => 'active',
        ]);
        $tenant->members()->attach($owner->id, ['role' => 'owner']);
        $customer = CommercialCustomer::query()->create([
            'user_id' => $owner->id,
            'name' => $owner->name,
            'email' => $owner->email,
            'phone' => '01712345678',
        ]);
        $plan = CommercialPlan::query()->where('slug', 'saas-starter')->firstOrFail();
        $plan->update(['price' => 500, 'billing_cycle' => 'monthly']);
        $periodStart = now()->addDay()->startOfSecond();
        $periodEnd = $periodStart->copy()->addMonthNoOverflow()->startOfSecond();
        $subscription = CommercialSubscription::query()->create([
            'customer_id' => $customer->id,
            'plan_id' => $plan->id,
            'tenant_id' => $tenant->id,
            'status' => 'active',
            'current_period_starts_at' => now()->subDays(29),
            'current_period_ends_at' => $periodStart,
        ]);
        $invoice = CommercialInvoice::query()->create([
            'customer_id' => $customer->id,
            'subscription_id' => $subscription->id,
            'invoice_number' => 'SIT-RENEW-PAY-0001',
            'amount' => 500,
            'currency' => 'BDT',
            'status' => 'open',
            'due_at' => $periodStart,
            'period_starts_at' => $periodStart,
            'period_ends_at' => $periodEnd,
            'line_items' => [['description' => 'SaaS Starter renewal', 'quantity' => 1, 'amount' => '500.00']],
        ]);

        Http::fake([
            'https://sandbox.sslcommerz.com/gwprocess/v4/api.php' => Http::response([
                'status' => 'SUCCESS',
                'GatewayPageURL' => 'https://sandbox.sslcommerz.com/gwprocess/v4/payment/renewal-test',
            ]),
        ]);

        $this->actingAs($owner)
            ->post(route('saas.workspace.billing.invoices.pay', [$tenant, $invoice]))
            ->assertRedirect('https://sandbox.sslcommerz.com/gwprocess/v4/payment/renewal-test');

        $payment = CommercialPayment::query()->where('invoice_id', $invoice->id)->firstOrFail();
        Http::fake([
            'https://sandbox.sslcommerz.com/validator/api/validationserverAPI.php*' => Http::response([
                'status' => 'VALID',
                'tran_id' => $payment->transaction_id,
                'val_id' => 'RENEWAL-VALIDATION-0001',
                'currency' => 'BDT',
                'amount' => '500.00',
                'store_id' => 'test-store',
                'risk_level' => '0',
            ]),
        ]);

        app(CommercialBillingService::class)->confirm('RENEWAL-VALIDATION-0001');

        $this->assertSame('paid', $invoice->fresh()->status);
        $this->assertSame('paid', $payment->fresh()->status);
        $this->assertSame('active', $subscription->fresh()->status);
        $this->assertEquals($periodStart, $subscription->fresh()->current_period_starts_at);
        $this->assertEquals($periodEnd, $subscription->fresh()->current_period_ends_at);
        $this->assertSame('active', $tenant->fresh()->status);
    }

    public function test_customer_cannot_pay_renewal_invoice_for_another_workspace(): void
    {
        config(['commercial.saas.enabled' => true]);

        $owner = User::factory()->create();
        $other = User::factory()->create(['email_verified_at' => now()]);
        $tenant = CommercialTenant::query()->create([
            'owner_id' => $owner->id,
            'name' => 'Private Renewal Workspace',
            'slug' => 'private-renewal-workspace',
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
            'current_period_ends_at' => now()->addDays(3),
        ]);
        $invoice = CommercialInvoice::query()->create([
            'customer_id' => $customer->id,
            'subscription_id' => $subscription->id,
            'invoice_number' => 'SIT-RENEW-PRIVATE-0001',
            'amount' => 500,
            'currency' => 'BDT',
            'status' => 'open',
            'period_starts_at' => $subscription->current_period_ends_at,
            'period_ends_at' => $subscription->current_period_ends_at->copy()->addMonth(),
        ]);

        $this->actingAs($other)
            ->post(route('saas.workspace.billing.invoices.pay', [$tenant, $invoice]))
            ->assertForbidden();
    }
}
