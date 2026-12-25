<!doctype html>
<html lang="en">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title>@yield('title', 'Customer account') · Sirajganj IT</title>
    <style>
        :root{font-family:Inter,ui-sans-serif,system-ui,-apple-system,"Segoe UI",sans-serif;color:#172b23;background:#f4f7f5}
        *{box-sizing:border-box}body{margin:0}a{color:inherit;text-decoration:none}button,input,select,textarea{font:inherit}
        .topbar{background:#fff;border-bottom:1px solid #e4ebe6;padding:16px clamp(16px,4vw,42px);display:flex;align-items:center;justify-content:space-between;gap:16px}
        .brand{font-weight:850;color:#126746;letter-spacing:.02em}.nav{display:flex;gap:8px;align-items:center;flex-wrap:wrap}.nav a{padding:8px 11px;border-radius:8px;color:#58685f;font-size:13px;font-weight:700}.nav a.active,.nav a:hover{background:#eaf5ee;color:#126746}
        .logout button{border:0;background:#eaf4ee;color:#176b4a;border-radius:8px;padding:9px 12px;font-weight:700;cursor:pointer}
        main{max-width:1180px;margin:auto;padding:28px clamp(16px,4vw,42px) 60px}
        h1{font-size:28px;letter-spacing:-.04em;margin:0 0 7px}h2{font-size:18px;margin:0 0 14px}p{line-height:1.6}.muted{color:#748178}
        .intro{margin-bottom:22px}.intro p{margin:0;color:#748178;font-size:13px}.panel,.stat{background:#fff;border:1px solid #e4ebe6;border-radius:14px;padding:20px;margin:18px 0;box-shadow:0 5px 20px #163d2606}
        label{display:grid;gap:6px;margin:12px 0;font-size:13px;font-weight:700}input,select,textarea{width:100%;border:1px solid #d5e0d9;border-radius:8px;padding:10px;color:#172b23;background:#fff}textarea{resize:vertical}
        button.primary,.primary{display:inline-flex;background:#14734e;color:#fff;border:0;border-radius:8px;padding:10px 14px;font-size:13px;font-weight:750;cursor:pointer}
        .notice{padding:12px 15px;background:#e6f6eb;color:#185735;border-radius:9px;margin:14px 0}.notice.error{background:#fff0ee;color:#9d3027}
        table{width:100%;border-collapse:collapse;min-width:650px}th,td{text-align:left;padding:12px 10px;border-bottom:1px solid #edf1ee;font-size:13px}th{color:#7a887f;text-transform:uppercase;font-size:10px;letter-spacing:.07em}.table-wrap{overflow-x:auto}
        @media(max-width:720px){.topbar{align-items:flex-start;flex-direction:column}.nav{overflow-x:auto;max-width:100%;flex-wrap:nowrap}.nav a{white-space:nowrap}}
    </style>
</head>
<body>
<header class="topbar">
    <a class="brand" href="{{ route('saas.licenses.index') }}">SIRAJGANJ IT</a>
    <nav class="nav" aria-label="Customer account navigation">
        <a class="{{ request()->routeIs('saas.licenses.*') ? 'active' : '' }}" href="{{ route('saas.licenses.index') }}">My Licenses</a>
        <a class="{{ request()->routeIs('saas.support.*') ? 'active' : '' }}" href="{{ route('saas.support.index') }}">Support</a>
        @foreach(($tenants ?? collect()) as $tenant)
            <a href="{{ route('saas.workspace.show', $tenant) }}">{{ $tenant->name }}</a>
        @endforeach
    </nav>
    <form class="logout" method="POST" action="{{ route('saas.logout') }}">@csrf<button type="submit">Sign out</button></form>
</header>
<main>
    @if(session('success'))<div class="notice">{{ session('success') }}</div>@endif
    @if(session('billing_error'))<div class="notice error">{{ session('billing_error') }}</div>@endif
    @if($errors->any())<div class="notice error">{{ $errors->first() }}</div>@endif
    @yield('content')
</main>
</body>
</html>
