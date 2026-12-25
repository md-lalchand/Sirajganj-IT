<!doctype html>
<html lang="en">
<head><meta charset="utf-8"><meta name="viewport" content="width=device-width, initial-scale=1"><title>Create account · Sirajganj-IT</title></head>
<body style="font-family:system-ui,sans-serif;background:#f4f6fa;padding:40px;color:#182230">
<main style="max-width:560px;margin:auto;background:white;padding:32px;border-radius:16px">
    <p>Sirajganj-IT · Commercial Cloud</p><h1>Create your account</h1>
    @if($errors->any())<ul style="color:#b42318">@foreach($errors->all() as $error)<li>{{ $error }}</li>@endforeach</ul>@endif
    <form method="POST" action="{{ route('saas.register.store') }}">
        @csrf
        <p><label>Name<br><input required name="name" maxlength="120" value="{{ old('name') }}" style="width:100%;padding:12px"></label></p>
        <p><label>Email<br><input required type="email" name="email" value="{{ old('email') }}" style="width:100%;padding:12px"></label></p>
        <p><label>Password (12+ characters)<br><input required type="password" name="password" style="width:100%;padding:12px"></label></p>
        <p><label>Confirm password<br><input required type="password" name="password_confirmation" style="width:100%;padding:12px"></label></p>
        <button style="padding:12px 20px;background:#172b4d;color:white;border:0;border-radius:8px">Create account</button>
    </form>
</main>
</body>
</html>
