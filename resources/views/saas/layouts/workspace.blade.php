<!doctype html>
<html lang="en">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title>@yield('title', 'Workspace') · {{ $tenant->name }} · Sirajganj IT</title>
    <style>
        :root{font-family:Inter,ui-sans-serif,system-ui,-apple-system,"Segoe UI",sans-serif;color:#172b23;background:#f4f7f5;font-synthesis:none}
        *{box-sizing:border-box}body{margin:0}a{color:inherit;text-decoration:none}button,input,select{font:inherit}
        .shell{min-height:100vh;display:grid;grid-template-columns:238px minmax(0,1fr)}.sidebar{background:#fff;border-right:1px solid #e4ebe6;padding:24px 16px;display:flex;flex-direction:column;gap:24px}
        .brand{font-size:16px;font-weight:850;color:#126746;padding:0 10px}.workspace-label{font-size:11px;color:#829087;padding:0 10px;overflow-wrap:anywhere}
        .nav-label{font-size:10px;font-weight:800;color:#87958c;letter-spacing:.13em;text-transform:uppercase;padding:0 11px}.side-nav{display:grid;gap:5px}
        .side-nav a{padding:11px;border-radius:9px;color:#58685f;font-size:13px;font-weight:650}.side-nav a:hover,.side-nav a.active{background:#eaf5ee;color:#126746}
        .sidebar-bottom{margin-top:auto;border-top:1px solid #e8eee9;padding:16px 10px}.sidebar-bottom button{width:100%;text-align:left;background:none;border:0;color:#65756b;font-weight:700;cursor:pointer;padding:8px 0}
        .main{min-width:0}.topbar{height:70px;background:#fff;border-bottom:1px solid #e5ece7;display:flex;align-items:center;justify-content:space-between;padding:0 clamp(16px,3vw,34px)}
        .topbar small{color:#7a887f}.content{max-width:1300px;margin:auto;padding:30px clamp(16px,3vw,34px) 60px}
        h1{font-size:29px;letter-spacing:-.04em;margin:0 0 7px}h2{font-size:18px;margin:0 0 15px}p{line-height:1.6}.muted{color:#748178}.intro{margin-bottom:22px}.intro p{margin:0;color:#748178;font-size:13px}
        .grid{display:grid;grid-template-columns:repeat(auto-fit,minmax(210px,1fr));gap:15px}.panel,.stat{background:#fff;border:1px solid #e4ebe6;border-radius:14px;padding:20px;box-shadow:0 5px 20px #163d2606}
        .stat small{color:#78877e;font-size:12px}.stat strong{display:block;font-size:22px;margin-top:7px;overflow-wrap:anywhere}.panel{margin:18px 0}
        .button,button.primary{display:inline-flex;align-items:center;justify-content:center;background:#14734e;color:white;border:0;border-radius:8px;padding:10px 14px;font-size:13px;font-weight:750;cursor:pointer}.button.secondary{background:#eaf4ee;color:#176b4a}
        .notice{padding:12px 15px;background:#e6f6eb;color:#185735;border-radius:9px;margin:14px 0}.notice.error{background:#fff0ee;color:#9d3027}
        table{width:100%;border-collapse:collapse;min-width:650px}th,td{text-align:left;padding:12px 10px;border-bottom:1px solid #edf1ee;font-size:13px}th{color:#7a887f;text-transform:uppercase;font-size:10px;letter-spacing:.07em}
        .table-wrap{overflow-x:auto}.badge{display:inline-flex;border-radius:999px;padding:5px 9px;background:#eaf4ee;color:#176b4a;font-size:11px;font-weight:800}.badge.warning{background:#fff4df;color:#8a5a0a}
        .plan-grid{display:grid;grid-template-columns:repeat(auto-fit,minmax(220px,1fr));gap:15px}.plan{border:1px solid #e4ebe6;background:#fff;border-radius:14px;padding:20px}.plan h3{margin:0 0 8px}.price{font-size:25px;font-weight:850;letter-spacing:-.04em}.field{display:grid;gap:6px;margin:12px 0}.field label{font-size:12px;font-weight:750}.field input{width:100%;border:1px solid #d5e0d9;border-radius:8px;padding:10px}
        @media(max-width:820px){.shell{grid-template-columns:1fr}.sidebar{padding:13px;gap:10px}.brand{padding:0 5px}.workspace-label,.nav-label{display:none}.side-nav{display:flex;overflow-x:auto}.side-nav a{white-space:nowrap;padding:9px 11px}.sidebar-bottom{display:none}.topbar{height:58px}}
        @media(max-width:560px){.content{padding-top:22px}.panel,.stat,.plan{padding:16px}}
    </style>
</head>
<body>
<div class="shell">
    <aside class="sidebar">
        <a class="brand" href="{{ route('saas.workspace.show', $tenant) }}">SIRAJGANJ IT</a>
        <div class="workspace-label">WORKSPACE<br><strong>{{ $tenant->name }}</strong></div>
        <div><div class="nav-label">Workspace menu</div><nav class="side-nav" aria-label="Workspace navigation">
            <a class="{{ request()->routeIs('saas.workspace.show') ? 'active' : '' }}" href="{{ route('saas.workspace.show', $tenant) }}">Overview</a>
            <a class="{{ request()->routeIs('saas.workspace.products.*') ? 'active' : '' }}" href="{{ route('saas.workspace.products.index', $tenant) }}">Products & Services</a>
            <a class="{{ request()->routeIs('saas.workspace.billing*') ? 'active' : '' }}" href="{{ route('saas.workspace.billing', $tenant) }}">Subscription & Billing</a>
            <a class="{{ request()->routeIs('saas.workspace.ai.*') ? 'active' : '' }}" href="{{ route('saas.workspace.ai.index', $tenant) }}">AI Inbox & Automation</a>
            <a href="{{ route('saas.licenses.index') }}">My Licenses</a>
            <a class="{{ request()->routeIs('saas.support.*') ? 'active' : '' }}" href="{{ route('saas.support.index') }}">Support</a>
            <a class="{{ request()->routeIs('saas.workspace.domain.*') ? 'active' : '' }}" href="{{ route('saas.workspace.domain.index', $tenant) }}">Custom Domain</a>
        </nav></div>
        <div class="sidebar-bottom"><form method="POST" action="{{ route('saas.logout') }}">@csrf<button type="submit">Sign out ↗</button></form></div>
    </aside>
    <div class="main">
        <header class="topbar"><div><strong>{{ $tenant->name }}</strong><br><small>Customer workspace</small></div><span class="badge">{{ ucfirst($tenant->status) }}</span></header>
        <main class="content">
            @if(session('success'))<div class="notice">{{ session('success') }}</div>@endif
            @if(session('billing_error'))<div class="notice error">{{ session('billing_error') }}</div>@endif
            @if($errors->any())<div class="notice error">{{ $errors->first() }}</div>@endif
            @yield('content')
        </main>
    </div>
</div>
</body>
</html>
