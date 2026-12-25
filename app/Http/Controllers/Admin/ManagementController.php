<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\CommercialCustomer;
use App\Models\CommercialInvoice;
use App\Models\CommercialPayment;
use App\Models\CommercialSubscription;
use App\Models\CommercialTenant;
use App\Models\CommercialTenantContentEvent;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Arr;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\Rule;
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
            'events' => CommercialTenantContentEvent::query()
                ->where('tenant_id', $tenant->id)
                ->with(['actor', 'product'])
                ->latest('id')
                ->limit(10)
                ->get(),
        ]);
    }

    public function editTenantProduct(CommercialTenant $tenant, int $product): View
    {
        $product = Product::query()
            ->withoutGlobalScope('commercial_tenant')
            ->where('tenant_id', $tenant->id)
            ->whereKey($product)
            ->firstOrFail();

        return view('admin.management.tenant-product-edit', [
            'workspace' => $tenant,
            'product' => $product,
        ]);
    }

    public function updateTenantProduct(Request $request, CommercialTenant $tenant, int $product): RedirectResponse
    {
        Product::query()
            ->withoutGlobalScope('commercial_tenant')
            ->where('tenant_id', $tenant->id)
            ->whereKey($product)
            ->firstOrFail();

        $data = $request->validate([
            'name' => ['required', 'string', 'min:3', 'max:180'],
            'slug' => ['required', 'alpha_dash', 'max:180', 'unique:cms_addon_products,slug,'.$product],
            'type' => ['required', Rule::in(['software', 'service'])],
            'summary' => ['required', 'string', 'min:5', 'max:2000'],
            'description' => ['nullable', 'string', 'max:30000'],
            'price' => ['required', 'numeric', 'min:0', 'max:999999999'],
            'is_active' => ['required', 'boolean'],
        ]);

        DB::transaction(function () use ($request, $tenant, $product, $data): void {
            $record = Product::query()
                ->withoutGlobalScope('commercial_tenant')
                ->where('tenant_id', $tenant->id)
                ->whereKey($product)
                ->lockForUpdate()
                ->firstOrFail();

            $fields = ['name', 'slug', 'type', 'summary', 'description', 'price', 'is_active'];
            $before = Arr::only($record->getAttributes(), $fields);
            $record->fill($data)->save();
            $after = Arr::only($record->getAttributes(), $fields);

            CommercialTenantContentEvent::query()->create([
                'tenant_id' => $tenant->id,
                'product_id' => $record->id,
                'actor_user_id' => $request->user()->id,
                'action' => 'product_updated',
                'before_values' => $before,
                'after_values' => $after,
            ]);
        });

        return redirect()->route('admin.workspaces.content', $tenant)->with('success', 'Tenant product updated and audit event recorded.');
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
