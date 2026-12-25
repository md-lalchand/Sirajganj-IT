<?php

use App\Http\Controllers\Api\AiInboundWebhookController;
use App\Http\Controllers\Api\CommercialBillingCallbackController;
use App\Http\Controllers\Api\CommercialLicenseController;
use Illuminate\Support\Facades\Route;

Route::prefix('v1/commercial')->middleware('throttle:10,1')->group(function () {
    Route::post('/licenses/activate', [CommercialLicenseController::class, 'activate'])->name('commercial.api.licenses.activate');
    Route::post('/licenses/deactivate', [CommercialLicenseController::class, 'deactivate'])->name('commercial.api.licenses.deactivate');
});

Route::prefix('v1/billing/sslcommerz')->middleware('throttle:20,1')->group(function () {
    Route::post('/success', [CommercialBillingCallbackController::class, 'success'])->name('commercial.billing.success');
    Route::post('/fail', [CommercialBillingCallbackController::class, 'fail'])->name('commercial.billing.fail');
    Route::post('/cancel', [CommercialBillingCallbackController::class, 'cancel'])->name('commercial.billing.cancel');
    Route::post('/ipn', [CommercialBillingCallbackController::class, 'ipn'])->name('commercial.billing.ipn');
});

Route::post('/v1/ai/inbound/{connection}', AiInboundWebhookController::class)->middleware('throttle:60,1')->name('ai.inbound');
