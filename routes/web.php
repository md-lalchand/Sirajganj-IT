<?php

use App\Http\Controllers\Admin\AddonController;
use App\Http\Controllers\Admin\CommercialController;
use App\Http\Controllers\Saas\WorkspaceController;
use App\Http\Controllers\Admin\DashboardController;
use App\Http\Controllers\Admin\InquiryController;
use App\Http\Controllers\Admin\OrderController;
use App\Http\Controllers\Admin\ProductController;
use App\Http\Controllers\Admin\SettingsController;
use App\Http\Controllers\Admin\SystemCheckController;
use App\Http\Controllers\Auth\AdminSessionController;
use Illuminate\Support\Facades\Route;

Route::middleware('guest')->group(function () {
    Route::get('/admin/login', [AdminSessionController::class, 'create'])->name('admin.login');
    Route::post('/admin/login', [AdminSessionController::class, 'store'])
        ->middleware('throttle:5,1')
        ->name('admin.login.store');
});

Route::post('/admin/logout', [AdminSessionController::class, 'destroy'])
    ->middleware('auth')
    ->name('admin.logout');

Route::middleware(['auth', 'admin'])->prefix('admin')->name('admin.')->group(function () {
    Route::get('/', DashboardController::class)->name('dashboard');
    Route::get('/addons', [AddonController::class, 'index'])->name('addons.index');
    Route::post('/addons', [AddonController::class, 'install'])
        ->middleware('throttle:3,60')
        ->name('addons.install');
    Route::post('/addons/{slug}/update', [AddonController::class, 'update'])
        ->middleware('throttle:3,60')
        ->where('slug', '[a-z0-9]+(?:-[a-z0-9]+)*')
        ->name('addons.update');
    Route::post('/addons/{slug}/rollback', [AddonController::class, 'rollback'])
        ->where('slug', '[a-z0-9]+(?:-[a-z0-9]+)*')
        ->name('addons.rollback');
    Route::delete('/addons/{slug}', [AddonController::class, 'destroy'])
        ->where('slug', '[a-z0-9]+(?:-[a-z0-9]+)*')
        ->name('addons.destroy');
    Route::get('/settings', [SettingsController::class, 'edit'])->name('settings.edit');
    Route::put('/settings', [SettingsController::class, 'update'])->name('settings.update');
    Route::get('/system-check', SystemCheckController::class)->name('system-check');
    Route::get('/commercial', [CommercialController::class, 'index'])->name('commercial.index');
    Route::post('/commercial/licenses', [CommercialController::class, 'storeLicense'])->middleware('throttle:10,1')->name('commercial.licenses.store');
    Route::resource('products', ProductController::class)->except(['index', 'show']);
    Route::patch('/orders/{order}', [OrderController::class, 'update'])->name('orders.update');
    Route::post('/orders/{order}/fulfill', [OrderController::class, 'fulfill'])->name('orders.fulfill');
    Route::patch('/inquiries/{inquiry}', [InquiryController::class, 'update'])->name('inquiries.update');
});


Route::middleware('auth')->group(function () {
    Route::get('/saas/workspaces/create', fn () => view('saas.workspaces.create'))->name('saas.workspace.create');
    Route::post('/saas/workspaces', [WorkspaceController::class, 'store'])->middleware('throttle:5,1')->name('saas.workspace.store');
    Route::get('/workspace/{tenant:slug}', [WorkspaceController::class, 'show'])->name('saas.workspace.show');
});

