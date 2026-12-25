<?php

use App\Http\Controllers\Admin\AddonController;
use App\Http\Controllers\Admin\AiAssistantController as AdminAiAssistantController;
use App\Http\Controllers\Admin\CommercialController;
use App\Http\Controllers\Admin\DashboardController;
use App\Http\Controllers\Admin\InquiryController;
use App\Http\Controllers\Admin\ManagementController;
use App\Http\Controllers\Admin\OrderController;
use App\Http\Controllers\Admin\ProductController;
use App\Http\Controllers\Admin\SettingsController;
use App\Http\Controllers\Admin\SupportTicketController as AdminSupportTicketController;
use App\Http\Controllers\Admin\SystemCheckController;
use App\Http\Controllers\Auth\AdminSessionController;
use App\Http\Controllers\Saas\AiAssistantController;
use App\Http\Controllers\Saas\BillingController;
use App\Http\Controllers\Saas\CustomDomainController;
use App\Http\Controllers\Saas\LicenseController;
use App\Http\Controllers\Saas\RegistrationController;
use App\Http\Controllers\Saas\SessionController;
use App\Http\Controllers\Saas\SupportTicketController as SaasSupportTicketController;
use App\Http\Controllers\Saas\WorkspaceController;
use App\Http\Controllers\Saas\WorkspaceProductController;
use Illuminate\Foundation\Auth\EmailVerificationRequest;
use Illuminate\Http\Request;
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
    Route::get('/ai-engagement', [AdminAiAssistantController::class, 'index'])->name('ai-engagement.index');
    Route::get('/customers', [ManagementController::class, 'customers'])->name('customers.index');
    Route::get('/customers/{customer}', [ManagementController::class, 'customer'])->whereNumber('customer')->name('customers.show');
    Route::get('/workspaces', [ManagementController::class, 'workspaces'])->name('workspaces.index');
    Route::get('/workspaces/{tenant:slug}', [ManagementController::class, 'workspace'])->name('workspaces.show');
    Route::get('/workspaces/{tenant:slug}/content', [ManagementController::class, 'tenantContent'])->name('workspaces.content');
    Route::get('/workspaces/{tenant:slug}/content/{product}/edit', [ManagementController::class, 'editTenantProduct'])->whereNumber('product')->name('workspaces.content.edit');
    Route::patch('/workspaces/{tenant:slug}/content/{product}', [ManagementController::class, 'updateTenantProduct'])->whereNumber('product')->name('workspaces.content.update');
    Route::get('/support', [AdminSupportTicketController::class, 'index'])->name('support.index');
    Route::get('/support/{ticket}', [AdminSupportTicketController::class, 'show'])->whereNumber('ticket')->name('support.show');
    Route::patch('/support/{ticket}', [AdminSupportTicketController::class, 'update'])->whereNumber('ticket')->name('support.update');
    Route::post('/support/{ticket}/reply', [AdminSupportTicketController::class, 'reply'])->whereNumber('ticket')->middleware('throttle:10,60')->name('support.reply');
    Route::get('/subscriptions', [ManagementController::class, 'subscriptions'])->name('subscriptions.index');
    Route::get('/payments', [ManagementController::class, 'payments'])->name('payments.index');
    Route::get('/invoices', [ManagementController::class, 'invoices'])->name('invoices.index');
    Route::patch('/commercial/plans/{plan}', [CommercialController::class, 'updatePlan'])->name('commercial.plans.update');
    Route::post('/commercial/licenses', [CommercialController::class, 'storeLicense'])->middleware('throttle:10,1')->name('commercial.licenses.store');
    Route::post('/commercial/licenses/{license}/revoke', [CommercialController::class, 'revokeLicense'])->middleware('throttle:5,1')->name('commercial.licenses.revoke');
    Route::resource('products', ProductController::class)->except(['index', 'show']);
    Route::patch('/orders/{order}', [OrderController::class, 'update'])->name('orders.update');
    Route::post('/orders/{order}/fulfill', [OrderController::class, 'fulfill'])->name('orders.fulfill');
    Route::patch('/inquiries/{inquiry}', [InquiryController::class, 'update'])->name('inquiries.update');
});

Route::middleware('guest')->group(function () {
    Route::get('/login', [SessionController::class, 'create'])->name('saas.login');
    Route::post('/login', [SessionController::class, 'store'])->middleware('throttle:5,1')->name('saas.login.store');
    Route::get('/register', [RegistrationController::class, 'create'])->name('saas.register');
    Route::post('/register', [RegistrationController::class, 'store'])->middleware('throttle:5,1')->name('saas.register.store');
});

Route::middleware('auth')->group(function () {
    Route::post('/logout', [SessionController::class, 'destroy'])->name('saas.logout');
    Route::get('/email/verify', fn () => view('saas.verify-email'))->name('verification.notice');
    Route::get('/email/verify/{id}/{hash}', function (EmailVerificationRequest $request) {
        $request->fulfill();

        return redirect()->route('saas.workspace.create')->with('success', 'Email verified successfully.');
    })->middleware(['signed', 'throttle:6,1'])->name('verification.verify');
    Route::post('/email/verification-notification', function (Request $request) {
        $request->user()->sendEmailVerificationNotification();

        return back()->with('success', 'A new verification link has been sent.');
    })->middleware('throttle:6,1')->name('verification.send');
});

Route::middleware(['auth', 'verified'])->group(function () {
    Route::get('/saas/workspaces/create', fn () => view('saas.workspaces.create'))->name('saas.workspace.create');
    Route::get('/licenses', [LicenseController::class, 'index'])->name('saas.licenses.index');
    Route::get('/support', [SaasSupportTicketController::class, 'index'])->name('saas.support.index');
    Route::post('/support', [SaasSupportTicketController::class, 'store'])->middleware('throttle:5,60')->name('saas.support.store');
    Route::get('/support/{ticket}', [SaasSupportTicketController::class, 'show'])->whereNumber('ticket')->name('saas.support.show');
    Route::post('/support/{ticket}/reply', [SaasSupportTicketController::class, 'reply'])->whereNumber('ticket')->middleware('throttle:10,60')->name('saas.support.reply');
    Route::post('/licenses/{license}/renew', [LicenseController::class, 'renew'])->middleware('throttle:3,1')->name('saas.licenses.renew');
    Route::post('/licenses/{license}/activations/{activation}/deactivate', [LicenseController::class, 'deactivate'])->middleware('throttle:10,1')->name('saas.licenses.activations.deactivate');
    Route::post('/saas/workspaces', [WorkspaceController::class, 'store'])->middleware('throttle:5,1')->name('saas.workspace.store');
    Route::get('/workspace/{tenant:slug}', [WorkspaceController::class, 'show'])->name('saas.workspace.show');
    Route::get('/workspace/{tenant:slug}/domain', [CustomDomainController::class, 'index'])->name('saas.workspace.domain.index');
    Route::post('/workspace/{tenant:slug}/domain', [CustomDomainController::class, 'store'])->middleware('throttle:5,60')->name('saas.workspace.domain.store');
    Route::post('/workspace/{tenant:slug}/domain/verify', [CustomDomainController::class, 'verify'])->middleware('throttle:5,60')->name('saas.workspace.domain.verify');
    Route::get('/workspace/{tenant:slug}/billing', [BillingController::class, 'index'])->name('saas.workspace.billing');
    Route::post('/workspace/{tenant:slug}/billing/cancel', [BillingController::class, 'cancel'])->middleware('throttle:3,60')->name('saas.workspace.billing.cancel');
    Route::get('/workspace/{tenant:slug}/billing/invoices/{invoice}', [BillingController::class, 'showInvoice'])->whereNumber('invoice')->name('saas.workspace.billing.invoices.show');
    Route::post('/workspace/{tenant:slug}/billing/invoices/{invoice}/pay', [BillingController::class, 'payInvoice'])->whereNumber('invoice')->middleware('throttle:5,1')->name('saas.workspace.billing.invoices.pay');
    Route::post('/workspace/{tenant:slug}/billing/checkout/{plan}', [BillingController::class, 'checkout'])->middleware('throttle:5,1')->name('saas.workspace.billing.checkout');

    Route::get('/workspace/{tenant:slug}/products', [WorkspaceProductController::class, 'index'])->name('saas.workspace.products.index');
    Route::get('/workspace/{tenant:slug}/products/create', [WorkspaceProductController::class, 'create'])->name('saas.workspace.products.create');
    Route::post('/workspace/{tenant:slug}/products', [WorkspaceProductController::class, 'store'])->name('saas.workspace.products.store');
    Route::get('/workspace/{tenant:slug}/products/{productSlug}/edit', [WorkspaceProductController::class, 'edit'])->name('saas.workspace.products.edit');
    Route::put('/workspace/{tenant:slug}/products/{productSlug}', [WorkspaceProductController::class, 'update'])->name('saas.workspace.products.update');
    Route::delete('/workspace/{tenant:slug}/products/{productSlug}', [WorkspaceProductController::class, 'destroy'])->name('saas.workspace.products.destroy');
    Route::get('/workspace/{tenant:slug}/ai', [AiAssistantController::class, 'index'])->name('saas.workspace.ai.index');
    Route::post('/workspace/{tenant:slug}/ai/channels', [AiAssistantController::class, 'storeChannel'])->middleware('throttle:10,60')->name('saas.workspace.ai.channels.store');
    Route::post('/workspace/{tenant:slug}/ai/knowledge', [AiAssistantController::class, 'storeKnowledge'])->name('saas.workspace.ai.knowledge.store');
    Route::delete('/workspace/{tenant:slug}/ai/knowledge/{knowledge}', [AiAssistantController::class, 'deleteKnowledge'])->whereNumber('knowledge')->name('saas.workspace.ai.knowledge.delete');
    Route::post('/workspace/{tenant:slug}/ai/followups', [AiAssistantController::class, 'storeFollowUpRule'])->name('saas.workspace.ai.followups.store');
    Route::get('/workspace/{tenant:slug}/ai/conversations/{conversation}', [AiAssistantController::class, 'showConversation'])->whereNumber('conversation')->name('saas.workspace.ai.conversations.show');
    Route::post('/workspace/{tenant:slug}/ai/conversations/{conversation}/reply', [AiAssistantController::class, 'reply'])->whereNumber('conversation')->middleware('throttle:20,60')->name('saas.workspace.ai.conversations.reply');
    Route::post('/workspace/{tenant:slug}/ai/conversations/{conversation}/messages/{message}/send', [AiAssistantController::class, 'sendMessage'])->whereNumber('conversation')->whereNumber('message')->middleware('throttle:10,60')->name('saas.workspace.ai.conversations.messages.send');
});
