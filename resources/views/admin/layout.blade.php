<!doctype html>
<html lang="bn">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title>@yield('title', 'Admin') · Sirajganj IT</title>
    <style>
        *{box-sizing:border-box}body{margin:0;background:#f4f7f5;color:#1b2c24;font:15px/1.5 system-ui,-apple-system,"Segoe UI",sans-serif}a{color:#176b4a;text-decoration:none}
        header{background:#123d2c;color:white;padding:15px 0}.wrap{width:min(1180px,calc(100% - 32px));margin:auto}.nav{display:flex;justify-content:space-between;align-items:center}.nav a{color:white;font-weight:700}
        main{padding:28px 0 60px}h1{font-size:30px;margin:0 0 20px}h2{font-size:21px;margin:0 0 16px}.section{background:white;border:1px solid #e0e9e3;border-radius:12px;padding:20px;margin:18px 0;overflow:auto}
        .button,button{background:#176b4a;color:white;border:0;border-radius:7px;padding:9px 13px;font:inherit;font-weight:700;cursor:pointer}.button.muted{background:#e8f2ec;color:#176b4a}.button.danger{background:#a73531}.flash{background:#e3f5e8;color:#185735;padding:12px;border-radius:8px}.error{color:#a73531}
        table{border-collapse:collapse;width:100%;min-width:760px}th,td{text-align:left;padding:11px 9px;border-bottom:1px solid #e8eee9;vertical-align:top}th{font-size:13px;color:#62736a}td p{margin:4px 0}        .inline{display:inline-flex;gap:7px;align-items:center}select,input,textarea{border:1px solid #d5e0d9;border-radius:7px;padding:9px;font:inherit;background:white}.field{display:grid;gap:6px;margin:14px 0}.field input,.field textarea,.field select{width:100%;max-width:680px}.field input[type=checkbox]{width:auto}.field textarea{min-height:110px}.field label{font-weight:700}.grid{display:grid;grid-template-columns:repeat(auto-fit,minmax(240px,1fr));gap:16px}.small{color:#69776f;font-size:13px}
    </style>
</head>
<body>
<header><div class="wrap nav"><a href="{{ route('admin.dashboard') }}">Sirajganj IT · CMS</a><div class="inline"><a href="{{ route('admin.commercial.index') }}">Commercial</a><a href="{{ route('cms-addons.home') }}">সাইট দেখুন</a><form method="post" action="{{ route('admin.logout') }}">@csrf<button type="submit">Logout</button></form></div></div></header>
<main class="wrap">
    @if(session('success'))<p class="flash">{{ session('success') }}</p>@endif
    @if($errors->any())<p class="flash error">{{ $errors->first() }}</p>@endif
    @yield('content')
</main>
</body>
</html>
