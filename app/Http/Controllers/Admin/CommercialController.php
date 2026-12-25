<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\CommercialCustomer;
use App\Models\CommercialLicense;
use App\Models\CommercialPlan;
use App\Support\Commercial\LicenseService;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\View\View;

class CommercialController extends Controller
{
    public function index(): View
    {
        return view('admin.commercial.index', [
            'plans' => CommercialPlan::query()->whereIn('deployment_type', ['self_hosted', 'both'])->where('is_active', true)->orderBy('price')->get(),
            'licenses' => CommercialLicense::query()->with(['customer', 'plan', 'activations'])->latest()->paginate(20),
            'allPlans' => CommercialPlan::query()->orderBy('deployment_type')->orderBy('price')->get(),
        ]);
    }

    public function updatePlan(Request $request, CommercialPlan $plan): RedirectResponse
    {
        $data = $request->validate([
            'price' => ['required', 'numeric', 'min:0', 'max:999999999'],
            'is_active' => ['nullable', 'boolean'],
        ]);

        $plan->update([
            'price' => $data['price'],
            'is_active' => $request->boolean('is_active'),
        ]);

        return back()->with('success', 'Commercial plan pricing updated.');
    }

    public function revokeLicense(Request $request, CommercialLicense $license, LicenseService $licenses): RedirectResponse
    {
        $data = $request->validate([
            'reason' => ['required', 'string', 'min:10', 'max:500'],
        ]);

        try {
            $licenses->revoke($license, (int) $request->user()->id, $data['reason']);
        } catch (\\RuntimeException $exception) {
            return back()->withErrors(['reason' => $exception->getMessage()]);
        }

        return back()->with('success', 'License revoked and all active installations deactivated.');
    }

    public function storeLicense(Request $request, LicenseService $licenses): RedirectResponse
    {
        if (! filled(config('commercial.license.private_key'))) {
            return back()->withErrors(['plan_id' => 'Configure the central RSA license signing private key before issuing customer licenses.'])->withInput();
        }

        $data = $request->validate([
            'customer_name' => ['required', 'string', 'max:120'],
            'customer_email' => ['required', 'email', 'max:255'],
            'customer_phone' => ['nullable', 'string', 'max:40'],
            'company' => ['nullable', 'string', 'max:160'],
            'plan_id' => ['required', 'integer', 'exists:commercial_plans,id'],
            'licensed_domain' => ['nullable', 'string', 'max:253', 'regex:/^(?=.{1,253}$)(?:[a-z0-9](?:[a-z0-9-]{0,61}[a-z0-9])?\\.)+[a-z]{2,63}$/i'],
            'expires_at' => ['nullable', 'date', 'after:today'],
        ]);

        $plan = CommercialPlan::query()
            ->whereIn('deployment_type', ['self_hosted', 'both'])
            ->where('is_active', true)
            ->findOrFail($data['plan_id']);

        $customer = CommercialCustomer::query()->firstOrCreate(
            ['email' => strtolower($data['customer_email'])],
            [
                'name' => $data['customer_name'],
                'phone' => $data['customer_phone'] ?? null,
                'company' => $data['company'] ?? null,
            ],
        );

        $issued = $licenses->issue(
            $customer,
            $plan,
            $data['licensed_domain'] ?? null,
            isset($data['expires_at'])
                ? new \DateTimeImmutable($data['expires_at'])
                : ($plan->billing_cycle === 'yearly' ? now()->addYear() : null),
        );

        return redirect()->route('admin.commercial.index')
            ->with('issued_license_key', $issued['license_key'])
            ->with('success', 'License created. Copy the key now; it is stored only as a one-way hash.');
    }
}
