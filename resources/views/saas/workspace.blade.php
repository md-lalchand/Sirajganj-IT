<!doctype html>
<html lang="en">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title>{{ $tenant->name }} · Sirajganj-IT</title>
    <style>
        body{font-family:system-ui,sans-serif;background:#f4f6fa;color:#182230;margin:0;padding:40px}
        main{max-width:760px;margin:auto;background:#fff;padding:32px;border-radius:16px;box-shadow:0 8px 28px #172b4d12}
        .muted{color:#667085}.pill{display:inline-block;padding:5px 10px;border-radius:99px;background:#e8f5ee;color:#176b3a}
        dl{display:grid;grid-template-columns:180px 1fr;gap:12px}dt{color:#667085}
    </style>
</head>
<body>
<main>
    <p class="muted">Sirajganj-IT · SaaS workspace</p>
    <h1>{{ $tenant->name }}</h1>
    <span class="pill">{{ ucfirst($tenant->status) }}</span>
    <dl>
        <dt>Workspace URL</dt><dd>{{ url('/workspace/'.$tenant->slug) }}</dd>
        <dt>Plan</dt><dd>{{ $tenant->plan?->name ?? 'Unassigned' }}</dd>
        <dt>Trial ends</dt><dd>{{ $tenant->trial_ends_at?->toDayDateTimeString() ?? 'Not set' }}</dd>
        <dt>Subscription</dt><dd>{{ $subscription?->status ?? 'Not configured' }}</dd>
    </dl>
    <p><a href="{{ route('saas.workspace.products.index', $tenant) }}">Manage products</a> · <a href="{{ route('saas.workspace.billing', $tenant) }}">Billing & invoices</a></p>
    <p class="muted">Your workspace and trial subscription are active. Tenant-specific content management, custom-domain verification and billing activation are being built in the next stage.</p>
</main>
</body>
</html>
