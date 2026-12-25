<?php

namespace Sirajganj\CmsAddons\Services;

use Illuminate\Support\Facades\Mail;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Facades\URL;
use Illuminate\Support\Str;
use Sirajganj\CmsAddons\Exceptions\FulfillmentException;
use Sirajganj\CmsAddons\Mail\SoftwareOrderFulfilled;
use Sirajganj\CmsAddons\Models\Order;

class SoftwareOrderFulfillment
{
    public function deliver(Order $order, ?string $licenseKey): void
    {
        if ($order->status !== 'confirmed') {
            throw new FulfillmentException('Payment confirm না হওয়া পর্যন্ত software পাঠানো যাবে না।');
        }

        if (! $order->download_path || ! str_starts_with($order->download_path, 'software/')) {
            throw new FulfillmentException('এই order-এর private software file পাওয়া যায়নি।');
        }

        if (! Storage::disk('local')->exists($order->download_path)) {
            throw new FulfillmentException('Software file storage-এ নেই; আগে file পুনরায় upload করুন।');
        }

        $licenseKey = trim((string) $licenseKey) ?: $order->license_key;

        if (! is_string($licenseKey) || trim($licenseKey) === '') {
            throw new FulfillmentException('Customer-এর জন্য license key লিখুন।');
        }

        $token = Str::random(64);
        $order->update([
            'license_key' => $licenseKey,
            'download_token_hash' => hash('sha256', $token),
            'delivery_email_sent_at' => null,
        ]);

        $linkDays = max(1, min(30, (int) config('cms-addons.download_link_days', 7)));
        $downloadUrl = URL::temporarySignedRoute(
            'cms-addons.orders.download',
            now()->addDays($linkDays),
            ['order' => $order, 'token' => $token],
        );

        Mail::to($order->customer_email)->send(
            new SoftwareOrderFulfilled($order->fresh(), $downloadUrl),
        );

        $order->update(['delivery_email_sent_at' => now()]);
    }
}
