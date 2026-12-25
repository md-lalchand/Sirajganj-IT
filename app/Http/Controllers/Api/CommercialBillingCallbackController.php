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

        $tenant = $payment->invoice?->subscription?->tenant;

        return $tenant
            ? redirect()->route('saas.workspace.billing', $tenant)->with('success', 'Payment verified and subscription activated.')
            : redirect('/')->with('success', 'Payment verified.');
    }

    public function fail(Request $request, CommercialBillingService $billing): RedirectResponse
    {
        $billing->markFailed($request->input('tran_id'));

        return redirect('/')->withErrors(['billing' => 'Payment was not completed. You can retry from the workspace billing page.']);
    }

    public function cancel(Request $request, CommercialBillingService $billing): RedirectResponse
    {
        $billing->markFailed($request->input('tran_id'));

        return redirect('/')->withErrors(['billing' => 'Payment was cancelled. You can retry from the workspace billing page.']);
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
}
