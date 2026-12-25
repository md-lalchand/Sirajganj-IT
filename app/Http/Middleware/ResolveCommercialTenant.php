<?php

namespace App\Http\Middleware;

use App\Models\CommercialTenant;
use Closure;
use Illuminate\Http\Request;
use Sirajganj\CmsAddons\Support\TenantContext;
use Symfony\Component\HttpFoundation\Response;

class ResolveCommercialTenant
{
    public function __construct(private readonly TenantContext $context) {}

    public function handle(Request $request, Closure $next): Response
    {
        $tenant = CommercialTenant::query()->where('custom_domain', strtolower($request->getHost()))->whereNotNull('custom_domain_verified_at')->first();

        if (! $tenant && $request->segment(1) === 'workspace' && filled($request->segment(2))) {
            $tenant = CommercialTenant::query()->where('slug', $request->segment(2))->first();
        }

        if (! $tenant && filled(config('commercial.saas.root_domain'))) {
            $root = strtolower((string) config('commercial.saas.root_domain'));
            $host = strtolower($request->getHost());
            if (str_ends_with($host, '.'.$root)) {
                $slug = substr($host, 0, -strlen('.'.$root));
                if (! str_contains($slug, '.')) {
                    $tenant = CommercialTenant::query()->where('slug', $slug)->first();
                }
            }
        }

        if ($tenant && ! config('commercial.saas.enabled')) {
            abort(404);
        }

        if ($tenant && ! in_array($tenant->status, ['trial', 'active'], true)) {
            abort(402, 'This SaaS workspace is not currently active.');
        }

        $isBillingPath = $request->is('workspace/*/billing') || $request->is('workspace/*/billing/*');
        if ($tenant?->status === 'trial' && $tenant->trial_ends_at?->isPast() && ! $isBillingPath) {
            abort(402, 'This SaaS workspace trial has expired.');
        }

        $this->context->set($tenant?->id);

        return $next($request);
    }
}
