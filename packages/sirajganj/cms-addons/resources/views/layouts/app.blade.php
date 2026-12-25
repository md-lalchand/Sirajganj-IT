<!doctype html>
<html lang="bn">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    @php($cmsSiteName = $cmsAddonSettings->get('site_name', config('app.name', 'Sirajganj IT')))
    <meta name="theme-color" content="#102f25">
    <meta name="description" content="{{ $cmsAddonSettings->get('site_tagline', 'আপনার ব্যবসার জন্য আধুনিক ওয়েবসাইট ও সফটওয়্যার সলিউশন।') }}">
    <title>@yield('title', $cmsSiteName)</title>
    <style>
        :root{font-family:Inter,ui-sans-serif,system-ui,-apple-system,"Segoe UI",sans-serif;color:#14251e;background:#f7faf8;font-synthesis:none;scroll-behavior:smooth}
        *{box-sizing:border-box}body{margin:0}a{color:inherit;text-decoration:none}.wrap{width:min(1160px,calc(100% - 40px));margin:auto}
        header{background:#fff;border-bottom:1px solid #e7eee9;position:sticky;top:0;z-index:20}.nav{height:76px;display:flex;align-items:center;justify-content:space-between;gap:24px}.brand{font-weight:850;font-size:21px;color:#126746;letter-spacing:-.04em}
        .links{display:flex;align-items:center;gap:25px;color:#53645c;font-size:13px;font-weight:650}.links a:hover{color:#14734e}
        .button{display:inline-flex;align-items:center;justify-content:center;border:0;border-radius:10px;padding:12px 19px;font:inherit;font-size:14px;font-weight:750;cursor:pointer;background:#14734e;color:white;transition:transform .18s,background .18s}.button:hover{background:#0f5d3f;transform:translateY(-1px)}.button.secondary{background:#e8f4ed;color:#146c4c}
        .hero{position:relative;overflow:hidden;padding:100px 0 92px;background:radial-gradient(ellipse at 82% 14%,#c9f1d9 0,transparent 34%),radial-gradient(ellipse at 4% 100%,#e2f4e8 0,transparent 34%),linear-gradient(120deg,#f8fcf9,#edf7f0)}
        .hero:after{content:"";position:absolute;width:390px;height:390px;border:1px solid #c7e5d2;border-radius:50%;right:-100px;bottom:-220px;box-shadow:0 0 0 35px #d9efdf55,0 0 0 70px #d9efdf33}
        .hero-inner{position:relative;z-index:1}.eyebrow{display:inline-flex;align-items:center;gap:8px;color:#17734f;font-size:12px;font-weight:850;letter-spacing:.12em;text-transform:uppercase}.eyebrow:before{content:"";width:22px;height:2px;background:#27a36e}
        .hero h1{max-width:800px;margin:20px 0;font-size:clamp(39px,6.2vw,72px);line-height:1.06;letter-spacing:-.055em;color:#12291f}.hero p{max-width:650px;color:#586a60;font-size:18px;line-height:1.8}.hero-actions{display:flex;gap:12px;flex-wrap:wrap;margin-top:30px}
        section{padding:76px 0}.section-head{display:flex;align-items:end;justify-content:space-between;gap:18px;margin-bottom:30px}.section-head h2{margin:10px 0 0;font-size:clamp(27px,4vw,38px);letter-spacing:-.045em}.muted{color:#697970;line-height:1.7}.grid{display:grid;grid-template-columns:repeat(auto-fit,minmax(250px,1fr));gap:18px}
        .card{background:#fff;border:1px solid #e4ece7;border-radius:17px;padding:25px;box-shadow:0 10px 30px #132b1c08;transition:transform .2s,box-shadow .2s}.card:hover{transform:translateY(-4px);box-shadow:0 18px 38px #132b1c10}.card h3{margin:13px 0 8px;font-size:20px;letter-spacing:-.025em}.card p{color:#64736b;line-height:1.7}.price{font-weight:850;color:#14704d;font-size:20px}.tag{display:inline-block;background:#e8f4ed;color:#146c4c;border-radius:999px;padding:6px 11px;font-size:11px;font-weight:800}
        .steps{display:grid;grid-template-columns:repeat(3,1fr);gap:16px}.step{padding:23px;border:1px solid #e2ebe5;border-radius:15px;background:#fff}.step b{display:grid;place-items:center;width:34px;height:34px;background:#e4f5ea;color:#14734e;border-radius:10px;margin-bottom:14px}
        .contact-section{background:#edf6f0}.form-card{max-width:720px;background:#fff;border:1px solid #e2ebe5;border-radius:17px;padding:28px;box-shadow:0 10px 30px #132b1c08}.field{display:grid;gap:7px;margin:14px 0}.field label{font-size:13px;font-weight:750}.field input,.field select,.field textarea{width:100%;border:1px solid #d6e0da;border-radius:9px;padding:12px 13px;font:inherit;background:#fff}.field textarea{min-height:120px;resize:vertical}
        .notice{padding:13px 16px;border-radius:10px;margin:15px 0;background:#e4f6e8;color:#185735}.errors{background:#fff0ee;color:#8f2f25}.footer{padding:34px 0;background:#102f25;color:#c4d6cc;font-size:13px;line-height:1.8}.footer strong{color:#fff}
        @media(max-width:700px){.links{gap:13px}.links a:nth-child(2){display:none}.nav{height:66px}.hero{padding:68px 0}.section-head{align-items:start;flex-direction:column}.steps{grid-template-columns:1fr}.wrap{width:min(100% - 28px,1160px)}.form-card{padding:19px}}
    </style>
</head>
<body>
<header>
    <nav class="wrap nav">
        <a class="brand" href="{{ route('cms-addons.home') }}">{{ $cmsSiteName }}</a>
        <div class="links">
            @if(config('cms-addons.modules.website_services.enabled'))<a href="{{ route('cms-addons.home') }}#services">সার্ভিস</a>@endif
            @if(config('cms-addons.modules.software_store.enabled'))<a href="{{ route('cms-addons.home') }}#software">সফটওয়্যার</a>@endif
            <a href="{{ route('saas.login') }}">লগইন</a>
            <a class="button" href="{{ route('saas.register') }}">অ্যাকাউন্ট খুলুন</a>
        </div>
    </nav>
</header>
@if(session('payment_error'))<div class="wrap"><div class="notice errors">{{ session('payment_error') }}</div></div>@endif
<main>@yield('content')</main>
<footer class="footer"><div class="wrap"><strong>{{ $cmsSiteName }}</strong><br>{{ $cmsAddonSettings->get('site_tagline', 'আপনার ডিজিটাল ব্যবসার সহযোগী') }}<br>© {{ date('Y') }} {{ $cmsSiteName }}. সর্বস্বত্ব সংরক্ষিত।
@if($cmsAddonSettings->get('contact_phone')) · {{ $cmsAddonSettings->get('contact_phone') }}@endif
@if($cmsAddonSettings->get('contact_email')) · {{ $cmsAddonSettings->get('contact_email') }}@endif
</div></footer>
</body>
</html>
