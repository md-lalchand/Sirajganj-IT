@extends('cms-addons::layouts.app')

@section('title', 'অর্ডার | '.$product->name)

@section('content')
<section><div class="wrap">
    <span class="eyebrow">সফটওয়্যার অর্ডার</span><h1>{{ $product->name }}</h1>
    <p class="muted">{{ $product->summary }}</p>
    <p class="price">মোট: ৳{{ number_format($product->price, 2) }}</p>
    @if($errors->any())<div class="notice errors">{{ $errors->first() }}</div>@endif
    <form class="form-card" method="post" action="{{ route('cms-addons.orders.store', $product) }}">
        @csrf
        <div class="field"><label for="customer-name">আপনার নাম</label><input id="customer-name" name="customer_name" value="{{ old('customer_name') }}" required maxlength="120"></div>
        <div class="field"><label for="customer-email">ইমেইল</label><input id="customer-email" type="email" name="customer_email" value="{{ old('customer_email') }}" required maxlength="255"></div>
        <div class="field"><label for="customer-phone">ফোন</label><input id="customer-phone" name="customer_phone" value="{{ old('customer_phone') }}" required maxlength="40"></div>
        <div class="field"><label for="payment-mode">পেমেন্ট ধরন</label><select id="payment-mode" name="payment_mode" required><option value="online" @selected(old('payment_mode', 'online') === 'online')>অনলাইন ট্রান্সফার</option><option value="offline" @selected(old('payment_mode') === 'offline')>অফলাইন / ব্যাংক ডিপোজিট</option></select></div>
        <div class="field"><label for="payment-method">পেমেন্ট মাধ্যম</label><select id="payment-method" name="payment_method" required>
            <option value="sslcommerz" @selected(old('payment_method') === 'sslcommerz') @disabled(!$sslCommerzReady)>SSLCommerz ({{ strtoupper($sslCommerzMode) }}){{ $sslCommerzReady ? '' : ' — credential configure করা হয়নি' }}</option>
            <option value="bkash" @selected(old('payment_method') === 'bkash')>bKash</option>
            <option value="nagad" @selected(old('payment_method') === 'nagad')>Nagad</option>
            <option value="rocket" @selected(old('payment_method') === 'rocket')>Rocket</option>
            <option value="bank" @selected(old('payment_method') === 'bank')>Bank</option>
        </select></div>
        <div class="payment-note">
            <strong>পেমেন্ট নির্দেশনা</strong>
            <div>bKash: {{ $paymentInstructions['bkash'] ?: 'নম্বর সেট করা হয়নি—অর্ডারের আগে admin-এর সাথে যোগাযোগ করুন।' }}</div>
            <div>Nagad: {{ $paymentInstructions['nagad'] ?: 'নম্বর সেট করা হয়নি—অর্ডারের আগে admin-এর সাথে যোগাযোগ করুন।' }}</div>
            <div>Rocket: {{ $paymentInstructions['rocket'] ?: 'নম্বর সেট করা হয়নি—অর্ডারের আগে admin-এর সাথে যোগাযোগ করুন।' }}</div>
            <div>Bank: {{ $paymentInstructions['bank'] ?: 'ব্যাংক তথ্য সেট করা হয়নি—অর্ডারের আগে admin-এর সাথে যোগাযোগ করুন।' }}</div>
            <small>SSLCommerz checkout gateway-তে redirect করবে। bKash/Nagad/Rocket/Bank transfer-এর Transaction ID দিন। Offline payment admin যাচাই করবেন।</small>
        </div>
        <div class="field"><label for="transaction-reference">Transaction ID / Deposit reference (manual online transfer-এ আবশ্যক)</label><input id="transaction-reference" name="transaction_reference" value="{{ old('transaction_reference') }}" maxlength="120"></div>
        <button class="button" type="submit">অর্ডার জমা দিন</button>
    </form>
</div></section>
<script>
    const paymentMode = document.getElementById('payment-mode');
    const paymentMethod = document.getElementById('payment-method');
    const transactionReference = document.getElementById('transaction-reference');
    const syncReference = () => {
        transactionReference.required = paymentMode.value === 'online' && paymentMethod.value !== 'sslcommerz';
    };
    paymentMode.addEventListener('change', syncReference);
    paymentMethod.addEventListener('change', syncReference);
    syncReference();
</script>
@endsection
