<!doctype html>
<html lang="en">
<head><meta charset="utf-8"><meta name="viewport" content="width=device-width, initial-scale=1"><title>Verify email · Sirajganj-IT</title></head>
<body style="font-family:system-ui,sans-serif;background:#f4f6fa;padding:40px;color:#182230">
<main style="max-width:560px;margin:auto;background:white;padding:32px;border-radius:16px">
    <p>Sirajganj-IT · Commercial Cloud</p><h1>Verify your email</h1>
    <p>We sent a verification link to your email address. Verify it before creating or accessing a SaaS workspace.</p>
    @if(session('success'))<p>{{ session('success') }}</p>@endif
    <form method="POST" action="{{ route('verification.send') }}">@csrf<button style="padding:12px 20px;background:#172b4d;color:white;border:0;border-radius:8px">Resend verification email</button></form>
</main>
</body>
</html>
