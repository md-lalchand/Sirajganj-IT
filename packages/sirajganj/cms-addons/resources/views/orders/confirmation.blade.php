@extends('cms-addons::layouts.app')

@section('title', 'অর্ডার জমা হয়েছে')

@section('content')
<section><div class="wrap">
    <div class="form-card">
        <span class="eyebrow">অর্ডার জমা হয়েছে</span>
        <h1>{{ $order->product->name }}</h1>
        <p>আপনার অর্ডার নম্বর: <strong>{{ $order->order_number }}</strong></p>
        <p>পরিমাণ: <strong>৳{{ number_format($order->amount, 2) }}</strong></p>
        @if($order->payment_method === 'sslcommerz')
            <p>{{ $order->status === 'confirmed' ? 'SSLCommerz payment যাচাই হয়েছে।' : 'SSLCommerz payment যাচাইয়ের অপেক্ষায়।' }}</p>
        @else
            <p>পেমেন্ট যাচাইয়ের পর admin অর্ডারটি confirm করবেন।</p>
        @endif
        @if(session('payment_error'))<div class="notice errors">{{ session('payment_error') }}</div>@endif
        <span class="tag">স্ট্যাটাস: {{ $order->status }}</span>
        <p><a class="button secondary" href="{{ route('cms-addons.home') }}">হোমে ফিরুন</a></p>
    </div>
</div></section>
@endsection
