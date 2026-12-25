<?php

namespace Sirajganj\CmsAddons\Http\Controllers;

use Illuminate\Http\Client\ConnectionException;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Routing\Controller;
use Sirajganj\CmsAddons\Exceptions\PaymentGatewayUnavailableException;
use Sirajganj\CmsAddons\Exceptions\PaymentVerificationException;
use Sirajganj\CmsAddons\Services\SslCommerzGateway;

class SslCommerzController extends Controller
{
    public function success(Request $request, SslCommerzGateway $gateway): RedirectResponse
    {
        $validationId = $request->input('val_id');

        if (! is_string($validationId) || $validationId === '') {
            return redirect()->route('cms-addons.home')->with('payment_error', 'SSLCommerz validation reference পাওয়া যায়নি।');
        }

        try {
            $order = $gateway->confirm($validationId);
        } catch (PaymentGatewayUnavailableException|ConnectionException) {
            return redirect()->route('cms-addons.home')
                ->with('payment_error', 'পেমেন্ট যাচাই এখনো সম্পন্ন হয়নি। Order pending আছে; কিছুক্ষণ পর status দেখুন।');
        } catch (PaymentVerificationException $exception) {
            return redirect()->route('cms-addons.home')->with('payment_error', $exception->getMessage());
        }

        return redirect()->route('cms-addons.orders.confirmation', $order)
            ->with('success', 'SSLCommerz payment যাচাই হয়েছে।');
    }

    public function fail(): RedirectResponse
    {
        return redirect()->route('cms-addons.home')
            ->with('payment_error', 'পেমেন্ট সম্পন্ন হয়নি। Order pending আছে; সহায়তার জন্য যোগাযোগ করুন।');
    }

    public function cancel(): RedirectResponse
    {
        return redirect()->route('cms-addons.home')
            ->with('payment_error', 'পেমেন্ট বাতিল হয়েছে। Order pending আছে; পরে আবার চেষ্টা করুন।');
    }

    public function ipn(Request $request, SslCommerzGateway $gateway): JsonResponse
    {
        $validationId = $request->input('val_id');

        if (! is_string($validationId) || $validationId === '') {
            return response()->json(['status' => 'invalid'], 422);
        }

        try {
            $gateway->confirm($validationId);
        } catch (PaymentGatewayUnavailableException|ConnectionException) {
            return response()->json(['status' => 'retry'], 503)->header('Retry-After', '60');
        } catch (PaymentVerificationException) {
            return response()->json(['status' => 'verification_failed'], 422);
        }

        return response()->json(['status' => 'verified']);
    }
}
