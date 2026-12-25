<!doctype html>
<html lang="en">
<head><meta charset="utf-8"><meta name="viewport" content="width=device-width, initial-scale=1"><title>Create workspace · Sirajganj-IT</title></head>
<body style="font-family:system-ui,sans-serif;background:#f4f6fa;padding:40px;color:#182230">
<main style="max-width:560px;margin:auto;background:white;padding:32px;border-radius:16px">
    <p>Sirajganj-IT · SaaS</p><h1>Create your workspace</h1>
    <p>Your workspace starts on the SaaS Starter trial. Billing activation will be connected after payment gateway setup.</p>
    @if($errors->any())<ul style="color:#b42318">@foreach($errors->all() as $error)<li>{{ $error }}</li>@endforeach</ul>@endif
    <form method="POST" action="{{ route('saas.workspace.store') }}">
        @csrf
        <p><label>Workspace name<br><input required name="name" maxlength="120" value="{{ old('name') }}" style="width:100%;padding:12px"></label></p>
        <p><label>Workspace slug<br><input required name="slug" pattern="[A-Za-z0-9_-]{3,48}" maxlength="48" value="{{ old('slug') }}" style="width:100%;padding:12px"></label></p>
        <button style="padding:12px 20px;background:#172b4d;color:white;border:0;border-radius:8px">Create workspace</button>
    </form>
</main>
</body>
</html>
