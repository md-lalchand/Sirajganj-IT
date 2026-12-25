<?php

namespace App\Http\Controllers\Saas;

use App\Http\Controllers\Controller;
use App\Models\CommercialCustomer;
use App\Models\CommercialLicense;
use App\Models\CommercialLicenseActivation;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\View\View;

class LicenseController extends Controller
{
    public function index(Request $request): View
    {
        abort_unless(config('commercial.saas.enabled'), 404);

        $customer = $this->customerFor($request);

        return view('saas.licenses.index', [
            'licenses' => $customer
                ? $customer->licenses()->with(['plan', 'activations' => fn ($query) => $query->latest('activated_at')])->latest()->get()
                : collect(),
        ]);
    }

    public function deactivate(Request $request, CommercialLicense $license, CommercialLicenseActivation $activation): RedirectResponse
    {
        abort_unless(config('commercial.saas.enabled'), 404);

        $user = $request->user();
        $customer = $this->customerFor($request);

        abort_unless($customer && $license->customer_id === $customer->id, 404);
        abort_unless($activation->license_id === $license->id, 404);

        DB::transaction(function () use ($license, $activation, $user): void {
            $locked = CommercialLicenseActivation::query()
                ->whereKey($activation->id)
                ->where('license_id', $license->id)
                ->lockForUpdate()
                ->firstOrFail();

            if ($locked->deactivated_at === null) {
                $locked->forceFill(['deactivated_at' => now()])->save();
                $license->events()->create([
                    'actor_user_id' => $user->id,
                    'action' => 'customer_deactivated',
                    'reason' => 'Customer deactivated an installation from the license portal.',
                    'metadata' => ['activation_id' => $locked->id, 'domain' => $locked->domain],
                ]);
            }
        });

        return back()->with('success', 'Installation deactivated. Its activation slot is now available.');
    }

    private function customerFor(Request $request): ?CommercialCustomer
    {
        $user = $request->user();
        $customer = CommercialCustomer::query()->where('user_id', $user->id)->first();

        if (! $customer) {
            $customer = CommercialCustomer::query()
                ->whereNull('user_id')
                ->where('email', strtolower($user->email))
                ->first();

            if ($customer) {
                $customer->forceFill(['user_id' => $user->id])->save();
            }
        }

        return $customer;
    }
}
