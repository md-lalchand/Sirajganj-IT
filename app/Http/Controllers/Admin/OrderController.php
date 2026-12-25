<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Validation\Rule;
use Sirajganj\CmsAddons\Exceptions\FulfillmentException;
use Sirajganj\CmsAddons\Models\Order;
use Sirajganj\CmsAddons\Services\SoftwareOrderFulfillment;
use Symfony\Component\Mailer\Exception\TransportExceptionInterface;

class OrderController extends Controller
{
    public function update(Request $request, Order $order): RedirectResponse
    {
        $data = $request->validate([
            'status' => ['required', Rule::in(['pending', 'confirmed', 'rejected'])],
        ]);

        if ($order->delivery_email_sent_at && $data['status'] !== 'confirmed') {
            return back()->withErrors(['status' => 'Delivery পাঠানো order-এর status আর পরিবর্তন করা যাবে না।']);
        }

        $order->update($data);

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
