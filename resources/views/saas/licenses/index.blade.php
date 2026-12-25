<!doctype html>
<html lang="en">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title>My Licenses · Sirajganj IT</title>
    <style>
        body{margin:0;background:#f4f7f5;color:#172b23;font-family:system-ui,sans-serif;padding:28px}
        main{max-width:1100px;margin:auto;background:#fff;border:1px solid #e4ebe6;border-radius:16px;padding:28px}
        .top{display:flex;justify-content:space-between;align-items:center;gap:16px;flex-wrap:wrap}
        .muted{color:#748178}.card{border:1px solid #e4ebe6;border-radius:12px;padding:18px;margin:16px 0}
        table{width:100%;border-collapse:collapse;margin-top:14px}th,td{text-align:left;padding:10px;border-bottom:1px solid #edf1ee;font-size:13px}
        button{border:0;border-radius:7px;background:#9d3027;color:white;padding:9px 12px;cursor:pointer}
        .success{padding:12px;background:#e6f6eb;color:#185735;border-radius:8px;margin:16px 0}
        @media(max-width:650px){body{padding:12px}main{padding:16px}table{min-width:620px}.table-wrap{overflow-x:auto}}
    </style>
</head>
<body>
<main>
    <div class="top"><div><strong>SIRAJGANJ IT</strong><h1>My software licenses</h1><p class="muted">View your self-hosted licenses and manage active installations.</p></div>
        <form method="POST" action="{{ route('saas.logout') }}">@csrf<button type="submit" style="background:#eaf4ee;color:#176b4a">Sign out</button></form>
    </div>
    @if(session('success'))<div class="success">{{ session('success') }}</div>@endif
    @forelse($licenses as $license)
        <section class="card">
            <div class="top"><div><h2>{{ $license->plan?->name ?: 'Software license' }}</h2><p class="muted">{{ $license->key_prefix }}•••• · {{ $license->licensed_domain ?: 'Domain is bound on first activation' }}</p></div><strong>{{ strtoupper($license->status) }}</strong></div>
            <p>Expires: {{ $license->expires_at?->toDateString() ?: 'Lifetime' }} · Activations: {{ $license->activations->whereNull('deactivated_at')->count() }} / {{ $license->max_activations }}</p>
            @if($license->status === 'active' && $license->expires_at && $license->plan && in_array($license->plan->billing_cycle, ['monthly', 'yearly'], true) && (float) $license->plan->price > 0)
                <form method="POST" action="{{ route('saas.licenses.renew', $license) }}" style="display:flex;gap:10px;align-items:end;flex-wrap:wrap;margin:12px 0">
                    @csrf
                    <label class="muted">Billing phone
                        <input name="phone" required pattern="\\+?[0-9]{10,15}" value="{{ old('phone', $license->customer?->phone) }}" style="display:block;padding:8px;border:1px solid #d0d5dd;border-radius:7px;color:#172b23">
                    </label>
                    <button type="submit" style="background:#176b4a">Renew license</button>
                </form>
            @endif
            <div class="table-wrap"><table><thead><tr><th>Installation</th><th>Domain</th><th>Activated</th><th>Last seen</th><th>Status</th><th>Action</th></tr></thead><tbody>
            @forelse($license->activations as $activation)
                <tr><td>{{ $activation->instance_id }}</td><td>{{ $activation->domain }}</td><td>{{ $activation->activated_at?->toDateString() }}</td><td>{{ $activation->last_seen_at?->toDayDateTimeString() ?: '—' }}</td><td>{{ $activation->deactivated_at ? 'Inactive' : 'Active' }}</td><td>
                    @if(!$activation->deactivated_at && $license->status === 'active')
                        <form method="POST" action="{{ route('saas.licenses.activations.deactivate', [$license, $activation]) }}" onsubmit="return confirm('Deactivate this installation?')">@csrf<button type="submit">Deactivate</button></form>
                    @else — @endif
                </td></tr>
            @empty<tr><td colspan="6">No installations activated yet.</td></tr>@endforelse
            </tbody></table></div>
        </section>
    @empty
        <section class="card"><h2>No licenses linked to this account</h2><p class="muted">If you purchased a license using another email, sign in with the verified email address used for that purchase.</p></section>
    @endforelse
</main>
</body>
</html>
