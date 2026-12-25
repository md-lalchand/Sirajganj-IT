@extends('cms-addons::layouts.app')

@section('title', 'Sirajganj IT | ওয়েব ও সফটওয়্যার সলিউশন')

@section('content')
@if(session('success'))<div class="wrap"><div class="notice">{{ session('success') }}</div></div>@endif
<section class="hero">
    <div class="wrap hero-inner">
        <span class="eyebrow">আপনার ব্যবসার ডিজিটাল পার্টনার</span>
        <h1>আপনার ব্যবসাকে এগিয়ে নিতে স্মার্ট ডিজিটাল সলিউশন</h1>
        <p>আধুনিক ওয়েবসাইট, কাস্টম সফটওয়্যার এবং SaaS সেবা—পরিকল্পনা থেকে বাস্তবায়ন পর্যন্ত আপনার পাশে আছে Sirajganj IT.</p>
        <div class="hero-actions">
            @if($servicesEnabled)<a class="button" href="#services">আমাদের সার্ভিস দেখুন</a>@endif
            @if($storeEnabled)<a class="button secondary" href="#software">সফটওয়্যার এক্সপ্লোর করুন</a>@endif
            <a class="button secondary" href="{{ route('saas.register') }}">আপনার Workspace তৈরি করুন</a>
        </div>
    </div>
</section>

<section aria-label="আমাদের কাজের ধরন">
    <div class="wrap">
        <div class="section-head"><div><span class="eyebrow">কেন Sirajganj IT</span><h2>শুধু ওয়েবসাইট নয়, সম্পূর্ণ ডিজিটাল সমাধান</h2></div><p class="muted">আপনার লক্ষ্য বুঝে ব্যবহারযোগ্য ও সহজে পরিচালনাযোগ্য প্রযুক্তি তৈরি করি।</p></div>
        <div class="steps">
            <article class="step"><b>01</b><h3>আপনার প্রয়োজন বুঝি</h3><p class="muted">ব্যবসার লক্ষ্য, ব্যবহারকারী এবং কাজের ধরন অনুযায়ী সমাধানের পরিকল্পনা করি।</p></article>
            <article class="step"><b>02</b><h3>পরিকল্পনা ও তৈরি</h3><p class="muted">আধুনিক ডিজাইন ও নির্ভরযোগ্য প্রযুক্তিতে আপনার প্রজেক্ট বাস্তবায়ন করি।</p></article>
            <article class="step"><b>03</b><h3>সাপোর্ট ও উন্নয়ন</h3><p class="muted">প্রয়োজন অনুযায়ী আপডেট, রক্ষণাবেক্ষণ এবং পরবর্তী উন্নয়নে সহযোগিতা করি।</p></article>
        </div>
    </div>
</section>

@if($servicesEnabled)
<section id="services" style="background:#f0f7f2">
    <div class="wrap">
        <div class="section-head"><div><span class="eyebrow">আমাদের কাজ</span><h2>ওয়েব ডেভেলপমেন্ট সার্ভিস</h2></div><p class="muted">আপনার প্রয়োজন অনুযায়ী পরিকল্পিত সলিউশন</p></div>
        <div class="grid">
            @forelse($services as $service)
                <article class="card">
                    <span class="tag">সার্ভিস</span>
                    <h3>{{ $service->name }}</h3>
                    <p>{{ $service->summary }}</p>
                    @if($service->price > 0)<p class="price">৳{{ number_format($service->price, 2) }} থেকে</p>@endif
                    <a class="button secondary" href="#contact">আলোচনা শুরু করুন</a>
                </article>
            @empty
                <p class="muted">সার্ভিসের তথ্য শিগগিরই যোগ করা হবে।</p>
            @endforelse
        </div>
    </div>
</section>
<section id="contact" class="contact-section">
    <div class="wrap">
        <div class="section-head"><div><span class="eyebrow">যোগাযোগ</span><h2>আপনার প্রজেক্ট নিয়ে কথা বলুন</h2></div><p class="muted">আপনার আইডিয়া আমাদের জানান—আমরা যোগাযোগ করব।</p></div>
        @if($errors->any())<div class="notice errors">{{ $errors->first() }}</div>@endif
        <form class="form-card" method="post" action="{{ route('cms-addons.services.inquire') }}">
            @csrf
            <div class="field"><label for="service-product">কোন সার্ভিসটি দরকার?</label><select id="service-product" name="product_id"><option value="">সার্ভিস নির্বাচন করুন (ঐচ্ছিক)</option>@foreach($services as $service)<option value="{{ $service->id }}" @selected(old('product_id') == $service->id)>{{ $service->name }}</option>@endforeach</select></div>
            <div class="field"><label for="contact-name">আপনার নাম</label><input id="contact-name" name="name" value="{{ old('name') }}" required maxlength="120" autocomplete="name"></div>
            <div class="field"><label for="contact-email">ইমেইল</label><input id="contact-email" type="email" name="email" value="{{ old('email') }}" required maxlength="255" autocomplete="email"></div>
            <div class="field"><label for="contact-phone">ফোন</label><input id="contact-phone" name="phone" value="{{ old('phone') }}" required maxlength="40" autocomplete="tel"></div>
            <div class="field"><label for="contact-message">প্রজেক্টের বিবরণ</label><textarea id="contact-message" name="message" required maxlength="5000">{{ old('message') }}</textarea></div>
            <button class="button" type="submit">রিকোয়েস্ট পাঠান</button>
        </form>
    </div>
</section>
@endif

@if($storeEnabled)
<section id="software">
    <div class="wrap">
        <div class="section-head"><div><span class="eyebrow">ডিজিটাল পণ্য</span><h2>আপনার কাজের জন্য সফটওয়্যার</h2></div><p class="muted">প্রয়োজন অনুযায়ী পণ্য বেছে নিয়ে অর্ডার করুন।</p></div>
        <div class="grid">
            @forelse($software as $item)
                <article class="card">
                    <span class="tag">সফটওয়্যার</span><h3>{{ $item->name }}</h3>
                    <p>{{ $item->summary }}</p><p class="price">৳{{ number_format($item->price, 2) }}</p>
                    <a class="button" href="{{ route('cms-addons.orders.create', $item) }}">অর্ডার করুন</a>
                </article>
            @empty
                <p class="muted">সফটওয়্যার ক্যাটালগ শিগগিরই আপডেট হবে।</p>
            @endforelse
        </div>
    </div>
</section>
@endif
@endsection
