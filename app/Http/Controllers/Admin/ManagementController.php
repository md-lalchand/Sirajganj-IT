<?php

namespace App\\Http\\Controllers\\Admin;

use App\\Http\\Controllers\\Controller;
use App\\Models\\CommercialCustomer;
use App\\Models\\CommercialInvoice;
use App\\Models\\CommercialPayment;
use App\\Models\\CommercialTenant;
use Illuminate\\Http\\Request;
use Illuminate\\View\\View;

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
