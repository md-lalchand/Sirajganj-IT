<?php

namespace App\Http\Controllers\Saas;

use App\Http\Controllers\Controller;
use App\Models\CommercialTenant;
use App\Support\Commercial\CustomDomainVerificationService;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Str;
use Illuminate\View\View;

class CustomDomainController extends Controller
{
    public function index(Request $request, CommercialTenant $tenant): View
    {
        $this->authorizeOwner($request, $tenant);

        return view('saas.domain.index', ['tenant' => $tenant]);
    }

    public function store(Request $request, CommercialTenant $tenant): RedirectResponse
    {
        $this->authorizeOwner($request, $tenant);

        $data = $request->validate([
            'custom_domain' => ['required', 'string', 'max:253', 'regex:/^(?=.{1,253}$)(?:[a-z0-9](?:[a-z0-9-]{0,61}[a-z0-9])?\\.)+[a-z]{2,63}$/i', 'unique:commercial_tenants,custom_domain,'.$tenant->id],
        ]);

        $domain = strtolower(rtrim($data['custom_domain'], '.'));
        if (filter_var($domain, FILTER_VALIDATE_IP)) {
            return back()->withErrors(['custom_domain' => 'Enter a public DNS hostname, not an IP address.'])->withInput();
        }

        $root = strtolower(trim((string) config('commercial.saas.root_domain')));
        if ($root !== '' && ($domain === $root || str_ends_with($domain, '.'.$root))) {
            return back()->withErrors(['custom_domain' => 'Use a domain outside the platform root domain.'])->withInput();
        }

        if ($tenant->custom_domain === $domain && $tenant->custom_domain_verified_at) {
            return back()->with('success', 'This custom domain is already verified.');
        }

        if (
            $tenant->custom_domain === $domain
            && $tenant->custom_domain_verification_token
            && $tenant->custom_domain_verification_expires_at?->isFuture()
        ) {
            return back()->with('success', 'This domain already has a valid verification challenge. Continue with the displayed DNS record.');
        }

        $tenant->forceFill([
            'custom_domain' => $domain,
            'custom_domain_verification_token' => Str::random(48),
            'custom_domain_verification_expires_at' => now()->addHours(48),
            'custom_domain_verified_at' => null,
        ])->save();

        return back()->with('success', 'Domain saved. Add the DNS TXT record shown below, then verify ownership.');
    }

    public function verify(Request $request, CommercialTenant $tenant, CustomDomainVerificationService $verification): RedirectResponse
    {
        $this->authorizeOwner($request, $tenant);

        if (! $verification->verify($tenant)) {
            return back()->withErrors(['custom_domain' => 'The DNS TXT proof was not found or has expired. Check the record and try again.']);
        }

        $tenant->forceFill(['custom_domain_verified_at' => now()])->save();

        return back()->with('success', 'Domain ownership verified. TLS certificate provisioning must still be completed by your hosting provider.');
    }

    private function authorizeOwner(Request $request, CommercialTenant $tenant): void
    {
        abort_unless(config('commercial.saas.enabled'), 404);
        abort_unless($tenant->members()->whereKey($request->user()->id)->wherePivotIn('role', ['owner', 'admin'])->exists(), 403);
        $tenant->loadMissing('plan');
        abort_unless(in_array('custom_domain', $tenant->plan?->features ?? [], true), 403);
    }
}
