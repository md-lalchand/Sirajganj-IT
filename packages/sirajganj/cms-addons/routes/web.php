<?php

use Illuminate\Support\Facades\Route;
use Sirajganj\CmsAddons\Http\Controllers\DownloadController;
use Sirajganj\CmsAddons\Http\Controllers\SslCommerzController;
use Sirajganj\CmsAddons\Http\Controllers\StorefrontController;

Route::middleware('web')
    ->prefix(trim((string) config('cms-addons.route_prefix', ''), '/'))
    ->group(function () {
        Route::get('/', [StorefrontController::class, 'index'])->name('cms-addons.home');

        Route::post('/service-inquiries', [StorefrontController::class, 'inquire'])
            ->middleware('throttle:10,1')
            ->name('cms-addons.services.inquire');

        Route::get('/software/{product}/order', [StorefrontController::class, 'orderForm'])
            ->name('cms-addons.orders.create');
        Route::post('/software/{product}/order', [StorefrontController::class, 'placeOrder'])
            ->middleware('throttle:10,1')
            ->name('cms-addons.orders.store');
        Route::get('/order-confirmation/{order}', [StorefrontController::class, 'confirmation'])
            ->name('cms-addons.orders.confirmation');
        Route::get('/software-orders/{order}/download/{token}', DownloadController::class)
            ->middleware(['signed', 'throttle:10,1'])
            ->name('cms-addons.orders.download');
        Route::get('/payment/sslcommerz/success', [SslCommerzController::class, 'success'])
            ->name('cms-addons.sslcommerz.success');
        Route::get('/payment/sslcommerz/fail', [SslCommerzController::class, 'fail'])
            ->name('cms-addons.sslcommerz.fail');
        Route::get('/payment/sslcommerz/cancel', [SslCommerzController::class, 'cancel'])
            ->name('cms-addons.sslcommerz.cancel');
    });

Route::middleware('api')
    ->prefix(trim((string) config('cms-addons.route_prefix', ''), '/'))
    ->post('/payment/sslcommerz/ipn', [SslCommerzController::class, 'ipn'])
    ->name('cms-addons.sslcommerz.ipn');
