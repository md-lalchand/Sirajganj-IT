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
use App\Support\Commercial\LicenseService;
use Illuminate\Auth\Notifications\VerifyEmail;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Notification;
use Illuminate\Support\Facades\Storage;
use Sirajganj\CmsAddons\Models\Product;
use Sirajganj\CmsAddons\Support\TenantContext;
use Tests\TestCase;

class CommercialEditionTest extends TestCase
{
    use RefreshDatabase;

    public function test_unverified_browser_failure_callback_cannot_mark_a_payment_failed(): void
    {
        config(['commercial.saas.enabled' => true]);

        $owner = User::factory()->create();
        $tenant = CommercialTenant::query()->create(['owner_id' => $owner->id, 'name' => 'Callback Workspace', 'slug' => 'callback-workspace', 'status' => 'trial']);
        $customer = CommercialCustomer::query()->create(['user_id' => $owner->id, 'name' => $owner->name, 'email' => $owner->email]);
        $plan = CommercialPlan::query()->where('slug', 'saas-starter')->firstOrFail();
        $subscription = CommercialSubscription::query()->create(['customer_id' => $customer->id, 'plan_id' => $plan->id, 'tenant_id' => $tenant->id, 'status' => 'pending']);
        $invoice = CommercialInvoice::query()->create(['customer_id' => $customer->id, 'subscription_id' => $subscription->id, 'invoice_number' => 'SIT-INV-CALLBACK-0001', 'amount' => 500, 'currency' => 'BDT', 'status' => 'open']);
        $payment = CommercialPayment::query()->create(['invoice_id' => $invoice->id, 'gateway' => 'sslcommerz', 'transaction_id' => 'SIT-SUB-CALLBACK-0001', 'amount' => 500, 'currency' => 'BDT', 'status' => 'pending']);

        $this->post('/api/v1/billing/sslcommerz/fail', ['tran_id' => $payment->transaction_id])
            ->assertRedirect(route('saas.workspace.billing', $tenant));

        $this->assertSame('pending', $payment->fresh()->status);
        $this->assertSame('open', $invoice->fresh()->status);
        $this->assertSame('trial', $tenant->fresh()->status);
    }

    public function test_sslcommerz_billing_verifies_amount_and_activates_subscription_idempotently(): void
    {
        config([
            'cms-addons.modules.sslcommerz.enabled' => true,
            'cms-addons.sslcommerz.mode' => 'sandbox',
            'cms-addons.sslcommerz.store_id' => 'test-store',
            'cms-addons.sslcommerz.store_password' => 'test-secret',
            'app.url' => 'https://sirajganj-it.test',
        ]);

        $owner = User::factory()->create();
        $tenant = CommercialTenant::query()->create(['owner_id' => $owner->id, 'name' => 'Billing Workspace', 'slug' => 'billing-workspace', 'status' => 'trial']);
        $customer = CommercialCustomer::query()->create(['user_id' => $owner->id, 'name' => $owner->name, 'email' => $owner->email, 'phone' => '01712345678']);
        $plan = CommercialPlan::query()->where('slug', 'saas-starter')->firstOrFail();
        $plan->update(['price' => 500, 'billing_cycle' => 'monthly']);
        $subscription = CommercialSubscription::query()->create([
            'customer_id' => $customer->id,
            'plan_id' => $plan->id,
            'tenant_id' => $tenant->id,
            'status' => 'pending',
            'current_period_starts_at' => now(),
        ]);
        $invoice = CommercialInvoice::query()->create([
            'customer_id' => $customer->id,
            'subscription_id' => $subscription->id,
            'invoice_number' => 'SIT-INV-TEST-0001',
            'amount' => 500,
            'currency' => 'BDT',
            'status' => 'open',
            'line_items' => [['description' => 'SaaS Starter', 'amount' => '500.00']],
        ]);
        $payment = CommercialPayment::query()->create([
            'invoice_id' => $invoice->id,
            'gateway' => 'sslcommerz',
            'transaction_id' => 'SIT-SUB-TEST-000000000001',
            'amount' => 500,
            'currency' => 'BDT',
            'status' => 'pending',
        ]);

        Http::fake([
            'https://sandbox.sslcommerz.com/gwprocess/v4/api.php' => Http::response([
                'status' => 'SUCCESS',
                'GatewayPageURL' => 'https://sandbox.sslcommerz.com/gwprocess/v4/payment/test',
            ]),
            'https://sandbox.sslcommerz.com/validator/api/validationserverAPI.php*' => Http::response([
                'status' => 'VALID',
                'tran_id' => $payment->transaction_id,
                'val_id' => 'VALIDATION-0001',
                'currency' => 'BDT',
                'amount' => '500.00',
                'store_id' => 'test-store',
                'risk_level' => '0',
            ]),
        ]);

        $checkoutUrl = app(CommercialBillingService::class)->startCheckout($invoice, $subscription, $payment);
        $this->assertSame('https://sandbox.sslcommerz.com/gwprocess/v4/payment/test', $checkoutUrl);

        $settled = app(CommercialBillingService::class)->confirm('VALIDATION-0001');
        $this->assertSame('paid', $settled->status);
        $this->assertSame('paid', $invoice->fresh()->status);
        $this->assertSame('active', $subscription->fresh()->status);
        $this->assertSame('active', $tenant->fresh()->status);
        $periodEnd = $subscription->fresh()->current_period_ends_at;

        app(CommercialBillingService::class)->confirm('VALIDATION-0001');
        $this->assertEquals($periodEnd, $subscription->fresh()->current_period_ends_at);
        Http::assertSent(fn ($request) => $request->url() === 'https://sandbox.sslcommerz.com/gwprocess/v4/api.php');
    }

    public function test_sslcommerz_amount_mismatch_never_marks_an_invoice_paid(): void
    {
        config([
            'cms-addons.modules.sslcommerz.enabled' => true,
            'cms-addons.sslcommerz.mode' => 'sandbox',
            'cms-addons.sslcommerz.store_id' => 'test-store',
            'cms-addons.sslcommerz.store_password' => 'test-secret',
        ]);

        $owner = User::factory()->create();
        $tenant = CommercialTenant::query()->create(['owner_id' => $owner->id, 'name' => 'Mismatch Workspace', 'slug' => 'mismatch-workspace', 'status' => 'trial']);
        $customer = CommercialCustomer::query()->create(['user_id' => $owner->id, 'name' => $owner->name, 'email' => $owner->email]);
        $plan = CommercialPlan::query()->where('slug', 'saas-starter')->firstOrFail();
        $subscription = CommercialSubscription::query()->create(['customer_id' => $customer->id, 'plan_id' => $plan->id, 'tenant_id' => $tenant->id, 'status' => 'pending']);
        $invoice = CommercialInvoice::query()->create(['customer_id' => $customer->id, 'subscription_id' => $subscription->id, 'invoice_number' => 'SIT-INV-MISMATCH-0001', 'amount' => 500, 'currency' => 'BDT', 'status' => 'open']);
        $payment = CommercialPayment::query()->create(['invoice_id' => $invoice->id, 'gateway' => 'sslcommerz', 'transaction_id' => 'SIT-SUB-MISMATCH-000001', 'amount' => 500, 'currency' => 'BDT', 'status' => 'pending']);

        Http::fake([
            'https://sandbox.sslcommerz.com/validator/api/validationserverAPI.php*' => Http::response([
                'status' => 'VALID',
                'tran_id' => $payment->transaction_id,
                'val_id' => 'VALIDATION-MISMATCH',
                'currency' => 'BDT',
                'amount' => '499.00',
                'store_id' => 'test-store',
                'risk_level' => '0',
            ]),
        ]);

        try {
            app(CommercialBillingService::class)->confirm('VALIDATION-MISMATCH');
            $this->fail('An amount mismatch must be rejected.');
        } catch (\RuntimeException $exception) {
            $this->assertStringContainsString('amount does not match', $exception->getMessage());
        }

        $this->assertSame('pending', $payment->fresh()->status);
        $this->assertSame('open', $invoice->fresh()->status);
        $this->assertSame('trial', $tenant->fresh()->status);
    }

    public function test_sslcommerz_checkout_rejects_untrusted_gateway_hosts(): void
    {
        config([
            'cms-addons.modules.sslcommerz.enabled' => true,
            'cms-addons.sslcommerz.mode' => 'sandbox',
            'cms-addons.sslcommerz.store_id' => 'test-store',
            'cms-addons.sslcommerz.store_password' => 'test-secret',
        ]);

        $owner = User::factory()->create();
        $customer = CommercialCustomer::query()->create(['user_id' => $owner->id, 'name' => $owner->name, 'email' => $owner->email]);
        $plan = CommercialPlan::query()->where('slug', 'saas-starter')->firstOrFail();
        $subscription = CommercialSubscription::query()->create(['customer_id' => $customer->id, 'plan_id' => $plan->id, 'status' => 'pending']);
        $invoice = CommercialInvoice::query()->create(['customer_id' => $customer->id, 'subscription_id' => $subscription->id, 'invoice_number' => 'SIT-INV-HOST-0001', 'amount' => 500, 'currency' => 'BDT', 'status' => 'open']);
        $payment = CommercialPayment::query()->create(['invoice_id' => $invoice->id, 'gateway' => 'sslcommerz', 'transaction_id' => 'SIT-SUB-HOST-000001', 'amount' => 500, 'currency' => 'BDT', 'status' => 'pending']);

        Http::fake(['https://sandbox.sslcommerz.com/gwprocess/v4/api.php' => Http::response([
            'status' => 'SUCCESS',
            'GatewayPageURL' => 'https://evil.example/checkout',
        ])]);

        $this->expectException(\RuntimeException::class);
        app(CommercialBillingService::class)->startCheckout($invoice, $subscription, $payment);
    }

    public function test_expired_trial_workspace_owner_can_still_open_billing_to_renew(): void
    {
        config(['commercial.saas.enabled' => true]);

        $user = User::factory()->create();
        $tenant = CommercialTenant::query()->create([
            'owner_id' => $user->id,
            'name' => 'Expired Trial',
            'slug' => 'expired-trial',
            'status' => 'trial',
            'trial_ends_at' => now()->subDay(),
        ]);
        $tenant->members()->attach($user->id, ['role' => 'owner']);

        $this->actingAs($user)
            ->get(route('saas.workspace.billing', $tenant))
            ->assertOk()
            ->assertSee('Subscription');

        $this->get(route('saas.workspace.products.index', $tenant))->assertStatus(402);
    }

    public function test_saas_routes_are_disabled_until_the_operator_enables_the_platform(): void
    {
        config(['commercial.saas.enabled' => false]);

        $owner = User::factory()->create();
        $tenant = CommercialTenant::query()->create(['owner_id' => $owner->id, 'name' => 'Disabled SaaS', 'slug' => 'disabled-saas', 'status' => 'trial']);
        $context = app(TenantContext::class);
        $context->set($tenant->id);
        Product::query()->create(['name' => 'Private disabled tenant product', 'slug' => 'private-disabled-product', 'type' => 'software', 'summary' => 'Private', 'price' => 100, 'is_active' => true]);
        $context->set(null);

        $this->assertSame(0, Product::query()->count());
        $this->get(route('saas.register'))->assertNotFound();
        $this->get(route('saas.login'))->assertNotFound();
    }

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
        $publicKey = openssl_pkey_get_details($keyPair)['key'];
        $encodedPayload = rtrim(strtr(base64_encode(json_encode($activation['payload'], JSON_THROW_ON_ERROR)), '+/', '-_'), '=');
        $this->assertSame(1, openssl_verify($encodedPayload, base64_decode($activation['signature']), $publicKey, OPENSSL_ALGO_SHA256));
        $this->assertSame('customer.example.com', $issued['license']->fresh()->licensed_domain);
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

    public function test_license_activation_and_deactivation_endpoints_remain_accessible_when_license_enforcement_is_enabled(): void
    {
        config(['commercial.license.enforced' => true]);

        $this->postJson(route('commercial.api.licenses.activate'), [])->assertUnprocessable();
        $this->postJson(route('commercial.api.licenses.deactivate'), [])->assertUnprocessable();
    }

    public function test_self_hosted_license_enforcement_fails_closed_without_a_valid_signed_license(): void
    {
        Storage::fake('local');
        config(['commercial.license.enforced' => true]);

        $this->get('/admin/login')->assertStatus(402);
    }

    public function test_reactivation_cannot_bypass_the_license_activation_limit(): void
    {
        $keyPair = openssl_pkey_new(['private_key_bits' => 2048, 'private_key_type' => OPENSSL_KEYTYPE_RSA]);
        openssl_pkey_export($keyPair, $privateKey);
        config(['commercial.license.private_key' => $privateKey]);

        $plan = CommercialPlan::query()->where('slug', 'self-hosted-standard')->firstOrFail();
        $customer = CommercialCustomer::query()->create(['name' => 'Reactivation Customer', 'email' => 'reactivation@example.com']);
        $issued = app(LicenseService::class)->issue($customer, $plan, 'reactivation.example.com');
        $service = app(LicenseService::class);

        $service->activate($issued['license_key'], 'instance-reactivation-001', 'reactivation.example.com');
        $service->deactivate($issued['license_key'], 'instance-reactivation-001');
        $service->activate($issued['license_key'], 'instance-reactivation-002', 'reactivation.example.com');

        $this->expectException(\RuntimeException::class);
        $service->activate($issued['license_key'], 'instance-reactivation-001', 'reactivation.example.com');
    }

    public function test_saas_registration_requires_email_verification_before_workspace_creation(): void
    {
        config(['commercial.saas.enabled' => true]);

        Notification::fake();

        $this->post(route('saas.register.store'), [
            'name' => 'New Customer',
            'email' => 'new-customer@example.com',
            'password' => 'A-Strong-Passphrase-2026!',
            'password_confirmation' => 'A-Strong-Passphrase-2026!',
        ])->assertRedirect(route('verification.notice'));

        $user = User::query()->where('email', 'new-customer@example.com')->firstOrFail();
        $this->assertNull($user->email_verified_at);
        Notification::assertSentTo($user, VerifyEmail::class);

        $this->actingAs($user)->post(route('saas.workspace.store'), [
            'name' => 'Blocked Workspace',
            'slug' => 'blocked-workspace',
        ])->assertRedirect(route('verification.notice'));

        $this->assertDatabaseMissing('commercial_tenants', ['slug' => 'blocked-workspace']);
    }

    public function test_saas_cms_records_are_isolated_between_workspaces(): void
    {
        config(['commercial.saas.enabled' => true]);

        $owner = User::factory()->create();
        $first = CommercialTenant::query()->create(['owner_id' => $owner->id, 'name' => 'First', 'slug' => 'first-workspace', 'status' => 'trial']);
        $second = CommercialTenant::query()->create(['owner_id' => $owner->id, 'name' => 'Second', 'slug' => 'second-workspace', 'status' => 'trial']);
        $context = app(TenantContext::class);

        $context->set($first->id);
        Product::query()->create(['name' => 'First tenant product', 'slug' => 'first-tenant-product', 'type' => 'software', 'summary' => 'First', 'price' => 100, 'is_active' => true]);

        $context->set($second->id);
        $this->assertSame(0, Product::query()->count());
        Product::query()->create(['name' => 'Second tenant product', 'slug' => 'second-tenant-product', 'type' => 'software', 'summary' => 'Second', 'price' => 200, 'is_active' => true]);
        $this->assertSame(['second-tenant-product'], Product::query()->pluck('slug')->all());

        $context->set(null);
        $this->assertSame(0, Product::query()->count());
    }

    public function test_verified_saas_customer_can_sign_in_and_sign_out(): void
    {
        config(['commercial.saas.enabled' => true]);

        $user = User::factory()->create();

        $this->post(route('saas.login.store'), [
            'email' => $user->email,
            'password' => 'password',
        ])->assertRedirect(route('saas.workspace.create'));

        $this->assertAuthenticatedAs($user);

        $this->post(route('saas.logout'))
            ->assertRedirect(route('saas.login'));

        $this->assertGuest();
    }

    public function test_saas_members_can_manage_products_only_inside_their_workspace(): void
    {
        config(['commercial.saas.enabled' => true]);

        $user = User::factory()->create();
        $first = CommercialTenant::query()->create(['owner_id' => $user->id, 'name' => 'First', 'slug' => 'first-products', 'status' => 'trial']);
        $second = CommercialTenant::query()->create(['owner_id' => $user->id, 'name' => 'Second', 'slug' => 'second-products', 'status' => 'trial']);
        $first->members()->attach($user->id, ['role' => 'owner']);
        $second->members()->attach($user->id, ['role' => 'owner']);

        $this->actingAs($user)->post(route('saas.workspace.products.store', $first), [
            'name' => 'Tenant A Product',
            'slug' => 'tenant-a-product',
            'type' => 'software',
            'summary' => 'Private tenant A catalog item',
            'price' => 500,
            'is_active' => 1,
        ])->assertRedirect(route('saas.workspace.products.index', $first));

        $this->get(route('saas.workspace.products.index', $first))->assertOk()->assertSee('Tenant A Product');
        $this->get(route('saas.workspace.products.index', $second))->assertOk()->assertDontSee('Tenant A Product');

        $this->put(route('saas.workspace.products.update', [$second, 'tenant-a-product']), [
            'name' => 'Stolen Product',
            'slug' => 'stolen-product',
            'type' => 'software',
            'summary' => 'Cross-tenant attempt',
            'price' => 1,
            'is_active' => 1,
        ])->assertNotFound();
    }

    public function test_read_only_workspace_member_cannot_change_products(): void
    {
        config(['commercial.saas.enabled' => true]);

        $user = User::factory()->create();
        $tenant = CommercialTenant::query()->create(['owner_id' => $user->id, 'name' => 'Read Only', 'slug' => 'read-only-workspace', 'status' => 'trial']);
        $tenant->members()->attach($user->id, ['role' => 'member']);

        $this->actingAs($user)->post(route('saas.workspace.products.store', $tenant), [
            'name' => 'Blocked Product',
            'slug' => 'blocked-product',
            'type' => 'software',
            'summary' => 'Should not be created',
            'price' => 100,
            'is_active' => 1,
        ])->assertForbidden();

        $this->assertDatabaseMissing('cms_addon_products', ['slug' => 'blocked-product', 'tenant_id' => $tenant->id]);
    }

    public function test_authenticated_customer_can_create_a_trial_saas_workspace(): void
    {
        config(['commercial.saas.enabled' => true]);

        $user = User::factory()->create();
        $this->actingAs($user)->post(route('saas.workspace.store'), [
            'name' => 'Acme Workspace',
            'slug' => 'acme-workspace',
        ])->assertRedirect();

        $tenant = CommercialTenant::query()->where('slug', 'acme-workspace')->firstOrFail();
        $this->assertSame($user->id, $tenant->owner_id);
        $this->assertDatabaseHas('commercial_tenant_user', ['tenant_id' => $tenant->id, 'user_id' => $user->id, 'role' => 'owner']);
        $this->assertDatabaseHas('commercial_subscriptions', ['tenant_id' => $tenant->id, 'status' => 'trialing']);

        $this->post(route('saas.workspace.store'), ['name' => 'Second Workspace', 'slug' => 'second-workspace'])
            ->assertSessionHasErrors('name');
        $this->assertDatabaseMissing('commercial_tenants', ['slug' => 'second-workspace']);
    }

    public function test_workspace_owner_can_view_only_invoices_belonging_to_their_workspace(): void
    {
        config(['commercial.saas.enabled' => true]);

        $owner = User::factory()->create();
        $tenant = CommercialTenant::query()->create(['owner_id' => $owner->id, 'name' => 'Invoice Workspace', 'slug' => 'invoice-workspace', 'status' => 'trial']);
        $tenant->members()->attach($owner->id, ['role' => 'owner']);
        $customer = CommercialCustomer::query()->create(['user_id' => $owner->id, 'name' => $owner->name, 'email' => $owner->email]);
        $plan = CommercialPlan::query()->where('slug', 'saas-starter')->firstOrFail();
        $subscription = CommercialSubscription::query()->create(['customer_id' => $customer->id, 'plan_id' => $plan->id, 'tenant_id' => $tenant->id, 'status' => 'active']);
        $invoice = CommercialInvoice::query()->create(['customer_id' => $customer->id, 'subscription_id' => $subscription->id, 'invoice_number' => 'SIT-INV-PRINT-0001', 'amount' => 500, 'currency' => 'BDT', 'status' => 'paid', 'line_items' => [['description' => 'Starter monthly', 'quantity' => 1, 'amount' => '500.00']]]);

        $this->actingAs($owner)
            ->get(route('saas.workspace.billing.invoices.show', [$tenant, $invoice]))
            ->assertOk()
            ->assertSee('SIT-INV-PRINT-0001')
            ->assertSee('Starter monthly')
            ->assertSee('Print / Save as PDF');

        $otherTenant = CommercialTenant::query()->create(['owner_id' => $owner->id, 'name' => 'Other Workspace', 'slug' => 'other-invoice-workspace', 'status' => 'trial']);
        $otherTenant->members()->attach($owner->id, ['role' => 'owner']);

        $this->get(route('saas.workspace.billing.invoices.show', [$otherTenant, $invoice]))->assertNotFound();
    }

}
