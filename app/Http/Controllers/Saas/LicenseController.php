<?php

namespace App\Http\Controllers\Saas;

use App\Http\Controllers\Controller;
use App\Models\CommercialCustomer;
use App\Models\CommercialInvoice;
use App\Models\CommercialLicense;
use App\Models\CommercialLicenseActivation;
use App\Models\CommercialPayment;
use App\Support\Commercial\CommercialBillingService;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;
use Illuminate\View\View;
use RuntimeException;

class LicenseController extends Controller
{
    public function index(Request $request): View
    {
        abort_unless(config('commercial.saas.enabled'), 404);

        $customer = $this->customerFor($request);

        return view('saas.licenses.index', [
            'licenses' => $customer
                ? $customer->licenses()->with(['plan', 'activations' => fn ($query) => $query->latest('activated_at')])->latest()->get()
                : collect(),
        ]);
    }

    public function deactivate(Request $request, CommercialLicense $license, CommercialLicenseActivation $activation): RedirectResponse
    {
        abort_unless(config('commercial.saas.enabled'), 404);

        $user = $request->user();
        $customer = $this->customerFor($request);

        abort_unless($customer && $license->customer_id === $customer->id, 404);
        abort_unless($activation->license_id === $license->id, 404);

        DB::transaction(function () use ($license, $activation, $user): void {
            $locked = CommercialLicenseActivation::query()
                ->whereKey($activation->id)
                ->where('license_id', $license->id)
                ->lockForUpdate()
                ->firstOrFail();

            if ($locked->deactivated_at === null) {
                $locked->forceFill(['deactivated_at' => now()])->save();
                $license->events()->create([
                    'actor_user_id' => $user->id,
                    'action' => 'customer_deactivated',
                    'reason' => 'Customer deactivated an installation from the license portal.',
                    'metadata' => ['activation_id' => $locked->id, 'domain' => $locked->domain],
                ]);
            }
        });

        return back()->with('success', 'Installation deactivated. Its activation slot is now available.');
    }

    public function renew(Request $request, CommercialLicense $license, CommercialBillingService $billing): RedirectResponse
    {
        abort_unless(config('commercial.saas.enabled'), 404);

        $customer = $this->customerFor($request);
        abort_unless($customer && $license->customer_id === $customer->id, 404);

        $data = $request->validate([
            'phone' => ['required', 'string', 'regex:/^\+?[0-9]{10,15}$/'],
        ]);
        $customer->update(['phone' => $data['phone']]);

        $license->load('plan');
        $plan = $license->plan;

        if (
            $license->status !== 'active'
            || $license->revoked_at !== null
            || ! $license->expires_at
            || ! $plan
            || ! $plan->is_active
            || ! in_array($plan->deployment_type, ['self_hosted', 'both'], true)
            || ! in_array($plan->billing_cycle, ['monthly', 'yearly'], true)
            || (float) $plan->price <= 0
            || strtoupper($plan->currency) !== 'BDT'
        ) {
            return back()->withErrors(['license' => 'This license is not eligible for online renewal. Contact the platform operator for assistance.']);
        }

        try {
            [$invoice, $payment] = DB::transaction(function () use ($license, $customer, $plan): array {
                $locked = CommercialLicense::query()->whereKey($license->id)->lockForUpdate()->firstOrFail();
                if ($locked->status !== 'active' || $locked->revoked_at !== null || ! $locked->expires_at) {
                    throw new RuntimeException('This license is no longer eligible for renewal.');
                }

                $periodStart = $locked->expires_at->isFuture()
                    ? $locked->expires_at->copy()
                    : now()->startOfSecond();
                $periodEnd = match ($plan->billing_cycle) {
                    'monthly' => $periodStart->copy()->addMonthNoOverflow(),
                    'yearly' => $periodStart->copy()->addYearNoOverflow(),
                };

                $invoice = CommercialInvoice::query()
                    ->where('license_id', $locked->id)
                    ->where('period_starts_at', $periodStart)
                    ->first();

                if (! $invoice) {
                    $invoice = CommercialInvoice::query()->create([
                        'customer_id' => $customer->id,
                        'license_id' => $locked->id,
                        'invoice_number' => 'SIT-LIC-REN-'.now()->format('Ymd').'-'.Str::upper(Str::random(10)),
                        'amount' => $plan->price,
                        'currency' => $plan->currency,
                        'status' => 'open',
                        'due_at' => now(),
                        'period_starts_at' => $periodStart,
                        'period_ends_at' => $periodEnd,
                        'line_items' => [[
                            'description' => $plan->name.' license renewal ('.$plan->billing_cycle.')',
                            'quantity' => 1,
                            'unit_price' => (string) $plan->price,
                            'amount' => (string) $plan->price,
                        ]],
                    ]);
                }

                if ($invoice->status !== 'open') {
                    throw new RuntimeException('A renewal invoice already exists for this license period and is not payable.');
                }

                $payment = CommercialPayment::query()
                    ->where('invoice_id', $invoice->id)
                    ->where('status', 'pending')
                    ->latest('id')
                    ->lockForUpdate()
                    ->first();

                if (! $payment) {
                    $payment = CommercialPayment::query()->create([
                        'invoice_id' => $invoice->id,
                        'gateway' => 'sslcommerz',
                        'transaction_id' => 'SIT-LIC-'.Str::upper(Str::random(24)),
                        'amount' => $invoice->amount,
                        'currency' => $invoice->currency,
                        'status' => 'pending',
                    ]);
                }

                return [$invoice, $payment];
            });

            if (! $billing->configured()) {
                $payment->update(['status' => 'failed']);

                return back()->withErrors(['billing' => 'Online checkout is not configured yet. Please contact the platform operator.']);
            }

            return redirect()->away($billing->startCheckout($invoice->load('customer'), $plan, $payment));
        } catch (RuntimeException $exception) {
            if (isset($payment) && $payment->status === 'pending') {
                $payment->update(['status' => 'failed']);
            }
            report($exception);

            return back()->withErrors(['billing' => 'License renewal checkout could not be started. Please try again or contact support.']);
        }
    }

    private function customerFor(Request $request): ?CommercialCustomer
    {
        $user = $request->user();
        $customer = CommercialCustomer::query()->where('user_id', $user->id)->first();

        if (! $customer) {
            $customer = CommercialCustomer::query()
                ->whereNull('user_id')
                ->where('email', strtolower($user->email))
                ->first();

            if ($customer) {
                $customer->forceFill(['user_id' => $user->id])->save();
            }
        }

        return $customer;
    }
}
