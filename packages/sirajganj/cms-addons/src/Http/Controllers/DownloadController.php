<?php

namespace Sirajganj\CmsAddons\Http\Controllers;

use Illuminate\Http\Request;
use Illuminate\Routing\Controller;
use Illuminate\Support\Facades\Storage;
use Sirajganj\CmsAddons\Models\Order;
use Symfony\Component\HttpFoundation\StreamedResponse;

class DownloadController extends Controller
{
    public function __invoke(Request $request, Order $order, string $token): StreamedResponse
    {
        abort_unless($order->status === 'confirmed' && $order->license_key, 403);
        abort_unless($order->download_path && str_starts_with($order->download_path, 'software/'), 404);
        abort_unless(
            is_string($order->download_token_hash)
                && hash_equals($order->download_token_hash, hash('sha256', $token)),
            403,
        );
        abort_unless(Storage::disk('local')->exists($order->download_path), 404);

        return Storage::disk('local')->download(
            $order->download_path,
            $order->download_filename ?: basename($order->download_path),
        );
    }
}
