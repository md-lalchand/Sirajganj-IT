<?php

use App\Http\Controllers\Api\CommercialLicenseController;
use Illuminate\Support\Facades\Route;

Route::prefix('v1/commercial')->middleware('throttle:10,1')->group(function () {
    Route::post('/licenses/activate', [CommercialLicenseController::class, 'activate'])->name('commercial.api.licenses.activate');
    Route::post('/licenses/deactivate', [CommercialLicenseController::class, 'deactivate'])->name('commercial.api.licenses.deactivate');
});
