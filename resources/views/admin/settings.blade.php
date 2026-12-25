@extends('admin.layout')
@section('title', 'Site settings')
@section('content')
<h1>Site & payment settings</h1>
<form class="section" method="post" action="{{ route('admin.settings.update') }}">
    @csrf @method('put')
    <h2>Website</h2>
    <div class="field"><label for="site-name">Site name</label><input id="site-name" name="site_name" value="{{ old('site_name', $settings['site_name']) }}" required maxlength="120"></div>
    <div class="field"><label for="tagline">Tagline</label><input id="tagline" name="site_tagline" value="{{ old('site_tagline', $settings['site_tagline']) }}" maxlength="300"></div>
    <div class="field"><label for="email">Contact email</label><input id="email" type="email" name="contact_email" value="{{ old('contact_email', $settings['contact_email']) }}" maxlength="255"></div>
    <div class="field"><label for="phone">Contact phone</label><input id="phone" name="contact_phone" value="{{ old('contact_phone', $settings['contact_phone']) }}" maxlength="40"></div>
    <div class="field"><label for="whatsapp">WhatsApp number</label><input id="whatsapp" name="whatsapp" value="{{ old('whatsapp', $settings['whatsapp']) }}" maxlength="40"></div>

    <h2>Modules</h2>
    <div class="field"><label><input type="checkbox" name="website_services" value="1" @checked(old('website_services', $settings['website_services']))> Website development services enabled</label></div>
    <div class="field"><label><input type="checkbox" name="software_store" value="1" @checked(old('software_store', $settings['software_store']))> Software store enabled</label></div>
    <div class="field"><label><input type="checkbox" name="sslcommerz" value="1" @checked(old('sslcommerz', $settings['sslcommerz']))> SSLCommerz checkout enabled</label>
        <span class="small">Mode: {{ $sslCommerzMode }} · Credentials: {{ $sslCommerzConfigured ? 'configured' : 'missing' }}. Credentials remain in server environment; they are never shown or stored here.</span>
    </div>

    <h2>Manual payment instructions</h2>
    <div class="field"><label for="bkash">bKash</label><input id="bkash" name="payment_bkash" value="{{ old('payment_bkash', $settings['payment_bkash']) }}" maxlength="255"></div>
    <div class="field"><label for="nagad">Nagad</label><input id="nagad" name="payment_nagad" value="{{ old('payment_nagad', $settings['payment_nagad']) }}" maxlength="255"></div>
    <div class="field"><label for="rocket">Rocket</label><input id="rocket" name="payment_rocket" value="{{ old('payment_rocket', $settings['payment_rocket']) }}" maxlength="255"></div>
    <div class="field"><label for="bank">Bank transfer details</label><textarea id="bank" name="payment_bank" maxlength="2000">{{ old('payment_bank', $settings['payment_bank']) }}</textarea></div>
    <button type="submit">Save settings</button> <a class="button muted" href="{{ route('admin.dashboard') }}">Dashboard-এ ফিরুন</a>
</form>
@endsection
