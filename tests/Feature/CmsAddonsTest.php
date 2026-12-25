<?php

namespace Tests\Feature;

use App\Models\User;
use App\Support\Addons\InstalledAddonRegistry;
use Illuminate\Filesystem\Filesystem;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\Client\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Mail;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Facades\URL;
use Sirajganj\CmsAddons\Mail\SoftwareOrderFulfilled;
use Sirajganj\CmsAddons\Models\Order;
use Sirajganj\CmsAddons\Models\Product;
use Sirajganj\CmsAddons\Models\ServiceInquiry;
use Sirajganj\CmsAddons\Services\SoftwareOrderFulfillment;
use Tests\TestCase;

class CmsAddonsTest extends TestCase
{
    use RefreshDatabase;

    public function test_storefront_lists_enabled_addons(): void
    {
        Storage::fake('local');
        Product::create([
            'name' => 'Business website',
            'slug' => 'business-website',
            'type' => 'service',
            'summary' => 'Responsive website development',
            'price' => 1000,
            'is_active' => true,
        ]);
        Product::create([
            'name' => 'Inventory app',
            'slug' => 'inventory-app',
            'type' => 'software',
            'summary' => 'Manage stock simply',
            'price' => 2500,
            'is_active' => true,
            'download_path' => 'software/inventory.zip',
            'download_filename' => 'inventory.zip',
        ]);

        $this->get('/')
            ->assertOk()
            ->assertSee('Business website')
            ->assertSee('Inventory app');
    }

    public function test_service_inquiry_is_saved_and_rejects_non_service_product(): void
    {
        $service = Product::create([
            'name' => 'Web development',
            'slug' => 'web-development',
            'type' => 'service',
            'summary' => 'Custom sites',
            'price' => 0,
            'is_active' => true,
        ]);
        $software = Product::create([
            'name' => 'Inventory app',
            'slug' => 'inventory-app',
            'type' => 'software',
            'summary' => 'Stock tools',
            'price' => 10,
            'is_active' => true,
        ]);
        $payload = [
            'product_id' => $service->id,
            'name' => 'A Customer',
            'email' => 'customer@example.com',
            'phone' => '01700000000',
            'message' => 'Need a small business website.',
        ];

        $this->post(route('cms-addons.services.inquire'), $payload)
            ->assertRedirect();
        $this->assertDatabaseHas('cms_addon_service_inquiries', [
            'product_id' => $service->id,
            'email' => 'customer@example.com',
            'status' => 'new',
        ]);

        $this->post(route('cms-addons.services.inquire'), [...$payload, 'product_id' => $software->id])
            ->assertNotFound();
        $this->assertSame(1, ServiceInquiry::count());
    }

    public function test_order_uses_catalog_price_and_requires_online_transaction_reference(): void
    {
        Storage::fake('local');
        Storage::disk('local')->put('software/inventory.zip', 'private software archive');
        $software = Product::create([
            'name' => 'Inventory app',
            'slug' => 'inventory-app',
            'type' => 'software',
            'summary' => 'Stock tools',
            'price' => 2500,
            'is_active' => true,
            'download_path' => 'software/inventory.zip',
            'download_filename' => 'inventory.zip',
        ]);
        $payload = [
            'customer_name' => 'A Customer',
            'customer_email' => 'customer@example.com',
            'customer_phone' => '01700000000',
            'payment_method' => 'bkash',
            'payment_mode' => 'online',
            'transaction_reference' => 'TXN-123456',
            'amount' => 1,
        ];

        $this->post(route('cms-addons.orders.store', $software), $payload)
            ->assertSessionHasNoErrors()
            ->assertRedirect();

        $order = Order::firstOrFail();
        $this->assertSame('2500.00', $order->amount);
        $this->assertSame('TXN-123456', $order->transaction_reference);
        $this->assertSame('pending', $order->status);

        $this->post(route('cms-addons.orders.store', $software), [
            ...$payload,
            'transaction_reference' => '',
        ])->assertSessionHasErrors('transaction_reference');
    }

    public function test_sslcommerz_starts_a_gateway_session_with_the_catalog_price(): void
    {
        Storage::fake('local');
        Storage::disk('local')->put('software/inventory.zip', 'private software archive');
        config([
            'cms-addons.sslcommerz.mode' => 'sandbox',
            'cms-addons.sslcommerz.store_id' => 'test-store',
            'cms-addons.sslcommerz.store_password' => 'test-secret',
        ]);
        Http::fake([
            'https://sandbox.sslcommerz.com/gwprocess/v4/api.php' => Http::response([
                'status' => 'SUCCESS',
                'GatewayPageURL' => 'https://sandbox.sslcommerz.com/gwprocess/v4/gw.php?sessionkey=test',
            ]),
        ]);
        $software = Product::create([
            'name' => 'Inventory app',
            'slug' => 'inventory-app',
            'type' => 'software',
            'summary' => 'Stock tools',
            'price' => 2500,
            'is_active' => true,
            'download_path' => 'software/inventory.zip',
            'download_filename' => 'inventory.zip',
        ]);

        $this->post(route('cms-addons.orders.store', $software), [
            'customer_name' => 'A Customer',
            'customer_email' => 'customer@example.com',
            'customer_phone' => '01700000000',
            'payment_method' => 'sslcommerz',
            'payment_mode' => 'online',
        ])->assertRedirect('https://sandbox.sslcommerz.com/gwprocess/v4/gw.php?sessionkey=test');

        $order = Order::firstOrFail();
        $this->assertSame('2500.00', $order->amount);
        $this->assertSame('sslcommerz', $order->payment_method);
        $this->assertNotEmpty($order->gateway_transaction_id);
        $this->assertSame('pending', $order->status);

        Http::assertSent(fn (Request $request) => $request->url() === 'https://sandbox.sslcommerz.com/gwprocess/v4/api.php'
            && $request['total_amount'] === '2500.00'
            && $request['currency'] === 'BDT');
    }

    public function test_sslcommerz_callback_confirms_only_a_validated_matching_amount(): void
    {
        config([
            'cms-addons.sslcommerz.mode' => 'sandbox',
            'cms-addons.sslcommerz.store_id' => 'test-store',
            'cms-addons.sslcommerz.store_password' => 'test-secret',
        ]);
        Http::fake([
            'https://sandbox.sslcommerz.com/validator/api/validationserverAPI.php*' => Http::response([
                'status' => 'VALID',
                'tran_id' => 'SIT-TEST-ORDER',
                'val_id' => 'VALIDATION-ONE',
                'amount' => '2500.00',
                'currency' => 'BDT',
                'store_id' => 'test-store',
                'risk_level' => '0',
            ]),
        ]);
        $product = Product::create([
            'name' => 'Inventory app',
            'slug' => 'inventory-app',
            'type' => 'software',
            'summary' => 'Stock tools',
            'price' => 2500,
            'is_active' => true,
        ]);
        $order = Order::create([
            'order_number' => 'SIT-ORDER-ONE',
            'product_id' => $product->id,
            'customer_name' => 'A Customer',
            'customer_email' => 'customer@example.com',
            'customer_phone' => '01700000000',
            'amount' => 2500,
            'payment_method' => 'sslcommerz',
            'payment_mode' => 'online',
            'gateway_transaction_id' => 'SIT-TEST-ORDER',
        ]);

        $this->get(route('cms-addons.sslcommerz.success', ['val_id' => 'VALIDATION-ONE']))
            ->assertRedirect(route('cms-addons.orders.confirmation', $order));
        $this->postJson(route('cms-addons.sslcommerz.ipn'), ['val_id' => 'VALIDATION-ONE'])
            ->assertOk()
            ->assertJson(['status' => 'verified']);

        $order->refresh();
        $this->assertSame('confirmed', $order->status);
        $this->assertSame('VALIDATION-ONE', $order->gateway_validation_id);
        $this->assertNotNull($order->paid_at);

        $this->get(route('cms-addons.sslcommerz.success', ['val_id' => 'VALIDATION-ONE']))
            ->assertRedirect(route('cms-addons.orders.confirmation', $order));
        $this->assertSame('confirmed', $order->fresh()->status);
    }

    public function test_sslcommerz_amount_mismatch_does_not_confirm_order(): void
    {
        config([
            'cms-addons.sslcommerz.mode' => 'sandbox',
            'cms-addons.sslcommerz.store_id' => 'test-store',
            'cms-addons.sslcommerz.store_password' => 'test-secret',
        ]);
        Http::fake([
            'https://sandbox.sslcommerz.com/validator/api/validationserverAPI.php*' => Http::response([
                'status' => 'VALID',
                'tran_id' => 'SIT-TEST-ORDER',
                'val_id' => 'VALIDATION-TWO',
                'amount' => '1.00',
                'currency' => 'BDT',
                'risk_level' => '0',
            ]),
        ]);
        $product = Product::create([
            'name' => 'Inventory app',
            'slug' => 'inventory-app',
            'type' => 'software',
            'summary' => 'Stock tools',
            'price' => 2500,
            'is_active' => true,
        ]);
        $order = Order::create([
            'order_number' => 'SIT-ORDER-TWO',
            'product_id' => $product->id,
            'customer_name' => 'A Customer',
            'customer_email' => 'customer@example.com',
            'customer_phone' => '01700000000',
            'amount' => 2500,
            'payment_method' => 'sslcommerz',
            'payment_mode' => 'online',
            'gateway_transaction_id' => 'SIT-TEST-ORDER',
        ]);

        $this->get(route('cms-addons.sslcommerz.success', ['val_id' => 'VALIDATION-TWO']))
            ->assertRedirect(route('cms-addons.home'))
            ->assertSessionHas('payment_error');
        $this->assertSame('pending', $order->fresh()->status);
    }

    public function test_admin_cannot_manually_confirm_sslcommerz_orders(): void
    {
        $product = Product::create([
            'name' => 'Protected software',
            'slug' => 'protected-software',
            'type' => 'software',
            'summary' => 'Protected download',
            'price' => 1200,
            'is_active' => true,
        ]);
        $order = Order::create([
            'order_number' => 'SIT-ADMIN-SSL-001',
            'product_id' => $product->id,
            'customer_name' => 'A Customer',
            'customer_email' => 'customer@example.com',
            'customer_phone' => '01700000000',
            'amount' => 1200,
            'payment_method' => 'sslcommerz',
            'payment_mode' => 'online',
            'gateway_transaction_id' => 'SIT-GATEWAY-001',
        ]);
        $admin = User::factory()->create(['is_admin' => true]);

        $this->actingAs($admin)
            ->patch(route('admin.orders.update', $order), [
                'status' => 'confirmed',
                'confirmation_reason' => 'Customer supplied a payment screenshot.',
            ])
            ->assertSessionHasErrors('status');

        $this->assertSame('pending', $order->fresh()->status);
        $this->assertNull($order->fresh()->paid_at);
    }

    public function test_manual_payment_confirmation_requires_a_reason_and_sets_paid_at(): void
    {
        $product = Product::create([
            'name' => 'Manual payment software',
            'slug' => 'manual-payment-software',
            'type' => 'software',
            'summary' => 'Manual payment test',
            'price' => 900,
            'is_active' => true,
        ]);
        $order = Order::create([
            'order_number' => 'SIT-ADMIN-MANUAL-001',
            'product_id' => $product->id,
            'customer_name' => 'A Customer',
            'customer_email' => 'customer@example.com',
            'customer_phone' => '01700000000',
            'amount' => 900,
            'payment_method' => 'bkash',
            'payment_mode' => 'online',
            'transaction_reference' => 'BKASH-REFERENCE-001',
        ]);
        $admin = User::factory()->create(['is_admin' => true]);

        $this->actingAs($admin)
            ->patch(route('admin.orders.update', $order), ['status' => 'confirmed'])
            ->assertSessionHasErrors('confirmation_reason');

        $this->assertSame('pending', $order->fresh()->status);

        $this->patch(route('admin.orders.update', $order), [
            'status' => 'confirmed',
            'confirmation_reason' => 'Verified against the merchant transaction history.',
        ])->assertSessionHasNoErrors();

        $this->assertSame('confirmed', $order->fresh()->status);
        $this->assertNotNull($order->fresh()->paid_at);
    }

    public function test_confirmed_order_emails_license_and_a_temporary_private_download(): void
    {
        Storage::fake('local');
        Storage::disk('local')->put('software/inventory.zip', 'private software archive');
        Mail::fake();
        $product = Product::create([
            'name' => 'Inventory app',
            'slug' => 'inventory-app',
            'type' => 'software',
            'summary' => 'Stock tools',
            'price' => 2500,
            'is_active' => true,
            'download_path' => 'software/inventory.zip',
            'download_filename' => 'Inventory-App.zip',
        ]);
        $order = Order::create([
            'order_number' => 'SIT-ORDER-DELIVERY',
            'product_id' => $product->id,
            'customer_name' => 'A Customer',
            'customer_email' => 'customer@example.com',
            'customer_phone' => '01700000000',
            'amount' => 2500,
            'payment_method' => 'sslcommerz',
            'payment_mode' => 'online',
            'status' => 'confirmed',
            'download_path' => 'software/inventory.zip',
            'download_filename' => 'Inventory-App.zip',
        ]);

        app(SoftwareOrderFulfillment::class)->deliver($order, 'LICENSE-123');

        $order->refresh();
        $this->assertSame('LICENSE-123', $order->license_key);
        $this->assertNotNull($order->delivery_email_sent_at);
        $this->assertStringNotContainsString('LICENSE-123', DB::table('cms_addon_orders')->where('id', $order->id)->value('license_key'));
        Mail::assertSent(SoftwareOrderFulfilled::class, function (SoftwareOrderFulfilled $mail): bool {
            $this->assertSame('LICENSE-123', $mail->order->license_key);
            $this->get($mail->downloadUrl)->assertOk()->assertDownload('Inventory-App.zip');

            return true;
        });

        $invalidUrl = URL::temporarySignedRoute(
            'cms-addons.orders.download',
            now()->addMinutes(10),
            ['order' => $order, 'token' => 'invalid-token'],
        );
        $this->get($invalidUrl)->assertForbidden();
    }

    public function test_admin_routes_require_an_admin_account(): void
    {
        $user = User::factory()->create();

        $this->actingAs($user)->get(route('admin.dashboard'))->assertForbidden();

        $user->forceFill(['is_admin' => true])->save();
        $this->actingAs($user)->get(route('admin.dashboard'))->assertOk();
        $this->get(route('admin.addons.index'))->assertOk();
        $this->get(route('admin.settings.edit'))->assertOk();
        $this->get(route('admin.system-check'))->assertOk();
    }

    public function test_admin_readiness_screen_does_not_expose_payment_secrets(): void
    {
        config([
            'cms-addons.sslcommerz.store_id' => 'private-test-merchant',
            'cms-addons.sslcommerz.store_password' => 'private-test-password',
        ]);
        $user = User::factory()->create(['is_admin' => true]);

        $this->actingAs($user)
            ->get(route('admin.system-check'))
            ->assertOk()
            ->assertSee('Offsite backup storage')
            ->assertDontSee('private-test-merchant')
            ->assertDontSee('private-test-password');
    }

    public function test_admin_can_update_site_payment_and_module_settings(): void
    {
        $user = User::factory()->create(['is_admin' => true]);
        $this->actingAs($user)
            ->put(route('admin.settings.update'), [
                'site_name' => 'Sirajganj Digital',
                'site_tagline' => 'Web and software solutions',
                'contact_email' => 'hello@example.com',
                'contact_phone' => '01700000000',
                'whatsapp' => '01700000001',
                'payment_bkash' => '01711111111',
                'payment_nagad' => '01722222222',
                'payment_rocket' => '01733333333',
                'payment_bank' => 'Example Bank, Account 123456',
                'website_services' => '1',
                'software_store' => '1',
                'sslcommerz' => '0',
            ])
            ->assertRedirect();

        $this->assertDatabaseHas('cms_addon_settings', [
            'key' => 'site_name',
            'value' => 'Sirajganj Digital',
        ]);
        $this->assertDatabaseHas('cms_addon_settings', [
            'key' => 'payment_bank',
            'value' => 'Example Bank, Account 123456',
        ]);
        $this->assertDatabaseHas('cms_addon_settings', [
            'key' => 'module_sslcommerz',
            'value' => '0',
        ]);
        $this->get('/')
            ->assertOk()
            ->assertSee('Sirajganj Digital')
            ->assertSee('Web and software solutions');
    }

    public function test_disabled_modules_hide_storefront_features_and_block_actions(): void
    {
        DB::table('cms_addon_settings')->insert([
            ['key' => 'module_website_services', 'value' => '0', 'created_at' => now(), 'updated_at' => now()],
            ['key' => 'module_software_store', 'value' => '0', 'created_at' => now(), 'updated_at' => now()],
        ]);
        Storage::fake('local');
        Storage::disk('local')->put('software/private.zip', 'private software archive');
        $product = Product::create([
            'name' => 'Hidden software',
            'slug' => 'hidden-software',
            'type' => 'software',
            'summary' => 'Hidden while the store is off',
            'price' => 100,
            'is_active' => true,
            'download_path' => 'software/private.zip',
            'download_filename' => 'private.zip',
        ]);

        $this->get('/')
            ->assertOk()
            ->assertDontSee('Hidden software');
        $this->post(route('cms-addons.services.inquire'), [
            'name' => 'A Customer',
            'email' => 'customer@example.com',
            'phone' => '01700000000',
            'message' => 'Need a website.',
        ])->assertNotFound();
        $this->get(route('cms-addons.orders.create', $product))->assertNotFound();
    }

    public function test_admin_uninstall_deactivates_addon_without_deleting_database_data(): void
    {
        $slug = 'uninstall-smoke-addon';
        $addonPath = storage_path("app/private/cms-addons/{$slug}/1.0.0");
        $registryPath = storage_path('app/private/cms-addons/installed.json');
        $originalRegistry = is_file($registryPath) ? file_get_contents($registryPath) : null;
        $addonArchivePaths = [];

        mkdir($addonPath, 0750, true);
        file_put_contents($addonPath.'/marker.txt', 'private addon file');

        try {
            app(InstalledAddonRegistry::class)->register([
                'slug' => $slug,
                'name' => 'Uninstall Smoke Add-on',
                'version' => '1.0.0',
                'provider' => 'UninstallSmoke\\Example\\SmokeAddonServiceProvider',
                'autoload' => ['UninstallSmoke\\Example\\' => 'src/'],
            ]);
            DB::table('cms_addon_settings')->insert([
                'key' => 'uninstall-data-check',
                'value' => 'preserved',
                'created_at' => now(),
                'updated_at' => now(),
            ]);

            $user = User::factory()->create(['is_admin' => true]);
            $this->actingAs($user)
                ->delete(route('admin.addons.destroy', $slug), ['confirm_slug' => $slug])
                ->assertRedirect();

            $this->assertNull(app(InstalledAddonRegistry::class)->find($slug));
            $this->assertDatabaseHas('cms_addon_settings', [
                'key' => 'uninstall-data-check',
                'value' => 'preserved',
            ]);
            $addonArchivePaths = glob(storage_path("app/private/cms-addons/.uninstalled-{$slug}-*")) ?: [];
            $this->assertCount(1, $addonArchivePaths);
            $this->assertFileExists($addonArchivePaths[0].'/1.0.0/marker.txt');
        } finally {
            (new Filesystem)->deleteDirectory(dirname($addonPath));

            foreach ($addonArchivePaths as $archivePath) {
                (new Filesystem)->deleteDirectory($archivePath);
            }

            if ($originalRegistry === null) {
                @unlink($registryPath);
            } else {
                file_put_contents($registryPath, $originalRegistry, LOCK_EX);
            }
        }
    }
}
