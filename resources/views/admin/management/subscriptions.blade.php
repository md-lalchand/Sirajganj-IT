@extends('admin.layout')
@section('title', 'Subscriptions')
@section('content')
<div class="page-intro"><div><h1>Subscription Monitoring</h1><p>Monitor trial, active, pending, overdue and upcoming renewals. Status is controlled by billing workflows.</p></div></div>
<div class="grid">
@foreach(['active'=>'Active','trialing'=>'Trialing','pending'=>'Pending','past_due'=>'Past due','renewing'=>'Renewing in 30 days'] as $key=>$label)
<div class="section"><span class="small">{{ $label }}</span><h2 style="font-size:27px;margin:8px 0 0">{{ number_format($summary[$key]) }}</h2></div>
@endforeach
</div>
<section class="section">
<form method="get" class="inline" style="margin-bottom:18px">
<select name="status" aria-label="Filter by subscription status"><option value="">All statuses</option>@foreach(['trialing','pending','active','past_due','cancelled','expired'] as $item)<option value="{{ $item }}" @selected($status === $item)>{{ ucfirst(str_replace('_',' ',$item)) }}</option>@endforeach</select>
<label class="inline"><input type="checkbox" name="renewing" value="1" @checked(request()->boolean('renewing'))> Renewing within 30 days</label>
<button type="submit">Apply filter</button><a class="button muted" href="{{ route('admin.subscriptions.index') }}">Clear</a>
</form>
<table><thead><tr><th>Customer / Workspace</th><th>Plan</th><th>Status</th><th>Trial ends</th><th>Period ends</th><th>Gateway</th></tr></thead><tbody>
@forelse($subscriptions as $subscription)
<tr><td><strong>{{ $subscription->customer?->name ?: '—' }}</strong><p>{{ $subscription->customer?->email }}</p><p>{{ $subscription->tenant?->name ?: 'No workspace' }}</p></td><td>{{ $subscription->plan?->name ?: '—' }}</td><td>{{ strtoupper($subscription->status) }}</td><td>{{ $subscription->trial_ends_at?->toDateString() ?: '—' }}</td><td>{{ $subscription->current_period_ends_at?->toDateString() ?: '—' }}</td><td>{{ $subscription->gateway ? strtoupper($subscription->gateway) : '—' }}</td></tr>
@empty<tr><td colspan="6">No subscriptions match this filter.</td></tr>@endforelse
</tbody></table>{{ $subscriptions->links() }}
</section>
@endsection