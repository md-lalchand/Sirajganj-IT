<?php

namespace App\Support\Commercial;

use App\Models\CommercialInvoice;
use App\Models\CommercialLicense;
use App\Models\CommercialPayment;
use App\Models\CommercialPlan;
use App\Models\CommercialSubscription;
use Illuminate\Http\Client\ConnectionException;
use Illuminate\Http\Client\RequestException;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Http;
use RuntimeException;
use Sirajganj\CmsAddons\Services\CmsAddonSettings;

class CommercialBillingService
{
    public function configured(): bool
    {
        return app(CmsAddonSettings::class)->enabled('sslcommerz')
            && in_array(config('cms-addons.sslcommerz.mode'), ['sandbox', 'live'], true)
            && filled(config('cms-addons.sslcommerz.store_id'))
            && filled(config('cms-addons.sslcommerz.store_password'));
    }

    public function startCheckout(CommercialInvoice $invoice, CommercialSubscription|CommercialPlan $subject, CommercialPayment $payment): string
    {
        $this->ensureConfigured();
        if (strtoupper($invoice->currency) !== 'BDT' || (float) $invoice->amount <= 0) {
            throw new RuntimeException('Commercial checkout requires a positive BDT invoice.');
        }

        $mode = (string) config('cms-addons.sslcommerz.mode');
        $customer = $invoice->customer;
        $plan = $subject instanceof CommercialSubscription ? $subject->plan : $subject;
        $phone = $customer->phone;
        if (filled($phone) === false) {
            throw new RuntimeException('Add a valid billing phone number before checkout.');
        }

        try {
            $response = Http::asForm()->timeout(20)->post($this->sessionEndpoint($mode), [
                'store_id' => config('cms-addons.sslcommerz.store_id'),
                'store_passwd' => config('cms-addons.sslcommerz.store_password'),
                'total_amount' => number_format((float) $invoice->amount, 2, '.', ''),
                'currency' => $invoice->currency,
                'tran_id' => $payment->transaction_id,
                'success_url' => route('commercial.billing.success'),
                'fail_url' => route('commercial.billing.fail'),
                'cancel_url' => route('commercial.billing.cancel'),
                'ipn_url' => route('commercial.billing.ipn'),
                'cus_name' => $customer->name,
                'cus_email' => $customer->email,
                'cus_phone' => $phone,
                'product_name' => 'Sirajganj-IT '.$plan->name,
                'product_category' => 'Software Subscription',
                'product_profile' => 'non-physical-goods',
                'shipping_method' => 'NO',
                'num_of_item' => 1,
                'value_a' => $invoice->invoice_number,
                'value_b' => (string) $payment->id,
            ])->throw()->json();
        } catch (ConnectionException|RequestException $exception) {
            throw new RuntimeException('SSLCommerz checkout session could not be started.', previous: $exception);
        }

        $url = is_array($response) ? ($response['GatewayPageURL'] ?? null) : null;
        $host = is_string($url) ? parse_url($url, PHP_URL_HOST) : null;
        $expectedHost = $mode === 'sandbox' ? 'sandbox.sslcommerz.com' : 'securepay.sslcommerz.com';

        if (is_string($url) === false
            || parse_url($url, PHP_URL_SCHEME) !== 'https'
            || $host !== $expectedHost
            || ($response['status'] ?? null) !== 'SUCCESS') {
            throw new RuntimeException('SSLCommerz did not return a trusted checkout URL.');
        }

        return $url;
    }

    public function confirm(string $validationId): CommercialPayment
    {
        $this->ensureConfigured();

        if ($validationId === '' || strlen($validationId) > 120) {
            throw new RuntimeException('The payment validation reference is invalid.');
        }

        $mode = (string) config('cms-addons.sslcommerz.mode');
        try {
            $response = Http::timeout(15)->get($this->validationEndpoint($mode), [
                'val_id' => $validationId,
                'store_id' => config('cms-addons.sslcommerz.store_id'),
                'store_passwd' => config('cms-addons.sslcommerz.store_password'),
                'format' => 'json',
            ]);
        } catch (ConnectionException $exception) {
            throw new RuntimeException('SSLCommerz validation is temporarily unavailable.', previous: $exception);
        }

        if ($response->successful() === false) {
            throw new RuntimeException('SSLCommerz payment validation failed.');
        }

        $gateway = $response->json();
        if (is_array($gateway) === false
            || in_array(strtoupper((string) ($gateway['status'] ?? '')), ['VALID', 'VALIDATED'], true) === false
            || is_string($gateway['tran_id'] ?? null) === false
            || is_string($gateway['val_id'] ?? null) === false
            || hash_equals($validationId, $gateway['val_id']) === false
            || strtoupper((string) ($gateway['currency'] ?? '')) !== 'BDT'
            || is_numeric($gateway['amount'] ?? null) === false
            || (float) $gateway['amount'] <= 0
            || (string) ($gateway['store_id'] ?? '') !== (string) config('cms-addons.sslcommerz.store_id')
            || (isset($gateway['risk_level']) && (string) $gateway['risk_level'] !== '0')) {
            throw new RuntimeException('SSLCommerz returned an invalid payment validation response.');
        }

        $payment = CommercialPayment::query()->where('transaction_id', $gateway['tran_id'])->first();
        if ($payment === null
            || $payment->gateway !== 'sslcommerz'
            || number_format((float) $gateway['amount'], 2, '.', '') !== number_format((float) $payment->amount, 2, '.', '')
            || strtoupper($payment->currency) !== strtoupper((string) $gateway['currency'])
            || number_format((float) $payment->invoice->amount, 2, '.', '') !== number_format((float) $payment->amount, 2, '.', '')
            || strtoupper($payment->invoice->currency) !== strtoupper($payment->currency)) {
            throw new RuntimeException('The payment transaction or amount does not match our invoice.');
        }

        return DB::transaction(function () use ($payment, $validationId, $gateway): CommercialPayment {
            $locked = CommercialPayment::query()->whereKey($payment->id)->lockForUpdate()->firstOrFail();
            $invoice = CommercialInvoice::query()->whereKey($locked->invoice_id)->lockForUpdate()->firstOrFail();
            $subscription = $invoice->subscription_id
                ? CommercialSubscription::query()->whereKey($invoice->subscription_id)->lockForUpdate()->firstOrFail()
                : null;
            $license = $invoice->license_id
                ? CommercialLicense::query()->whereKey($invoice->license_id)->lockForUpdate()->firstOrFail()
                : null;

            if ($locked->status === 'paid') {
                if ($locked->validation_id === $validationId) {
                    return $locked->refresh();
                }

                throw new RuntimeException('This payment was already settled with a different validation reference.');
            }

            $hasRenewalPeriod = $invoice->period_starts_at !== null && $invoice->period_ends_at !== null;
            $isSaasRenewal = $subscription !== null && $hasRenewalPeriod;
            $isLicenseRenewal = $license !== null && $subscription === null && $hasRenewalPeriod;
            $expectedSubscriptionStatus = $isSaasRenewal ? 'active' : 'pending';

            if (
                $locked->status !== 'pending'
                || $invoice->status !== 'open'
                || ($subscription && $subscription->status !== $expectedSubscriptionStatus)
                || (! $subscription && ! $isLicenseRenewal)
            ) {
                throw new RuntimeException('This invoice is not awaiting payment.');
            }

            if (
                $isSaasRenewal
                && (
                    $subscription->cancel_at_period_end
                    || ! $subscription->current_period_ends_at
                    || ! $invoice->period_starts_at->equalTo($subscription->current_period_ends_at)
                    || ! $invoice->period_ends_at->greaterThan($invoice->period_starts_at)
                )
            ) {
                throw new RuntimeException('This renewal invoice is no longer valid for the current subscription period.');
            }

            if (
                $isLicenseRenewal
                && (
                    $license->status !== 'active'
                    || $license->revoked_at !== null
                    || ! $license->expires_at
                    || $license->expires_at->greaterThan($invoice->period_starts_at)
                    || ! $invoice->period_ends_at->greaterThan($invoice->period_starts_at)
                    || ! in_array($license->plan?->billing_cycle, ['monthly', 'yearly'], true)
                )
            ) {
                throw new RuntimeException('This license renewal invoice is no longer valid.');
            }

            if (CommercialPayment::query()->where('validation_id', $validationId)->where('id', '<>', $locked->id)->exists()) {
                throw new RuntimeException('This validation reference has already been used.');
            }

            $paidAt = now();
            $locked->update([
                'status' => 'paid',
                'validation_id' => $validationId,
                'paid_at' => $paidAt,
                'gateway_response' => [
                    'status' => $gateway['status'],
                    'bank_tran_id' => $gateway['bank_tran_id'] ?? null,
                    'card_type' => $gateway['card_type'] ?? null,
                    'validated_on' => $gateway['validated_on'] ?? null,
                ],
            ]);
            $invoice->update(['status' => 'paid', 'paid_at' => $paidAt]);

            if ($isLicenseRenewal) {
                $license->forceFill(['expires_at' => $invoice->period_ends_at, 'status' => 'active'])->save();
                $license->events()->create([
                    'action' => 'renewed',
                    'reason' => 'License renewal invoice settled after verified SSLCommerz validation.',
                    'metadata' => [
                        'invoice_id' => $invoice->id,
                        'period_starts_at' => $invoice->period_starts_at->toIso8601String(),
                        'period_ends_at' => $invoice->period_ends_at->toIso8601String(),
                    ],
                ]);

                return $locked->refresh();
            }

            if ($isSaasRenewal) {
                $subscription->update([
                    'current_period_starts_at' => $invoice->period_starts_at,
                    'current_period_ends_at' => $invoice->period_ends_at,
                    'status' => 'active',
                ]);
                $subscription->tenant?->update([
                    'status' => 'active',
                    'trial_ends_at' => null,
                ]);

                return $locked->refresh();
            }

            $plan = $subscription->plan;
            $periodStart = $subscription->current_period_ends_at && $subscription->current_period_ends_at->isFuture()
                ? $subscription->current_period_ends_at->copy()
                : $paidAt->copy();
            $periodEnd = match ($plan->billing_cycle) {
                'monthly' => $periodStart->copy()->addMonthNoOverflow(),
                'yearly' => $periodStart->copy()->addYearNoOverflow(),
                default => throw new RuntimeException('Unsupported SaaS billing cycle.'),
            };

            CommercialSubscription::query()
                ->where('tenant_id', $subscription->tenant_id)
                ->where('id', '<>', $subscription->id)
                ->whereIn('status', ['active', 'trialing'])
                ->update(['status' => 'superseded', 'cancelled_at' => $paidAt]);

            $subscription->update([
                'status' => 'active',
                'trial_ends_at' => null,
                'current_period_starts_at' => $periodStart,
                'current_period_ends_at' => $periodEnd,
                'gateway' => 'sslcommerz',
            ]);
            $subscription->tenant?->update([
                'plan_id' => $plan->id,
                'status' => 'active',
                'trial_ends_at' => null,
            ]);

            return $locked->refresh();
        });
    }

    private function ensureConfigured(): void
    {
        if ($this->configured() === false) {
            throw new RuntimeException('SSLCommerz billing credentials are not configured.');
        }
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
