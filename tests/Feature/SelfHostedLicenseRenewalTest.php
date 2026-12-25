<?php

namespace Tests\Feature;

use App\Models\CommercialCustomer;
use App\Models\CommercialInvoice;
use App\Models\CommercialLicense;
use App\Models\CommercialPayment;
use App\Models\CommercialPlan;
use App\Models\User;
use App\Support\Commercial\CommercialBillingService;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Http;
use Tests\TestCase;

class SelfHostedLicenseRenewalTest extends TestCase
{
    use RefreshDatabase;

    public function test_customer_can_pay_for_license_renewal_and_expiry_extends_only_after_gateway_validation(): void
    {
        config([
            'commercial.saas.enabled' => true,
            'cms-addons.modules.sslcommerz.enabled' => true,
            'cms-addons.sslcommerz.mode' => 'sandbox',
            'cms-addons.sslcommerz.store_id' => 'test-store',
            'cms-addons.sslcommerz.store_password' => 'test-secret',
        ]);

        $user = User::factory()->create(['email_verified_at' => now()]);
        $customer = CommercialCustomer::query()->create([
            'user_id' => $user->id,
            'name' => $user->name,
            'email' => $user->email,
            'phone' => '01712345678',
        ]);
        $plan = CommercialPlan::query()->where('slug', 'self-hosted-business')->firstOrFail();
        $plan->update(['price' => 1200, 'billing_cycle' => 'yearly']);
        $expiresAt = now()->addDays(3)->startOfSecond();
        $license = CommercialLicense::query()->create([
            'customer_id' => $customer->id,
            'plan_id' => $plan->id,
            'key_hash' => hash('sha256', 'SIT-RENEWAL-KEY-TEST'),
            'key_prefix' => 'SIT-RENEW',
            'deployment_type' => 'self_hosted',
            'status' => 'active',
            'max_activations' => 3,
            'starts_at' => now()->subYear(),
            'expires_at' => $expiresAt,
        ]);

        Http::fake([
            'https://sandbox.sslcommerz.com/gwprocess/v4/api.php' => Http::response([
                'status' => 'SUCCESS',
                'GatewayPageURL' => 'https://sandbox.sslcommerz.com/gwprocess/v4/payment/license-renewal-test',
            ]),
        ]);

        $this->actingAs($user)
            ->post(route('saas.licenses.renew', $license), ['phone' => '01712345678'])
            ->assertRedirect('https://sandbox.sslcommerz.com/gwprocess/v4/payment/license-renewal-test');

        $invoice = CommercialInvoice::query()->where('license_id', $license->id)->firstOrFail();
        $payment = CommercialPayment::query()->where('invoice_id', $invoice->id)->firstOrFail();
        $this->assertSame('open', $invoice->status);
        $this->assertSame($expiresAt->toDateTimeString(), $invoice->period_starts_at->toDateTimeString());
        $this->assertSame($expiresAt->toDateTimeString(), $license->fresh()->expires_at->toDateTimeString());

        Http::fake([
            'https://sandbox.sslcommerz.com/validator/api/validationserverAPI.php*' => Http::response([
                'status' => 'VALID',
                'tran_id' => $payment->transaction_id,
                'val_id' => 'LICENSE-RENEW-VALIDATION-0001',
                'currency' => 'BDT',
                'amount' => '1200.00',
                'store_id' => 'test-store',
                'risk_level' => '0',
            ]),
        ]);

        app(CommercialBillingService::class)->confirm('LICENSE-RENEW-VALIDATION-0001');

        $this->assertSame('paid', $invoice->fresh()->status);
        $this->assertSame('paid', $payment->fresh()->status);
        $this->assertSame($invoice->period_ends_at->toDateTimeString(), $license->fresh()->expires_at->toDateTimeString());
        $this->assertDatabaseHas('commercial_license_events', [
            'license_id' => $license->id,
            'action' => 'renewed',
        ]);
    }

    public function test_customer_cannot_renew_another_customers_license(): void
    {
        config(['commercial.saas.enabled' => true]);

        $owner = User::factory()->create();
        $other = User::factory()->create(['email_verified_at' => now()]);
        $customer = CommercialCustomer::query()->create([
            'user_id' => $owner->id,
            'name' => $owner->name,
            'email' => $owner->email,
        ]);
        $plan = CommercialPlan::query()->where('slug', 'self-hosted-business')->firstOrFail();
        $license = CommercialLicense::query()->create([
            'customer_id' => $customer->id,
            'plan_id' => $plan->id,
            'key_hash' => hash('sha256', 'SIT-OTHER-RENEWAL-KEY'),
            'key_prefix' => 'SIT-OTHER',
            'deployment_type' => 'self_hosted',
            'status' => 'active',
            'max_activations' => 1,
            'expires_at' => now()->addDays(2),
        ]);

        $this->actingAs($other)
            ->post(route('saas.licenses.renew', $license), ['phone' => '01712345678'])
            ->assertNotFound();

        $this->assertDatabaseMissing('commercial_invoices', ['license_id' => $license->id]);
    }

    public function test_revoked_license_cannot_be_renewed(): void
    {
        config(['commercial.saas.enabled' => true]);

        $user = User::factory()->create(['email_verified_at' => now()]);
        $customer = CommercialCustomer::query()->create([
            'user_id' => $user->id,
            'name' => $user->name,
            'email' => $user->email,
            'phone' => '01712345678',
        ]);
        $plan = CommercialPlan::query()->where('slug', 'self-hosted-business')->firstOrFail();
        $license = CommercialLicense::query()->create([
            'customer_id' => $customer->id,
            'plan_id' => $plan->id,
            'key_hash' => hash('sha256', 'SIT-REVOKED-RENEWAL-KEY'),
            'key_prefix' => 'SIT-REVOK',
            'deployment_type' => 'self_hosted',
            'status' => 'revoked',
            'max_activations' => 1,
            'expires_at' => now()->addDays(2),
            'revoked_at' => now(),
        ]);

        $this->actingAs($user)
            ->from(route('saas.licenses.index'))
            ->post(route('saas.licenses.renew', $license), ['phone' => '01712345678'])
            ->assertRedirect(route('saas.licenses.index'))
            ->assertSessionHasErrors('license');

        $this->assertDatabaseMissing('commercial_invoices', ['license_id' => $license->id]);
    }

    public function test_lifetime_license_cannot_be_renewed_through_paid_renewal_checkout(): void
    {
        config(['commercial.saas.enabled' => true]);

        $user = User::factory()->create(['email_verified_at' => now()]);
        $customer = CommercialCustomer::query()->create([
            'user_id' => $user->id,
            'name' => $user->name,
            'email' => $user->email,
            'phone' => '01712345678',
        ]);
        $plan = CommercialPlan::query()->where('slug', 'self-hosted-standard')->firstOrFail();
        $license = CommercialLicense::query()->create([
            'customer_id' => $customer->id,
            'plan_id' => $plan->id,
            'key_hash' => hash('sha256', 'SIT-LIFETIME-KEY'),
            'key_prefix' => 'SIT-LIFE',
            'deployment_type' => 'self_hosted',
            'status' => 'active',
            'max_activations' => 1,
            'expires_at' => null,
        ]);

        $this->actingAs($user)
            ->from(route('saas.licenses.index'))
            ->post(route('saas.licenses.renew', $license), ['phone' => '01712345678'])
            ->assertRedirect(route('saas.licenses.index'))
            ->assertSessionHasErrors('license');

        $this->assertDatabaseMissing('commercial_invoices', ['license_id' => $license->id]);
    }
}
