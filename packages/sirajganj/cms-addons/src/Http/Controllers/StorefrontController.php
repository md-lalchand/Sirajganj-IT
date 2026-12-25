<?php

namespace Sirajganj\CmsAddons\Http\Controllers;

use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Routing\Controller;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Str;
use Illuminate\Validation\Rule;
use Illuminate\View\View;
use Sirajganj\CmsAddons\Exceptions\PaymentVerificationException;
use Sirajganj\CmsAddons\Models\Order;
use Sirajganj\CmsAddons\Models\Product;
use Sirajganj\CmsAddons\Models\ServiceInquiry;
use Sirajganj\CmsAddons\Services\CmsAddonSettings;
use Sirajganj\CmsAddons\Services\SslCommerzGateway;

class StorefrontController extends Controller
{
    public function index(CmsAddonSettings $settings): View
    {
        $servicesEnabled = $settings->enabled('website_services');
        $storeEnabled = $settings->enabled('software_store');

        return view('cms-addons::home', [
            'services' => $servicesEnabled
                ? Product::query()->where('type', 'service')->where('is_active', true)->latest()->get()
                : collect(),
            'software' => $storeEnabled
                ? Product::query()->where('type', 'software')->where('is_active', true)->whereNotNull('download_path')->latest()->get()
                : collect(),
            'servicesEnabled' => $servicesEnabled,
            'storeEnabled' => $storeEnabled,
            'paymentInstructions' => $this->paymentInstructions($settings),
        ]);
    }

    public function inquire(Request $request, CmsAddonSettings $settings): RedirectResponse
    {
        abort_unless($settings->enabled('website_services'), 404);

        $data = $request->validate([
            'product_id' => ['nullable', 'integer', 'exists:cms_addon_products,id'],
            'name' => ['required', 'string', 'max:120'],
            'email' => ['required', 'email', 'max:255'],
            'phone' => ['required', 'string', 'max:40'],
            'message' => ['required', 'string', 'max:5000'],
        ]);

        if (! empty($data['product_id'])) {
            $isService = Product::query()
                ->whereKey($data['product_id'])
                ->where('type', 'service')
                ->where('is_active', true)
                ->exists();
            abort_unless($isService, 404);
        }

        ServiceInquiry::create($data);

        return back()->with('success', 'আপনার service request জমা হয়েছে। আমরা যোগাযোগ করব।');
    }

    public function orderForm(Product $product, SslCommerzGateway $gateway, CmsAddonSettings $settings): View
    {
        abort_unless($settings->enabled('software_store'), 404);
        abort_unless(
            $product->type === 'software'
                && $product->is_active
                && $product->download_path
                && Storage::disk('local')->exists($product->download_path),
            404,
        );

        return view('cms-addons::orders.create', [
            'product' => $product,
            'sslCommerzReady' => $gateway->configured(),
            'sslCommerzMode' => config('cms-addons.sslcommerz.mode'),
            'paymentInstructions' => $this->paymentInstructions($settings),
        ]);
    }

    public function placeOrder(
        Request $request,
        Product $product,
        SslCommerzGateway $gateway,
        CmsAddonSettings $settings,
    ): RedirectResponse {
        abort_unless($settings->enabled('software_store'), 404);
        abort_unless(
            $product->type === 'software'
                && $product->is_active
                && $product->download_path
                && Storage::disk('local')->exists($product->download_path),
            404,
        );

        $data = $request->validate([
            'customer_name' => ['required', 'string', 'max:120'],
            'customer_email' => ['required', 'email', 'max:255'],
            'customer_phone' => ['required', 'string', 'max:40'],
            'payment_method' => ['required', 'in:sslcommerz,bkash,nagad,rocket,bank'],
            'payment_mode' => ['required', 'in:online,offline'],
            'transaction_reference' => [
                'nullable',
                Rule::requiredIf(fn () => $request->input('payment_mode') === 'online'
                    && $request->input('payment_method') !== 'sslcommerz'),
                'string',
                'max:120',
            ],
        ]);

        if ($data['payment_method'] === 'sslcommerz') {
            if ($data['payment_mode'] !== 'online') {
                return back()->withErrors(['payment_mode' => 'SSLCommerz শুধু online payment-এর জন্য।'])->withInput();
            }

            if (! $gateway->configured()) {
                return back()->withErrors(['payment_method' => 'SSLCommerz merchant credentials configure করা হয়নি।'])->withInput();
            }

            if ((float) $product->price <= 0) {
                return back()->withErrors(['payment_method' => 'SSLCommerz order-এর মূল্য শূন্যের বেশি হতে হবে।'])->withInput();
            }
        }

        $order = Order::create([
            ...$data,
            'order_number' => 'SIT-'.Str::upper(Str::random(10)),
            'product_id' => $product->id,
            'amount' => $product->price,
            'download_path' => $product->download_path,
            'download_filename' => $product->download_filename,
        ]);

        if ($data['payment_method'] === 'sslcommerz') {
            try {
                return redirect()->away($gateway->start($order));
            } catch (PaymentVerificationException $exception) {
                $order->update(['status' => 'rejected']);

                return redirect()
                    ->route('cms-addons.orders.confirmation', $order)
                    ->with('payment_error', $exception->getMessage());
            }
        }

        return redirect()->route('cms-addons.orders.confirmation', $order);
    }

    public function confirmation(Order $order): View
    {
        abort_unless(app(CmsAddonSettings::class)->enabled('software_store'), 404);

        return view('cms-addons::orders.confirmation', compact('order'));
    }

    private function paymentInstructions(CmsAddonSettings $settings): array
    {
        return [
            'bkash' => $settings->get('payment_bkash', config('cms-addons.payments.bkash')),
            'nagad' => $settings->get('payment_nagad', config('cms-addons.payments.nagad')),
            'rocket' => $settings->get('payment_rocket', config('cms-addons.payments.rocket')),
            'bank' => $settings->get('payment_bank', config('cms-addons.payments.bank')),
        ];
    }
}
