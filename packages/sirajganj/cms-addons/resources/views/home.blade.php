@extends('cms-addons::layouts.app')

@section('title', 'Sirajganj IT | ওয়েব ও সফটওয়্যার সলিউশন')

@section('content')
@if(session('success'))<div class="wrap"><div class="notice">{{ session('success') }}</div></div>@endif
<section class="hero">
    <div class="wrap">
        <span class="eyebrow">ডিজিটাল সলিউশন, সহজভাবে</span>
        <h1>আপনার ব্যবসার জন্য ওয়েবসাইট ও সফটওয়্যার</h1>
        <p>ওয়েবসাইট তৈরি থেকে শুরু করে ব্যবহার উপযোগী সফটওয়্যার—আপনার পরবর্তী ডিজিটাল পদক্ষেপে আমরা পাশে আছি।</p>
        <div class="hero-actions">
            @if($servicesEnabled)<a class="button" href="#services">সার্ভিস দেখুন</a>@endif
            @if($storeEnabled)<a class="button secondary" href="#software">সফটওয়্যার কিনুন</a>@endif
        </div>
    </div>
</section>

@if($servicesEnabled)
<section id="services">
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
<section id="contact" style="background:#edf5ef">
    <div class="wrap">
        <div class="section-head"><div><span class="eyebrow">যোগাযোগ</span><h2>আপনার প্রজেক্ট নিয়ে কথা বলুন</h2></div></div>
        @if(session('success'))<div class="notice">{{ session('success') }}</div>@endif
        @if($errors->any())<div class="notice errors">{{ $errors->first() }}</div>@endif
        <form class="form-card" method="post" action="{{ route('cms-addons.services.inquire') }}">
            @csrf
            <div class="field"><label for="service-product">কোন সার্ভিসটি দরকার?</label><select id="service-product" name="product_id"><option value="">সার্ভিস নির্বাচন করুন (ঐচ্ছিক)</option>@foreach($services as $service)<option value="{{ $service->id }}">{{ $service->name }}</option>@endforeach</select></div>
            <div class="field"><label for="contact-name">আপনার নাম</label><input id="contact-name" name="name" value="{{ old('name') }}" required maxlength="120"></div>
            <div class="field"><label for="contact-email">ইমেইল</label><input id="contact-email" type="email" name="email" value="{{ old('email') }}" required maxlength="255"></div>
            <div class="field"><label for="contact-phone">ফোন</label><input id="contact-phone" name="phone" value="{{ old('phone') }}" required maxlength="40"></div>
            <div class="field"><label for="contact-message">প্রজেক্টের বিবরণ</label><textarea id="contact-message" name="message" required maxlength="5000">{{ old('message') }}</textarea></div>
            <button class="button" type="submit">রিকোয়েস্ট পাঠান</button>
        </form>
    </div>
</section>
@endif

@if($storeEnabled)
<section id="software">
    <div class="wrap">
        <div class="section-head"><div><span class="eyebrow">ডিজিটাল পণ্য</span><h2>আমাদের সফটওয়্যার</h2></div><p class="muted">অর্ডার করুন, পেমেন্ট দিন, অ্যাডমিন কনফার্মেশন পান</p></div>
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
