@extends('saas.layouts.workspace')

@section('title', 'Subscription & billing')

@section('content')
<div class="intro"><h1>Subscription & billing</h1><p>Review your current plan, choose an available plan and view invoices.</p></div>
<section class="panel">
    <div style="display:flex;align-items:center;justify-content:space-between;gap:12px;flex-wrap:wrap"><h2>Current subscription</h2><span class="badge">{{ ucfirst($subscription?->status ?? 'Not configured') }}</span></div>
    <div class="grid">
        <div><small class="muted">Workspace</small><p><strong>{{ $tenant->name }}</strong></p></div>
        <div><small class="muted">Plan</small><p><strong>{{ $subscription?->plan?->name ?? $tenant->plan?->name ?? 'Trial' }}</strong></p></div>
        <div><small class="muted">Period ends</small><p><strong>{{ $subscription?->current_period_ends_at?->toDayDateTimeString() ?? ($tenant->trial_ends_at?->toDayDateTimeString() ?? 'Not set') }}</strong></p></div>
    </div>
</section>
<h2>Available plans</h2>
@if(!$gatewayReady)<div class="notice error">Online checkout is unavailable until SSLCommerz sandbox/live credentials are configured by the platform operator.</div>@endif
<div class="plan-grid">
    @forelse($plans as $plan)
        <article class="plan">
            <span class="badge">{{ ucfirst(str_replace('_', ' ', $plan->deployment_type)) }}</span>
            <h3 style="margin-top:12px">{{ $plan->name }}</h3>
            <div class="price">৳{{ number_format((float)$plan->price,2) }} <small style="font-size:12px;font-weight:500;color:#748178">/ {{ $plan->billing_cycle }}</small></div>
            <ul style="padding-left:18px;color:#64736b;font-size:13px;line-height:1.9">@foreach($plan->features ?? [] as $feature)<li>{{ str($feature)->replace('_',' ')->title() }}</li>@endforeach</ul>
            <form method="POST" action="{{ route('saas.workspace.billing.checkout', [$tenant, $plan]) }}">
                @csrf
                <label class="field">Billing phone<input required name="phone" type="tel" pattern="\\+?[0-9]{10,15}" value="{{ old('phone') }}" placeholder="01XXXXXXXXX" autocomplete="tel"></label>
                <button class="primary" type="submit" @disabled(!$gatewayReady || (float)$plan->price <= 0) style="width:100%;opacity:{{ (!$gatewayReady || (float)$plan->price <= 0) ? '.45' : '1' }}">Continue to secure checkout</button>
            </form>
        </article>
    @empty
        <p class="muted">No paid SaaS plans are currently available.</p>
    @endforelse
</div>
<section class="panel">
    <h2>Invoices & payment history</h2>
    <div class="table-wrap"><table>
        <thead><tr><th>Invoice</th><th>Amount</th><th>Status</th><th>Due date</th><th>Paid date</th></tr></thead>
        <tbody>
        @forelse($invoices as $invoice)
            <tr><td><strong>{{ $invoice->invoice_number }}</strong></td><td>{{ $invoice->currency }} {{ number_format((float)$invoice->amount,2) }}</td><td><span class="badge {{ $invoice->status === 'paid' ? '' : 'warning' }}">{{ ucfirst($invoice->status) }}</span></td><td>{{ $invoice->due_at?->toDateString() ?? '—' }}</td><td>{{ $invoice->paid_at?->toDateString() ?? '—' }}</td></tr>
        @empty
            <tr><td colspan="5" class="muted">No invoices yet.</td></tr>
        @endforelse
        </tbody>
    </table></div>
    <div style="margin-top:16px">{{ $invoices->links() }}</div>
</section>
@endsection
