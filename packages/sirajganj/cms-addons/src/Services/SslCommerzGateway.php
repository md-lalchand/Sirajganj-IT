<?php

namespace Sirajganj\CmsAddons\Services;

use Illuminate\Http\Client\ConnectionException;
use Illuminate\Http\Client\RequestException;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Str;
use Sirajganj\CmsAddons\Exceptions\PaymentGatewayUnavailableException;
use Sirajganj\CmsAddons\Exceptions\PaymentVerificationException;
use Sirajganj\CmsAddons\Models\Order;

class SslCommerzGateway
{
    public function configured(): bool
    {
        return app(CmsAddonSettings::class)->enabled('sslcommerz')
            && in_array(config('cms-addons.sslcommerz.mode'), ['sandbox', 'live'], true)
            && filled(config('cms-addons.sslcommerz.store_id'))
            && filled(config('cms-addons.sslcommerz.store_password'));
    }

    public function start(Order $order): string
    {
        $this->ensureConfigured();

        $mode = $this->mode();
        $transactionId = 'SIT-'.Str::upper(Str::random(24));
        $order->update(['gateway_transaction_id' => $transactionId]);

        try {
            $response = Http::asForm()->timeout(20)->post($this->sessionEndpoint($mode), [
                'store_id' => config('cms-addons.sslcommerz.store_id'),
                'store_passwd' => config('cms-addons.sslcommerz.store_password'),
                'total_amount' => $order->amount,
                'currency' => 'BDT',
                'tran_id' => $transactionId,
                'success_url' => route('cms-addons.sslcommerz.success'),
                'fail_url' => route('cms-addons.sslcommerz.fail'),
                'cancel_url' => route('cms-addons.sslcommerz.cancel'),
                'ipn_url' => route('cms-addons.sslcommerz.ipn'),
                'cus_name' => $order->customer_name,
                'cus_email' => $order->customer_email,
                'cus_phone' => $order->customer_phone,
                'product_name' => $order->product->name,
                'product_category' => 'Software',
                'product_profile' => 'non-physical-goods',
                'shipping_method' => 'NO',
                'num_of_item' => 1,
                'value_a' => $order->order_number,
            ])->throw()->json();
        } catch (ConnectionException|RequestException $exception) {
            throw new PaymentVerificationException('SSLCommerz checkout session শুরু করা যায়নি।', previous: $exception);
        }

        $gatewayUrl = is_array($response) ? ($response['GatewayPageURL'] ?? null) : null;
        $gatewayHost = is_string($gatewayUrl) ? parse_url($gatewayUrl, PHP_URL_HOST) : null;
        $expectedHost = $mode === 'sandbox' ? 'sandbox.sslcommerz.com' : 'securepay.sslcommerz.com';

        if (
            ! is_string($gatewayUrl)
            || parse_url($gatewayUrl, PHP_URL_SCHEME) !== 'https'
            || $gatewayHost !== $expectedHost
            || ($response['status'] ?? null) !== 'SUCCESS'
        ) {
            throw new PaymentVerificationException('SSLCommerz checkout session তৈরি করা যায়নি।');
        }

        return $gatewayUrl;
    }

    public function confirm(string $validationId): Order
    {
        $this->ensureConfigured();

        if ($validationId === '' || strlen($validationId) > 120) {
            throw new PaymentVerificationException('SSLCommerz validation reference সঠিক নয়।');
        }

        $mode = $this->mode();
        $response = Http::timeout(15)->get($this->validationEndpoint($mode), [
            'val_id' => $validationId,
            'store_id' => config('cms-addons.sslcommerz.store_id'),
            'store_passwd' => config('cms-addons.sslcommerz.store_password'),
            'format' => 'json',
        ]);

        if ($response->serverError() || $response->status() === 429) {
            throw new PaymentGatewayUnavailableException('SSLCommerz validation service সাময়িকভাবে unavailable।');
        }

        if (! $response->successful()) {
            throw new PaymentVerificationException('SSLCommerz payment যাচাই করা যায়নি।');
        }

        $payment = $response->json();

        if (
            ! is_array($payment)
            || ! in_array(strtoupper((string) ($payment['status'] ?? '')), ['VALID', 'VALIDATED'], true)
            || ! is_string($payment['tran_id'] ?? null)
            || ! is_string($payment['val_id'] ?? null)
            || ! hash_equals($validationId, $payment['val_id'])
            || strtoupper((string) ($payment['currency'] ?? '')) !== 'BDT'
            || ! is_numeric($payment['amount'] ?? null)
            || (float) $payment['amount'] <= 0
            || (string) ($payment['store_id'] ?? '') !== (string) config('cms-addons.sslcommerz.store_id')
            || (isset($payment['risk_level']) && (string) $payment['risk_level'] !== '0')
        ) {
            throw new PaymentVerificationException('SSLCommerz payment validation response গ্রহণযোগ্য নয়।');
        }

        $order = Order::query()
            ->where('gateway_transaction_id', $payment['tran_id'])
            ->first();

        if (! $order || number_format((float) $payment['amount'], 2, '.', '') !== number_format((float) $order->amount, 2, '.', '')) {
            throw new PaymentVerificationException('SSLCommerz transaction-এর order অথবা amount মেলেনি।');
        }

        return DB::transaction(function () use ($order, $validationId): Order {
            $lockedOrder = Order::query()->whereKey($order->getKey())->lockForUpdate()->firstOrFail();

            if ($lockedOrder->status === 'confirmed') {
                if ($lockedOrder->gateway_validation_id === $validationId) {
                    return $lockedOrder;
                }

                throw new PaymentVerificationException('এই order ইতিমধ্যে অন্য validation reference দিয়ে confirm হয়েছে।');
            }

            if (
                $lockedOrder->payment_method !== 'sslcommerz'
                || $lockedOrder->payment_mode !== 'online'
                || $lockedOrder->status !== 'pending'
            ) {
                throw new PaymentVerificationException('এই order SSLCommerz payment-এর জন্য অপেক্ষা করছে না।');
            }

            if (
                Order::query()
                    ->where('gateway_validation_id', $validationId)
                    ->where('id', '<>', $lockedOrder->getKey())
                    ->exists()
            ) {
                throw new PaymentVerificationException('এই validation reference অন্য order-এ ব্যবহার হয়েছে।');
            }

            $lockedOrder->update([
                'gateway_validation_id' => $validationId,
                'paid_at' => now(),
                'status' => 'confirmed',
            ]);

            return $lockedOrder->refresh();
        });
    }

    private function ensureConfigured(): void
    {
        if (! $this->configured()) {
            throw new PaymentVerificationException('SSLCommerz merchant credentials configure করা হয়নি।');
        }
    }

    private function mode(): string
    {
        $mode = config('cms-addons.sslcommerz.mode');

        if (! in_array($mode, ['sandbox', 'live'], true)) {
            throw new PaymentVerificationException('SSLCOMMERZ_MODE অবশ্যই sandbox অথবা live হতে হবে।');
        }

        return $mode;
    }

    private function sessionEndpoint(string $mode): string
    {
        return $mode === 'sandbox'
            ? 'https://sandbox.sslcommerz.com/gwprocess/v4/api.php'
            : 'https://securepay.sslcommerz.com/gwprocess/v4/api.php';
    }

    private function validationEndpoint(string $mode): string
    {
        return $mode === 'sandbox'
            ? 'https://sandbox.sslcommerz.com/validator/api/validationserverAPI.php'
            : 'https://securepay.sslcommerz.com/validator/api/validationserverAPI.php';
    }
}
