<?php

namespace App\Http\Controllers\Saas;

use App\Http\Controllers\Controller;
use App\Models\CommercialCustomer;
use App\Models\CommercialPlan;
use App\Models\CommercialSubscription;
use App\Models\CommercialTenant;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;
use Illuminate\View\View;

class WorkspaceController extends Controller
{
    public function store(Request $request): RedirectResponse
    {
        abort_unless(config('commercial.saas.enabled'), 404);
        $data = $request->validate([
            'name' => ['required', 'string', 'min:2', 'max:120'],
            'slug' => ['required', 'string', 'min:3', 'max:48', 'alpha_dash', 'unique:commercial_tenants,slug'],
        ]);

        $plan = CommercialPlan::query()->where('slug', 'saas-starter')->where('is_active', true)->firstOrFail();
        $user = $request->user();
        $workspaceLimit = (int) data_get($plan->limits, 'workspaces', 1);
        if (CommercialTenant::query()->where('owner_id', $user->id)->count() >= $workspaceLimit) {
            return back()->withErrors(['name' => 'Your current plan has reached its workspace limit. Upgrade your plan to add another workspace.'])->withInput();
        }

        $tenant = DB::transaction(function () use ($user, $plan, $data): CommercialTenant {
            $customer = CommercialCustomer::query()->firstOrNew(['email' => strtolower($user->email)]);
            $customer->fill(['user_id' => $user->id, 'name' => $user->name])->save();

            $tenant = CommercialTenant::query()->create([
                'owner_id' => $user->id,
                'plan_id' => $plan->id,
                'name' => $data['name'],
                'slug' => Str::lower($data['slug']),
                'status' => 'trial',
                'trial_ends_at' => now()->addDays($plan->trial_days ?: config('commercial.saas.default_trial_days')),
            ]);
            $tenant->members()->attach($user->id, ['role' => 'owner']);
            CommercialSubscription::query()->create([
                'customer_id' => $customer->id,
                'plan_id' => $plan->id,
                'tenant_id' => $tenant->id,
                'status' => 'trialing',
                'trial_ends_at' => $tenant->trial_ends_at,
                'current_period_starts_at' => now(),
                'current_period_ends_at' => $tenant->trial_ends_at,
            ]);

            return $tenant;
        });

        return redirect()->route('saas.workspace.show', $tenant)->with('success', 'Your SaaS workspace is ready.');
    }

    public function show(Request $request, CommercialTenant $tenant): View
    {
        abort_unless(config('commercial.saas.enabled'), 404);
        abort_unless($tenant->members()->whereKey($request->user()->id)->exists(), 403);

        return view('saas.workspace', [
            'tenant' => $tenant->load('plan'),
            'subscription' => $tenant->subscriptions()->latest()->first(),
        ]);
    }
}
