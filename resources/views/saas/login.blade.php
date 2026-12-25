<!doctype html>
<html lang="en">
<head><meta charset="utf-8"><meta name="viewport" content="width=device-width, initial-scale=1"><title>Sign in · Sirajganj-IT</title></head>
<body style="font-family:system-ui,sans-serif;background:#f4f6fa;padding:40px;color:#182230">
<main style="max-width:560px;margin:auto;background:white;padding:32px;border-radius:16px">
    <p>Sirajganj-IT · Commercial Cloud</p><h1>Sign in</h1>
    @if($errors->any())<ul style="color:#b42318">@foreach($errors->all() as $error)<li>{{ $error }}</li>@endforeach</ul>@endif
    <form method="POST" action="{{ route('saas.login.store') }}">
        @csrf
        <p><label>Email<br><input required type="email" name="email" value="{{ old('email') }}" style="width:100%;padding:12px"></label></p>
        <p><label>Password<br><input required type="password" name="password" style="width:100%;padding:12px"></label></p>
        <p><label><input type="checkbox" name="remember" value="1"> Remember me</label></p>
        <button style="padding:12px 20px;background:#172b4d;color:white;border:0;border-radius:8px">Sign in</button>
    </form>
    <p>New customer? <a href="{{ route('saas.register') }}">Create an account</a></p>
</main>
</body>
</html>
