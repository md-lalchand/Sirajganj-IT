<?php

namespace App\\Http\\Controllers\\Admin;

use App\\Http\\Controllers\\Controller;
use Illuminate\\Http\\RedirectResponse;
use Illuminate\\Http\\Request;
use Illuminate\\Support\\Facades\\Auth;
use Illuminate\\Support\\Facades\\Log;
use Illuminate\\Validation\\Rule;
use Sirajganj\\CmsAddons\\Exceptions\\FulfillmentException;
use Sirajganj\\CmsAddons\\Models\\Order;
use Sirajganj\\CmsAddons\\Services\\SoftwareOrderFulfillment;
use Symfony\\Component\\Mailer\\Exception\\TransportExceptionInterface;

class OrderController extends Controller
{
    public function update(Request $request, Order $order): RedirectResponse
    {
        $data = $request->validate([
            'status' => ['required', Rule::in(['pending', 'confirmed', 'rejected'])],
            'confirmation_reason' => ['nullable', 'string', 'min:5', 'max:1000'],
        ]);

        if ($order->delivery_email_sent_at && $data['status'] !== 'confirmed') {
            return back()->withErrors(['status' => 'Delivery পাঠানো order-এর status আর পরিবর্তন করা যাবে না।']);
        }

        if ($order->status === 'confirmed' && $data['status'] !== 'confirmed') {
            return back()->withErrors(['status' => 'Confirmed payment-এর status downgrade করা যাবে না।']);
        }

        if ($data['status'] === 'confirmed' && $order->payment_method === 'sslcommerz') {
            return back()->withErrors([
                'status' => 'SSLCommerz order শুধু verified gateway callback-এর মাধ্যমে confirm হবে।',
            ]);
        }

        if ($data['status'] === 'confirmed') {
            if (! filled($data['confirmation_reason'] ?? null)) {
                return back()->withErrors([
                    'confirmation_reason' => 'Manual payment confirm করতে verification reason দিতে হবে।',
                ]);
            }

            Log::notice('Manual payment confirmation by administrator.', [
                'order_id' => $order->getKey(),
                'order_number' => $order->order_number,
                'payment_method' => $order->payment_method,
                'payment_mode' => $order->payment_mode,
                'transaction_reference' => $order->transaction_reference,
                'previous_status' => $order->status,
                'admin_id' => Auth::id(),
                'reason' => $data['confirmation_reason'],
            ]);

            $order->update([
                'status' => 'confirmed',
                'paid_at' => $order->paid_at ?? now(),
            ]);
        } else {
            $order->update(['status' => $data['status']]);
        }

        return back()->with('success', 'Order status update হয়েছে।');
    }

    public function fulfill(Request $request, Order $order, SoftwareOrderFulfillment $fulfillment): RedirectResponse
    {
        $data = $request->validate([
            'license_key' => ['nullable', 'string', 'max:2000'],
        ]);

        try {
            $fulfillment->deliver($order, $data['license_key'] ?? null);
        } catch (FulfillmentException $exception) {
            return back()->withErrors(['fulfillment' => $exception->getMessage()]);
        } catch (TransportExceptionInterface) {
            return back()->withErrors([
                'fulfillment' => 'License key সংরক্ষিত হয়েছে, কিন্তু email পাঠানো যায়নি। Mail settings ঠিক করে আবার Send করুন।',
            ]);
        }

        return back()->with('success', 'Secure download link ও license key customer-কে email করা হয়েছে।');
    }
}
