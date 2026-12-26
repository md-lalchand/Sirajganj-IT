<!doctype html>
<html lang="bn">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title>@yield('title', 'Dashboard') · Sirajganj IT Admin</title>
    <style>
        :root{font-family:Inter,ui-sans-serif,system-ui,-apple-system,"Segoe UI",sans-serif;color:#172b23;background:#f4f7f5;font-synthesis:none}
        *{box-sizing:border-box}body{margin:0}a{color:inherit;text-decoration:none}button,input,select,textarea{font:inherit}
        .admin-shell{min-height:100vh;display:grid;grid-template-columns:252px minmax(0,1fr)}
        .sidebar{background:#102f25;color:#dce9e2;padding:24px 16px;display:flex;flex-direction:column;gap:28px}
        .brand{display:flex;align-items:center;gap:11px;padding:0 10px;color:#fff;font-weight:800;font-size:17px;letter-spacing:-.02em}
        .brand-mark{width:36px;height:36px;border-radius:11px;background:linear-gradient(135deg,#4bd49a,#13865b);display:grid;place-items:center;color:#08271c;font-weight:900}
        .side-label{padding:0 12px;color:#83a99a;text-transform:uppercase;font-size:10px;font-weight:800;letter-spacing:.14em}
        .side-nav{display:grid;gap:5px}.side-nav a{padding:11px 12px;border-radius:9px;color:#c0d3c9;font-size:13px;font-weight:600;transition:.18s}
        .side-nav a:hover,.side-nav a.active{background:#214b3b;color:#fff}.side-nav a.active{box-shadow:inset 3px 0 #54d69b}
        .sidebar-foot{margin-top:auto;border-top:1px solid #315344;padding:18px 10px 0;color:#8fa99d;font-size:12px;line-height:1.6}
        .main-area{min-width:0}.topbar{height:72px;background:#fff;border-bottom:1px solid #e6ece8;display:flex;align-items:center;justify-content:space-between;padding:0 clamp(18px,3vw,38px)}
        .topbar small{color:#75857c}.top-actions{display:flex;align-items:center;gap:10px}.top-actions a{font-size:13px;font-weight:700;color:#38634f}
        .admin-content{width:min(1440px,100%);margin:auto;padding:30px clamp(16px,3vw,38px) 60px}
        h1{font-size:29px;letter-spacing:-.04em;margin:0 0 7px}h2{font-size:19px;letter-spacing:-.025em;margin:0 0 15px}
        .page-intro{display:flex;align-items:flex-end;justify-content:space-between;gap:16px;margin-bottom:22px}.page-intro p{margin:0;color:#75837b;font-size:13px}
        .section{background:#fff;border:1px solid #e5ece7;border-radius:15px;padding:22px;margin:18px 0;overflow:auto;box-shadow:0 4px 18px #173a2606}
        .button,button{display:inline-flex;align-items:center;justify-content:center;background:#14734e;color:#fff;border:0;border-radius:8px;padding:9px 13px;font:inherit;font-size:13px;font-weight:750;cursor:pointer}
        .button:hover,button:hover{background:#0e5c3d}.button.muted{background:#eaf4ee;color:#176b4a}.button.danger{background:#a73531}
        .flash{background:#e6f6eb;color:#185735;padding:12px 15px;border-radius:9px}.error{color:#a73531}
        table{border-collapse:collapse;width:100%;min-width:760px}th,td{text-align:left;padding:12px 10px;border-bottom:1px solid #edf1ee;vertical-align:top}th{font-size:11px;color:#738178;text-transform:uppercase;letter-spacing:.06em}td{font-size:13px}td p{margin:4px 0;color:#78857e}
        .inline{display:inline-flex;gap:7px;align-items:center;flex-wrap:wrap}select,input,textarea{border:1px solid #d5e0d9;border-radius:8px;padding:9px 10px;font:inherit;background:#fff;max-width:100%}
        .field{display:grid;gap:6px;margin:14px 0}.field input,.field textarea,.field select{width:100%;max-width:680px}.field textarea{min-height:110px}.field label{font-weight:700;font-size:13px}
        .grid{display:grid;grid-template-columns:repeat(auto-fit,minmax(240px,1fr));gap:16px}.small{color:#738178;font-size:12px}
        @media(max-width:850px){.admin-shell{grid-template-columns:1fr}.sidebar{padding:14px;gap:12px}.brand{padding:0 4px}.side-label,.sidebar-foot{display:none}.side-nav{display:flex;overflow-x:auto;padding-bottom:3px}.side-nav a{white-space:nowrap;padding:9px 11px}.topbar{height:58px}.admin-content{padding-top:22px}}
        @media(max-width:560px){.page-intro{align-items:flex-start;flex-direction:column}.section{padding:16px}.top-actions a:first-child{display:none}}
    </style>
</head>
<body>
<div class="admin-shell">
    <aside class="sidebar">
        <a class="brand" href="{{ route('admin.dashboard') }}"><span class="brand-mark">S</span><span>Sirajganj IT<small style="display:block;color:#8fa99d;font-size:10px;font-weight:600;letter-spacing:.1em">CONTROL CENTER</small></span></a>
        <div>
            <div class="side-label">Main menu</div>
            <nav class="side-nav" aria-label="Admin navigation">
                <a class="{{ request()->routeIs('admin.dashboard') ? 'active' : '' }}" href="{{ route('admin.dashboard') }}">Overview</a>
                <a class="{{ request()->routeIs('admin.commercial.*') ? 'active' : '' }}" href="{{ route('admin.commercial.index') }}">Plans & Licenses</a>
                <a class="{{ request()->routeIs('admin.customers.*') ? 'active' : '' }}" href="{{ route('admin.customers.index') }}">Customers</a>
                <a class="{{ request()->routeIs('admin.workspaces.*') ? 'active' : '' }}" href="{{ route('admin.workspaces.index') }}">Workspaces</a>
                <a class="{{ request()->routeIs('admin.subscriptions.*') ? 'active' : '' }}" href="{{ route('admin.subscriptions.index') }}">Subscriptions</a>
                <a class="{{ request()->routeIs('admin.payments.*') ? 'active' : '' }}" href="{{ route('admin.payments.index') }}">Payments</a>
                <a class="{{ request()->routeIs('admin.invoices.*') ? 'active' : '' }}" href="{{ route('admin.invoices.index') }}">Invoices</a>
                <a class="{{ request()->routeIs('admin.support.*') ? 'active' : '' }}" href="{{ route('admin.support.index') }}">Support Tickets</a>
                <a class="{{ request()->routeIs('admin.ai-engagement.*') ? 'active' : '' }}" href="{{ route('admin.ai-engagement.index') }}">AI Engagement</a>
                <a class="{{ request()->routeIs('admin.addons.*') ? 'active' : '' }}" href="{{ route('admin.addons.index') }}">Add-ons</a>
                <a class="{{ request()->routeIs('admin.settings.*') ? 'active' : '' }}" href="{{ route('admin.settings.edit') }}">Website Settings</a>
                <a class="{{ request()->routeIs('admin.system-check') ? 'active' : '' }}" href="{{ route('admin.system-check') }}">System Health</a>
            </nav>
        </div>
        <div class="sidebar-foot">One administrator · One secure control center<br>Self-hosted + SaaS operations</div>
    </aside>
    <div class="main-area">
        <header class="topbar"><div><strong>Admin Control Center</strong><br><small>Manage your digital business from one place</small></div><div class="top-actions"><a href="{{ route('cms-addons.home') }}" target="_blank" rel="noopener">View website ↗</a><form method="post" action="{{ route('admin.logout') }}">@csrf<button type="submit">Logout</button></form></div></header>
        <main class="admin-content">
            @if(session('success'))<p class="flash">{{ session('success') }}</p>@endif
            @if($errors->any())<p class="flash error">{{ $errors->first() }}</p>@endif
            @yield('content')
        </main>
    </div>
</div>
</body>
</html>
