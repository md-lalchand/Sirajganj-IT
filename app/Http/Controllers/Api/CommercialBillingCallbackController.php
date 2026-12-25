<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Models\CommercialPayment;
use App\Notifications\CommercialInvoiceNotification;
use App\Support\Commercial\CommercialBillingService;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Notification;
use RuntimeException;
use Throwable;

class CommercialBillingCallbackController extends Controller
{
    public function success(Request $request, CommercialBillingService $billing): RedirectResponse
    {
        $validationId = $request->input('val_id');

        if (is_string($validationId) === false || $validationId === '') {
            return redirect('/')->withErrors(['billing' => 'Payment validation reference was not received.']);
        }

        try {
            $payment = $billing->confirm($validationId);
        } catch (RuntimeException $exception) {
            report($exception);

            return redirect('/')->withErrors(['billing' => 'Payment is not yet verified. Please check billing status shortly.']);
        }

        $this->sendReceipt($payment);

        return $this->billingRedirect($payment, 'Payment verified and subscription activated.');
    }

    public function fail(Request $request): RedirectResponse
    {
        $transactionId = $request->input('tran_id');
        $payment = is_string($transactionId)
            ? CommercialPayment::query()->with(['invoice.subscription.tenant', 'invoice.license'])->where('transaction_id', $transactionId)->first()
            : null;

        // Browser fail callbacks are not proof of payment failure; never mutate payment state here.
        return $this->billingRedirect($payment, 'Payment was not completed. You can retry from the workspace billing page.', true);
    }

    public function cancel(Request $request): RedirectResponse
    {
        $transactionId = $request->input('tran_id');
        $payment = is_string($transactionId)
            ? CommercialPayment::query()->with('invoice.subscription.tenant')->where('transaction_id', $transactionId)->first()
            : null;

        // Browser cancel callbacks are not proof of payment failure; never mutate payment state here.
        return $this->billingRedirect($payment, 'Payment was cancelled. You can retry from the workspace billing page.', true);
    }

    public function ipn(Request $request, CommercialBillingService $billing): JsonResponse
    {
        $validationId = $request->input('val_id');

        if (is_string($validationId) === false || $validationId === '') {
            return response()->json(['status' => 'invalid'], 422);
        }

        try {
            $payment = $billing->confirm($validationId);
            $this->sendReceipt($payment);
        } catch (RuntimeException $exception) {
            report($exception);

            return response()->json(['status' => 'retry'], 503)->header('Retry-After', '60');
        }

        return response()->json(['status' => 'verified']);
    }

    private function sendReceipt(CommercialPayment $payment): void
    {
        $invoice = $payment->invoice()->with('customer')->first();
        if ($invoice === null || $invoice->status !== 'paid' || $invoice->receipt_email_sent_at !== null || $invoice->customer?->email === null) {
            return;
        }

        try {
            Notification::route('mail', $invoice->customer->email)->notify(new CommercialInvoiceNotification($invoice));
            $invoice->forceFill(['receipt_email_sent_at' => now()])->save();
        } catch (Throwable $exception) {
            report($exception);
        }
    }

    private function billingRedirect(?CommercialPayment $payment, string $message, bool $error = false): RedirectResponse
    {
        $invoice = $payment?->invoice()->with(['subscription.tenant', 'license'])->first();

        if ($invoice?->license_id) {
            return redirect()->route('saas.licenses.index')
                ->with($error ? 'billing_error' : 'success', $message);
        }

        $tenant = $invoice?->subscription?->tenant;
        if ($tenant === null) {
            return redirect('/')->with($error ? 'billing_error' : 'success', $message);
        }

        return redirect()->route('saas.workspace.billing', $tenant)
            ->with($error ? 'billing_error' : 'success', $message);
    }
}
