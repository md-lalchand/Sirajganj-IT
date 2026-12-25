@extends('saas.layouts.workspace')

@section('title', 'Workspace overview')

@section('content')
<div class="intro"><h1>Workspace overview</h1><p>Manage your digital products, plan and billing from one place.</p></div>
<div class="grid">
    <article class="stat"><small>Workspace status</small><strong>{{ ucfirst($tenant->status) }}</strong></article>
    <article class="stat"><small>Current plan</small><strong>{{ $tenant->plan?->name ?? 'Not assigned' }}</strong></article>
    <article class="stat"><small>Subscription</small><strong>{{ ucfirst($subscription?->status ?? 'Not configured') }}</strong></article>
    <article class="stat"><small>Trial ends</small><strong style="font-size:17px">{{ $tenant->trial_ends_at?->format('d M Y') ?? '—' }}</strong></article>
</div>
<section class="panel">
    <h2>Workspace details</h2>
    <div class="grid">
        <div><small class="muted">Workspace name</small><p><strong>{{ $tenant->name }}</strong></p></div>
        <div><small class="muted">Workspace address</small><p><a href="{{ url('/workspace/'.$tenant->slug) }}" target="_blank" rel="noopener">{{ url('/workspace/'.$tenant->slug) }} ↗</a></p></div>
        <div><small class="muted">Subscription period ends</small><p><strong>{{ $subscription?->current_period_ends_at?->toDayDateTimeString() ?? 'Not set' }}</strong></p></div>
    </div>
</section>
<div class="grid">
    <section class="panel">
        <span class="badge">Catalog</span><h2 style="margin-top:12px">Products & Services</h2>
        <p class="muted">Manage the products and services available in your workspace.</p>
        <a class="button" href="{{ route('saas.workspace.products.index', $tenant) }}">Manage products</a>
    </section>
    <section class="panel">
        <span class="badge">Billing</span><h2 style="margin-top:12px">Subscription & Invoices</h2>
        <p class="muted">Review your plan, available upgrades and payment history.</p>
        <a class="button" href="{{ route('saas.workspace.billing', $tenant) }}">Open billing</a>
    </section>
</div>
@endsection
