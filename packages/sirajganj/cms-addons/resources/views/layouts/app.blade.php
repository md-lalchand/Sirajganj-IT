<!doctype html>
<html lang="bn">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    @php($cmsSiteName = $cmsAddonSettings->get('site_name', config('app.name', 'Sirajganj IT')))
    <title>@yield('title', $cmsSiteName)</title>
    <style>
        :root{font-family:Inter,ui-sans-serif,system-ui,-apple-system,"Segoe UI",sans-serif;color:#14251e;background:#f6f8f6;font-synthesis:none}
        *{box-sizing:border-box}body{margin:0}a{color:inherit;text-decoration:none}.wrap{width:min(1120px,calc(100% - 40px));margin:auto}
        header{background:#fff;border-bottom:1px solid #e6ece8}.nav{height:74px;display:flex;align-items:center;justify-content:space-between}.brand{font-weight:800;font-size:20px;color:#146c4c}
        .links{display:flex;gap:24px;color:#53645c;font-size:14px}.button{display:inline-flex;align-items:center;justify-content:center;border:0;border-radius:9px;padding:12px 18px;font:inherit;font-weight:700;cursor:pointer;background:#16734f;color:white}.button.secondary{background:#e8f4ed;color:#146c4c}
        .hero{padding:80px 0 72px;background:radial-gradient(ellipse at 82% 12%,#d9f4e4 0,transparent 38%),linear-gradient(120deg,#f7fbf8,#edf7f0)}
        .eyebrow{color:#17734f;font-size:13px;font-weight:800;letter-spacing:.08em;text-transform:uppercase}.hero h1{max-width:760px;margin:18px 0;font-size:clamp(38px,6vw,66px);line-height:1.08;letter-spacing:-.04em}.hero p{max-width:620px;color:#58665f;font-size:18px;line-height:1.7}.hero-actions{display:flex;gap:12px;margin-top:28px}
        section{padding:62px 0}.section-head{display:flex;align-items:end;justify-content:space-between;gap:16px;margin-bottom:26px}.section-head h2{margin:0;font-size:32px;letter-spacing:-.03em}.muted{color:#67756e}.grid{display:grid;grid-template-columns:repeat(auto-fit,minmax(245px,1fr));gap:18px}.card{background:#fff;border:1px solid #e5ebe7;border-radius:14px;padding:22px;box-shadow:0 6px 24px #132b1c08}.card h3{margin:8px 0;font-size:20px}.card p{color:#64736b;line-height:1.65}.price{font-weight:800;color:#14704d;font-size:19px}.tag{display:inline-block;background:#e8f4ed;color:#146c4c;border-radius:999px;padding:5px 10px;font-size:12px;font-weight:700}
        .form-card{max-width:680px;background:white;border:1px solid #e5ebe7;border-radius:14px;padding:26px}.field{display:grid;gap:7px;margin:14px 0}.field label{font-size:14px;font-weight:700}.field input,.field select,.field textarea{width:100%;border:1px solid #d6e0da;border-radius:8px;padding:11px 12px;font:inherit;background:white}.field textarea{min-height:110px;resize:vertical}.notice{padding:12px 15px;border-radius:9px;margin:15px 0;background:#e4f6e8;color:#185735}.errors{background:#fff0ee;color:#8f2f25}.payment-note{background:#f2f7f3;border-radius:10px;padding:14px;line-height:1.7}.footer{padding:28px 0;border-top:1px solid #e6ece8;color:#6b7871;font-size:14px}
        @media(max-width:640px){.links{gap:12px}.links a:nth-child(2){display:none}.hero{padding:58px 0}.section-head{align-items:start;flex-direction:column}.wrap{width:min(100% - 28px,1120px)}}
    </style>
</head>
<body>
<header>
    <nav class="wrap nav">
        <a class="brand" href="{{ route('cms-addons.home') }}">{{ $cmsSiteName }}</a>
        <div class="links">
            @if(config('cms-addons.modules.website_services.enabled'))<a href="{{ route('cms-addons.home') }}#services">সার্ভিস</a>@endif
            @if(config('cms-addons.modules.software_store.enabled'))<a href="{{ route('cms-addons.home') }}#software">সফটওয়্যার</a>@endif
            <a href="{{ url(config('cms-addons.admin_url')) }}">Admin</a>
        </div>
    </nav>
</header>
@if(session('payment_error'))
    <div class="wrap"><div class="notice errors">{{ session('payment_error') }}</div></div>
@endif
<main>@yield('content')</main>
<footer class="footer"><div class="wrap">© {{ date('Y') }} {{ $cmsSiteName }} · {{ $cmsAddonSettings->get('site_tagline', 'আপনার ডিজিটাল ব্যবসার সহযোগী') }}
    @if($cmsAddonSettings->get('contact_phone')) · {{ $cmsAddonSettings->get('contact_phone') }}@endif
    @if($cmsAddonSettings->get('contact_email')) · {{ $cmsAddonSettings->get('contact_email') }}@endif
</div></footer>
</body>
</html>
