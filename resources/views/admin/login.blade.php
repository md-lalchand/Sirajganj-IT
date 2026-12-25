<!doctype html>
<html lang="bn"><head><meta charset="utf-8"><meta name="viewport" content="width=device-width, initial-scale=1"><title>Admin Login · Sirajganj IT</title>
<style>body{margin:0;background:#f2f7f3;font:16px system-ui;color:#203128}.box{max-width:420px;margin:12vh auto;padding:30px;background:#fff;border:1px solid #e0e9e3;border-radius:14px}.field{display:grid;gap:7px;margin:16px 0}.field input{padding:12px;border:1px solid #d5e0d9;border-radius:8px;font:inherit;width:100%;box-sizing:border-box}button{padding:12px 18px;background:#176b4a;color:white;border:0;border-radius:8px;font-weight:700;cursor:pointer}.error{color:#a73531}</style></head>
<body><main class="box"><h1>Admin Login</h1><p>CMS dashboard-এ প্রবেশ করুন।</p>
@if($errors->any())<p class="error">{{ $errors->first() }}</p>@endif
<form method="post" action="{{ route('admin.login.store') }}">@csrf
<div class="field"><label for="email">ইমেইল</label><input id="email" type="email" name="email" value="{{ old('email') }}" required autofocus></div>
<div class="field"><label for="password">পাসওয়ার্ড</label><input id="password" type="password" name="password" required></div>
<button type="submit">Login</button></form></main></body></html>
