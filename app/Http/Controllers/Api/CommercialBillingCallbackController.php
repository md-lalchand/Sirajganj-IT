<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Models\CommercialPayment;
use App\Support\Commercial\CommercialBillingService;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Http\RedirectResponse;
use RuntimeException;

class CommercialBillingCallbackController extends Controller
{
    public function success(Request $request, CommercialBillingService $billing): RedirectResponse
    {
        $validationId = $request->input('val_id');
        if (! is_string($validationId) || $validationId === '') {
            return redirect('/')->withErrors(['billing' => 'Payment validation reference was not received.']);
        }

        try {
            $payment = $billing->confirm($validationId);
        } catch (RuntimeException $exception) {
            report($exception);

            return redirect('/')->withErrors(['billing' => 'Payment is not yet verified. Please check billing status shortly.']);
        }

        return $this->billingRedirect($payment, 'Payment verified and subscription activated.');
    }

    public function fail(Request $request, CommercialBillingService $billing): RedirectResponse
    {
        $transactionId = $request->input('tran_id');
        $payment = is_string($transactionId)
            ? CommercialPayment::query()->with('invoice.subscription.tenant')->where('transaction_id', $transactionId)->first()
            : null;
        // Browser fail callbacks are not proof of payment failure; never mutate payment state here.
        return $this->billingRedirect($payment, 'Payment was not completed. You can retry from the workspace billing page.', true);
    }

    public function cancel(Request $request, CommercialBillingService $billing): RedirectResponse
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
        if (! is_string($validationId) || $validationId === '') {
            return response()->json(['status' => 'invalid'], 422);
        }

        try {
            $billing->confirm($validationId);
        } catch (RuntimeException $exception) {
            report($exception);

            return response()->json(['status' => 'retry'], 503)->header('Retry-After', '60');
        }

        return response()->json(['status' => 'verified']);
    }

    private function billingRedirect(?CommercialPayment $payment, string $message, bool $error = false): RedirectResponse
    {
        $tenant = $payment?->invoice?->subscription?->tenant;
        if (! $tenant) {
            return redirect('/')->with($error ? 'billing_error' : 'success', $message);
        }

        return redirect()->route('saas.workspace.billing', $tenant)
            ->with($error ? 'billing_error' : 'success', $message);
    }
}
