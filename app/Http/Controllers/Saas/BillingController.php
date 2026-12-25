<?php

namespace App\Http\Controllers\Saas;

use App\Http\Controllers\Controller;
use App\Models\CommercialCustomer;
use App\Models\CommercialInvoice;
use App\Models\CommercialPayment;
use App\Models\CommercialPlan;
use App\Models\CommercialSubscription;
use App\Models\CommercialTenant;
use App\Support\Commercial\CommercialBillingService;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;
use Illuminate\View\View;
use RuntimeException;

class BillingController extends Controller
{
    public function index(Request $request, CommercialTenant $tenant): View
    {
        $this->authorizeOwner($request, $tenant);

        return view('saas.billing.index', [
            'tenant' => $tenant->load('plan'),
            'subscription' => $tenant->subscriptions()->with('plan')->latest()->first(),
            'plans' => CommercialPlan::query()->whereIn('deployment_type', ['saas', 'both'])->where('is_active', true)->whereIn('billing_cycle', ['monthly', 'yearly'])->orderBy('price')->get(),
            'invoices' => CommercialInvoice::query()->with('subscription')->whereIn('subscription_id', $tenant->subscriptions()->select('id'))->latest()->paginate(10),
            'gatewayReady' => app(CommercialBillingService::class)->configured(),
        ]);
    }

    public function showInvoice(Request $request, CommercialTenant $tenant, CommercialInvoice $invoice): View
    {
        $this->authorizeOwner($request, $tenant);
        abort_unless($invoice->subscription()->where('tenant_id', $tenant->id)->exists(), 404);

        return view('saas.billing.invoice', [
            'tenant' => $tenant,
            'invoice' => $invoice->load(['customer', 'subscription.plan', 'payments']),
        ]);
    }

    public function payInvoice(Request $request, CommercialTenant $tenant, CommercialInvoice $invoice, CommercialBillingService $billing): RedirectResponse
    {
        $this->authorizeOwner($request, $tenant);
        abort_unless($invoice->subscription()->where('tenant_id', $tenant->id)->exists(), 404);

        $invoice->load(['customer', 'subscription.plan']);
        $subscription = $invoice->subscription;

        abort_unless(
            $invoice->status === 'open'
            && $invoice->period_starts_at
            && $invoice->period_ends_at
            && $subscription?->status === 'active'
            && ! $subscription->cancel_at_period_end
            && $subscription->current_period_ends_at?->equalTo($invoice->period_starts_at),
            409,
            'This renewal invoice is no longer payable.',
        );

        if (! $billing->configured()) {
            return back()->withErrors(['billing' => 'Online checkout is not configured yet. Please contact the platform operator.']);
        }

        $payment = DB::transaction(function () use ($invoice): CommercialPayment {
            $lockedInvoice = CommercialInvoice::query()->whereKey($invoice->id)->lockForUpdate()->firstOrFail();
            abort_unless($lockedInvoice->status === 'open', 409, 'This invoice is no longer open.');

            $pending = CommercialPayment::query()
                ->where('invoice_id', $lockedInvoice->id)
                ->where('status', 'pending')
                ->latest('id')
                ->lockForUpdate()
                ->first();

            if ($pending) {
                return $pending;
            }

            return CommercialPayment::query()->create([
                'invoice_id' => $lockedInvoice->id,
                'gateway' => 'sslcommerz',
                'transaction_id' => 'SIT-REN-'.Str::upper(Str::random(24)),
                'amount' => $lockedInvoice->amount,
                'currency' => $lockedInvoice->currency,
                'status' => 'pending',
            ]);
        });

        try {
            return redirect()->away($billing->startCheckout($invoice, $subscription, $payment));
        } catch (RuntimeException $exception) {
            report($exception);

            return back()->withErrors(['billing' => 'Checkout could not be started. Please try again or contact support.']);
        }
    }

    public function cancel(Request $request, CommercialTenant $tenant): RedirectResponse
    {
        $this->authorizeOwner($request, $tenant);

        $data = $request->validate([
            'reason' => ['required', 'string', 'min:10', 'max:500'],
        ]);

        $result = DB::transaction(function () use ($tenant, $data): string {
            $subscription = $tenant->subscriptions()
                ->whereIn('status', ['active', 'trialing'])
                ->latest('id')
                ->lockForUpdate()
                ->first();

            if (! $subscription) {
                return 'missing';
            }

            if ($subscription->cancel_at_period_end) {
                return 'already_scheduled';
            }

            $periodEnd = $subscription->current_period_ends_at ?? $subscription->trial_ends_at;
            if (! $periodEnd || $periodEnd->isPast()) {
                return 'period_ended';
            }

            $subscription->forceFill([
                'cancel_at_period_end' => true,
                'cancellation_requested_at' => now(),
                'cancellation_reason' => $data['reason'],
                'current_period_ends_at' => $subscription->current_period_ends_at ?? $periodEnd,
            ])->save();

            return 'scheduled';
        });

        return match ($result) {
            'scheduled' => back()->with('success', 'Cancellation scheduled. Your workspace remains available until the current paid period ends.'),
            'already_scheduled' => back()->with('success', 'Cancellation is already scheduled for the end of this period.'),
            'period_ended' => back()->withErrors(['cancellation' => 'This subscription period has already ended. Please contact support if you need help.']),
            default => back()->withErrors(['cancellation' => 'No active or trialing subscription is available to cancel.']),
        };
    }

    public function checkout(Request $request, CommercialTenant $tenant, CommercialPlan $plan, CommercialBillingService $billing): RedirectResponse
    {
        $this->authorizeOwner($request, $tenant);
        abort_unless(in_array($plan->deployment_type, ['saas', 'both'], true) && $plan->is_active, 404);
        abort_unless(in_array($plan->billing_cycle, ['monthly', 'yearly'], true), 422);
        abort_if((float) $plan->price <= 0, 422, 'This plan does not have a commercial price configured yet.');
        abort_unless(strtoupper($plan->currency) === 'BDT', 422, 'SaaS checkout currently supports BDT billing only.');
        if (! $billing->configured()) {
            return back()->withErrors(['billing' => 'Online checkout is not configured yet. Please contact the platform operator.']);
        }

        $data = $request->validate(['phone' => ['required', 'string', 'regex:/^\\+?[0-9]{10,15}$/']]);
        $user = $request->user();
        $customer = CommercialCustomer::query()->firstOrCreate(
            ['email' => strtolower($user->email)],
            ['user_id' => $user->id, 'name' => $user->name, 'phone' => $data['phone']],
        );
        $customer->update(['user_id' => $user->id, 'name' => $user->name, 'phone' => $data['phone']]);

        [$subscription, $invoice, $payment] = DB::transaction(function () use ($tenant, $customer, $plan): array {
            $subscription = CommercialSubscription::query()->create([
                'customer_id' => $customer->id,
                'plan_id' => $plan->id,
                'tenant_id' => $tenant->id,
                'status' => 'pending',
                'current_period_starts_at' => now(),
                'current_period_ends_at' => $tenant->subscriptions()->where('status', 'active')->max('current_period_ends_at'),
            ]);

            $invoice = CommercialInvoice::query()->create([
                'customer_id' => $customer->id,
                'subscription_id' => $subscription->id,
                'invoice_number' => 'SIT-INV-'.now()->format('Ymd').'-'.Str::upper(Str::random(10)),
                'amount' => $plan->price,
                'currency' => $plan->currency,
                'status' => 'open',
                'due_at' => now(),
                'line_items' => [[
                    'description' => $plan->name.' ('.$plan->billing_cycle.')',
                    'quantity' => 1,
                    'unit_price' => (string) $plan->price,
                    'amount' => (string) $plan->price,
                ]],
            ]);

            $payment = CommercialPayment::query()->create([
                'invoice_id' => $invoice->id,
                'gateway' => 'sslcommerz',
                'transaction_id' => 'SIT-SUB-'.Str::upper(Str::random(24)),
                'amount' => $invoice->amount,
                'currency' => $invoice->currency,
                'status' => 'pending',
            ]);

            return [$subscription, $invoice, $payment];
        });

        try {
            return redirect()->away($billing->startCheckout($invoice, $subscription, $payment));
        } catch (RuntimeException $exception) {
            $payment->update(['status' => 'failed']);
            report($exception);

            return back()->withErrors(['billing' => 'Checkout could not be started. Please try again or contact support.']);
        }
    }

    private function authorizeOwner(Request $request, CommercialTenant $tenant): void
    {
        abort_unless(config('commercial.saas.enabled'), 404);
        abort_unless($tenant->members()->whereKey($request->user()->id)->wherePivotIn('role', ['owner', 'admin'])->exists(), 403);
    }
}
