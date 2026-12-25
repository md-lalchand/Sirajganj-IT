<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\CommercialCustomer;
use App\Models\CommercialInvoice;
use App\Models\CommercialPayment;
use App\Models\CommercialSubscription;
use App\Models\CommercialTenant;
use Illuminate\Http\Request;
use Illuminate\View\View;
use Sirajganj\CmsAddons\Models\Product;

class ManagementController extends Controller
{
    public function customers(Request $request): View
    {
        $search = trim((string) $request->query('q', ''));

        $customers = CommercialCustomer::query()
            ->withCount(['licenses', 'subscriptions'])
            ->when($search !== '', fn ($query) => $query->where(function ($query) use ($search) {
                $query->where('name', 'like', "%{$search}%")
                    ->orWhere('email', 'like', "%{$search}%")
                    ->orWhere('company', 'like', "%{$search}%");
            }))
            ->latest('id')
            ->paginate(25)
            ->withQueryString();

        return view('admin.management.customers', compact('customers', 'search'));
    }

    public function customer(CommercialCustomer $customer): View
    {
        $customer->load([
            'user',
            'licenses.plan',
            'subscriptions.plan',
            'subscriptions.tenant',
            'subscriptions.invoices.payments',
        ]);

        return view('admin.management.customer', compact('customer'));
    }

    public function workspaces(Request $request): View
    {
        $search = trim((string) $request->query('q', ''));

        $workspaces = CommercialTenant::query()
            ->with(['owner', 'plan'])
            ->withCount(['members', 'subscriptions'])
            ->when($search !== '', fn ($query) => $query->where(function ($query) use ($search) {
                $query->where('name', 'like', "%{$search}%")
                    ->orWhere('slug', 'like', "%{$search}%")
                    ->orWhere('custom_domain', 'like', "%{$search}%");
            }))
            ->latest('id')
            ->paginate(25)
            ->withQueryString();

        return view('admin.management.workspaces', compact('workspaces', 'search'));
    }

    public function workspace(CommercialTenant $tenant): View
    {
        $tenant->load([
            'owner',
            'plan',
            'members',
            'subscriptions.customer',
            'subscriptions.plan',
            'subscriptions.invoices.payments',
        ]);

        return view('admin.management.workspace', ['workspace' => $tenant]);
    }

    public function tenantContent(Request $request, CommercialTenant $tenant): View
    {
        $search = trim((string) $request->query('q', ''));

        $products = Product::query()
            ->withoutGlobalScope('commercial_tenant')
            ->where('tenant_id', $tenant->id)
            ->when($search !== '', fn ($query) => $query->where(function ($query) use ($search) {
                $query->where('name', 'like', "%{$search}%")
                    ->orWhere('slug', 'like', "%{$search}%")
                    ->orWhere('type', 'like', "%{$search}%");
            }))
            ->latest('id')
            ->paginate(25)
            ->withQueryString();

        return view('admin.management.tenant-content', [
            'workspace' => $tenant,
            'products' => $products,
            'search' => $search,
            'productCount' => Product::query()->withoutGlobalScope('commercial_tenant')->where('tenant_id', $tenant->id)->count(),
        ]);
    }

    public function subscriptions(Request $request): View
    {
        $status = (string) $request->query('status', '');
        $allowedStatuses = ['trialing', 'pending', 'active', 'past_due', 'cancelled', 'expired'];
        abort_if($status !== '' && ! in_array($status, $allowedStatuses, true), 422);

        $subscriptions = CommercialSubscription::query()
            ->with(['customer', 'plan', 'tenant'])
            ->when($status !== '', fn ($query) => $query->where('status', $status))
            ->when($request->boolean('renewing'), fn ($query) => $query
                ->whereIn('status', ['active', 'trialing'])
                ->whereNotNull('current_period_ends_at')
                ->whereBetween('current_period_ends_at', [now(), now()->addDays(30)]))
            ->latest('id')
            ->paginate(25)
            ->withQueryString();

        $summary = [
            'active' => CommercialSubscription::query()->where('status', 'active')->count(),
            'trialing' => CommercialSubscription::query()->where('status', 'trialing')->count(),
            'pending' => CommercialSubscription::query()->where('status', 'pending')->count(),
            'past_due' => CommercialSubscription::query()->where('status', 'past_due')->count(),
            'renewing' => CommercialSubscription::query()
                ->whereIn('status', ['active', 'trialing'])
                ->whereNotNull('current_period_ends_at')
                ->whereBetween('current_period_ends_at', [now(), now()->addDays(30)])
                ->count(),
        ];

        return view('admin.management.subscriptions', compact('subscriptions', 'summary', 'status'));
    }

    public function payments(Request $request): View
    {
        $search = trim((string) $request->query('q', ''));

        $payments = CommercialPayment::query()
            ->with(['invoice.customer', 'invoice.subscription.tenant'])
            ->when($search !== '', fn ($query) => $query->where(function ($query) use ($search) {
                $query->where('transaction_id', 'like', "%{$search}%")
                    ->orWhere('validation_id', 'like', "%{$search}%")
                    ->orWhere('gateway', 'like', "%{$search}%");
            }))
            ->latest('id')
            ->paginate(25)
            ->withQueryString();

        return view('admin.management.payments', compact('payments', 'search'));
    }

    public function invoices(Request $request): View
    {
        $search = trim((string) $request->query('q', ''));

        $invoices = CommercialInvoice::query()
            ->with(['customer', 'subscription.tenant', 'payments'])
            ->when($search !== '', fn ($query) => $query->where(function ($query) use ($search) {
                $query->where('invoice_number', 'like', "%{$search}%")
                    ->orWhereHas('customer', fn ($customer) => $customer->where('name', 'like', "%{$search}%")->orWhere('email', 'like', "%{$search}%"));
            }))
            ->latest('id')
            ->paginate(25)
            ->withQueryString();

        return view('admin.management.invoices', compact('invoices', 'search'));
    }
}
