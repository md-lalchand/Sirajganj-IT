@extends('admin.layout')
@section('title', 'Workspace Details')
@section('content')
<div class="page-intro"><div><p><a href="{{ route('admin.workspaces.index') }}">Workspaces</a> / Workspace details</p><h1>{{ $workspace->name }}</h1><p>{{ $workspace->slug }} · {{ $workspace->custom_domain ?: 'No custom domain' }}</p><p><a class="button" href="{{ route('admin.workspaces.content', $workspace) }}">View tenant content</a></p></div></div>
<section class="section"><div class="grid">
<div><span class="small">Owner</span><p>{{ $workspace->owner?->name ?: '—' }}<br>{{ $workspace->owner?->email }}</p></div>
<div><span class="small">Current plan</span><p>{{ $workspace->plan?->name ?: 'No plan assigned' }}</p></div>
<div><span class="small">Workspace status</span><p>{{ strtoupper($workspace->status) }}</p></div>
<div><span class="small">Trial ends</span><p>{{ $workspace->trial_ends_at?->toDateString() ?: '—' }}</p></div>
</div></section>
<section class="section"><h2>Members ({{ $workspace->members->count() }})</h2><table><thead><tr><th>Name</th><th>Email</th><th>Workspace role</th></tr></thead><tbody>
@forelse($workspace->members as $member)<tr><td>{{ $member->name }}</td><td>{{ $member->email }}</td><td>{{ ucfirst($member->pivot->role) }}</td></tr>@empty<tr><td colspan="3">No members found.</td></tr>@endforelse
</tbody></table></section>
<section class="section"><h2>Subscription history</h2><table><thead><tr><th>Customer</th><th>Plan</th><th>Status</th><th>Period start</th><th>Period end</th><th>Invoices</th></tr></thead><tbody>
@forelse($workspace->subscriptions as $subscription)<tr><td>{{ $subscription->customer?->name ?: '—' }}</td><td>{{ $subscription->plan?->name ?: '—' }}</td><td>{{ strtoupper($subscription->status) }}</td><td>{{ $subscription->current_period_starts_at?->toDateString() ?: '—' }}</td><td>{{ $subscription->current_period_ends_at?->toDateString() ?: '—' }}</td><td>{{ $subscription->invoices->count() }}</td></tr>@empty<tr><td colspan="6">No subscriptions found.</td></tr>@endforelse
</tbody></table></section>
@endsection