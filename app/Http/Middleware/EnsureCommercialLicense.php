<?php

namespace App\Http\Middleware;

use App\Support\Commercial\LicenseClient;
use Closure;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\Response;

class EnsureCommercialLicense
{
    public function __construct(private readonly LicenseClient $licenses) {}

    public function handle(Request $request, Closure $next): Response
    {
        if ($request->routeIs('commercial.api.licenses.activate', 'commercial.api.licenses.deactivate')) {
            return $next($request);
        }

        if (! config('commercial.license.enforced', false)) {
            return $next($request);
        }

        abort_unless($this->licenses->current(), 402, 'A valid Sirajganj-IT commercial license is required. Activate or renew the installation license.');

        return $next($request);
    }
}
