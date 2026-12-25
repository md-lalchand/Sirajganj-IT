@extends('admin.layout')
@section('title', 'Customer Details')
@section('content')
<div class="page-intro"><div><p><a href="{{ route('admin.customers.index') }}">Customers</a> / Customer details</p><h1>{{ $customer->name }}</h1><p>{{ $customer->email }} · {{ $customer->company ?: 'Individual customer' }}</p></div></div>
<section class="section"><div class="grid">
<div><span class="small">Phone</span><p>{{ $customer->phone ?: 'Not provided' }}</p></div>
<div><span class="small">Linked user account</span><p>{{ $customer->user?->email ?: 'No linked login' }}</p></div>
<div><span class="small">Self-hosted licenses</span><p>{{ $customer->licenses->count() }}</p></div>
<div><span class="small">SaaS subscriptions</span><p>{{ $customer->subscriptions->count() }}</p></div>
</div></section>
<section class="section"><h2>Self-hosted licenses</h2><table><thead><tr><th>Plan</th><th>Domain</th><th>Status</th><th>Expires</th></tr></thead><tbody>
@forelse($customer->licenses as $license)<tr><td>{{ $license->plan?->name ?: '—' }}</td><td>{{ $license->licensed_domain ?: 'Any domain' }}</td><td>{{ strtoupper($license->status) }}</td><td>{{ $license->expires_at?->toDateString() ?: 'No expiry' }}</td></tr>@empty<tr><td colspan="4">No licenses found.</td></tr>@endforelse
</tbody></table></section>
<section class="section"><h2>SaaS subscriptions & invoices</h2>
@forelse($customer->subscriptions as $subscription)
<div style="padding:14px 0;border-bottom:1px solid #edf1ee"><strong>{{ $subscription->plan?->name ?: 'Plan unavailable' }}</strong> · {{ strtoupper($subscription->status) }}<p>{{ $subscription->tenant?->name ?: 'No workspace' }} · Period ends: {{ $subscription->current_period_ends_at?->toDateString() ?: 'Not set' }}</p>
<table><thead><tr><th>Invoice</th><th>Amount</th><th>Status</th><th>Due</th><th>Payments</th></tr></thead><tbody>
@forelse($subscription->invoices as $invoice)<tr><td>{{ $invoice->invoice_number }}</td><td>{{ $invoice->currency }} {{ number_format((float)$invoice->amount,2) }}</td><td>{{ strtoupper($invoice->status) }}</td><td>{{ $invoice->due_at?->toDateString() ?: '—' }}</td><td>{{ $invoice->payments->count() }}</td></tr>@empty<tr><td colspan="5">No invoices.</td></tr>@endforelse
</tbody></table></div>
@empty<p>No SaaS subscriptions found.</p>@endforelse
</section>
@endsection