@extends('admin.layout')

@section('content')
<div class="space-y-6">
    <section class="rounded-xl border border-slate-200 bg-white p-6">
        <h2 class="text-xl font-semibold">Commercial plan pricing</h2>
        <p class="mt-1 text-sm text-slate-600">Set the real selling price before enabling checkout. A zero price keeps the plan unavailable for payment.</p>
        <div class="mt-4 space-y-3">
            @foreach($allPlans as $plan)
                <form method="POST" action="{{ route('admin.commercial.plans.update', $plan) }}" class="grid items-end gap-3 rounded-lg border border-slate-100 p-3 md:grid-cols-[1fr_160px_120px_100px]">
                    @csrf @method('PATCH')
                    <div><strong>{{ $plan->name }}</strong><p class="text-xs text-slate-500">{{ str($plan->deployment_type)->replace('_', ' ')->title() }} · {{ $plan->billing_cycle }} · {{ $plan->currency }}</p></div>
                    <label class="grid gap-1 text-sm">Price ({{ $plan->currency }})<input type="number" name="price" min="0" max="999999999" step="0.01" required value="{{ $plan->price }}" class="rounded-lg border-slate-300"></label>
                    <label class="flex items-center gap-2 text-sm"><input type="checkbox" name="is_active" value="1" @checked($plan->is_active)> Active</label>
                    <button class="rounded-lg bg-slate-900 px-4 py-2 text-sm font-medium text-white">Save</button>
                </form>
            @endforeach
        </div>
    </section>

    <section class="rounded-xl border border-slate-200 bg-white p-6">
        <h2 class="text-xl font-semibold">Issue self-hosted license</h2>
        <p class="mt-1 text-sm text-slate-600">The license key is shown only once after creation. Store it securely before leaving this page.</p>
        @if(session('issued_license_key'))
            <div class="mt-4 rounded-lg bg-emerald-50 p-4">
                <p class="text-sm font-medium text-emerald-800">New license key — copy it now</p>
                <code class="mt-2 block break-all text-lg">{{ session('issued_license_key') }}</code>
            </div>
        @endif
        <form method="POST" action="{{ route('admin.commercial.licenses.store') }}" class="mt-5 grid gap-4 md:grid-cols-2">
            @csrf
            <label class="grid gap-1 text-sm">Customer name<input required name="customer_name" value="{{ old('customer_name') }}" class="rounded-lg border-slate-300"></label>
            <label class="grid gap-1 text-sm">Customer email<input required type="email" name="customer_email" value="{{ old('customer_email') }}" class="rounded-lg border-slate-300"></label>
            <label class="grid gap-1 text-sm">Phone<input name="customer_phone" value="{{ old('customer_phone') }}" class="rounded-lg border-slate-300"></label>
            <label class="grid gap-1 text-sm">Company<input name="company" value="{{ old('company') }}" class="rounded-lg border-slate-300"></label>
            <label class="grid gap-1 text-sm">License plan<select required name="plan_id" class="rounded-lg border-slate-300">@foreach($plans as $plan)<option value="{{ $plan->id }}">{{ $plan->name }} · {{ $plan->billing_cycle }} · {{ $plan->currency }} {{ number_format((float) $plan->price, 2) }}</option>@endforeach</select></label>
            <label class="grid gap-1 text-sm">Bind domain (optional)<input name="licensed_domain" placeholder="example.com" value="{{ old('licensed_domain') }}" class="rounded-lg border-slate-300"></label>
            <label class="grid gap-1 text-sm">Expiry (optional)<input type="date" name="expires_at" value="{{ old('expires_at') }}" class="rounded-lg border-slate-300"></label>
            <div class="flex items-end"><button class="rounded-lg bg-slate-900 px-5 py-3 font-medium text-white">Create license</button></div>
        </form>
        @if($errors->any())<ul class="mt-4 list-disc pl-5 text-sm text-red-700">@foreach($errors->all() as $error)<li>{{ $error }}</li>@endforeach</ul>@endif
    </section>

    <section class="rounded-xl border border-slate-200 bg-white p-6">
        <h2 class="text-xl font-semibold">Issued licenses</h2>
        <div class="mt-4 overflow-x-auto">
            <table class="min-w-full text-left text-sm">
                <thead><tr class="border-b text-slate-500"><th class="p-2">Key</th><th class="p-2">Customer</th><th class="p-2">Plan</th><th class="p-2">Domain</th><th class="p-2">Status</th><th class="p-2">Activations</th><th class="p-2">Expires</th><th class="p-2">Action</th></tr></thead>
                <tbody>
                @forelse($licenses as $license)
                    <tr class="border-b border-slate-100">
                        <td class="p-2 font-mono">{{ $license->key_prefix }}••••</td>
                        <td class="p-2">{{ $license->customer->name }}<br><span class="text-slate-500">{{ $license->customer->email }}</span></td>
                        <td class="p-2">{{ $license->plan->name }}</td>
                        <td class="p-2">{{ $license->licensed_domain ?? 'First activation' }}</td>
                        <td class="p-2">{{ ucfirst($license->status) }}</td>
                        <td class="p-2">{{ $license->activations->whereNull('deactivated_at')->count() }} / {{ $license->max_activations }}</td>
                        <td class="p-2">{{ $license->expires_at?->toDateString() ?? 'Lifetime' }}</td><td class="p-2">@if($license->status === 'active')<form method="POST" action="{{ route('admin.commercial.licenses.revoke', $license) }}" onsubmit="return confirm('Revoke this license and deactivate every active installation?')">@csrf<input required minlength="10" maxlength="500" name="reason" placeholder="Reason for revocation" class="w-48 rounded border p-1"><button class="ml-1 rounded bg-red-700 px-2 py-1 text-white">Revoke</button></form>@else — @endif</td>
                    </tr>
                @empty
                    <tr><td colspan="8" class="p-4 text-slate-500">No licenses issued yet.</td></tr>
                @endforelse
                </tbody>
            </table>
        </div>
        <div class="mt-4">{{ $licenses->links() }}</div>
    </section>
</div>
@endsection
