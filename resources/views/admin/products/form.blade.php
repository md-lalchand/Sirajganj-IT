@extends('admin.layout')
@section('title', $product->exists ? 'Item edit' : 'Add item')
@section('content')
<h1>{{ $product->exists ? 'Item edit করুন' : 'নতুন item যোগ করুন' }}</h1>
<section class="section">
    <form method="post" enctype="multipart/form-data" action="{{ $product->exists ? route('admin.products.update', $product) : route('admin.products.store') }}">
        @csrf
        @if($product->exists)@method('put')@endif
        <div class="field"><label for="name">নাম</label><input id="name" name="name" value="{{ old('name', $product->name) }}" required maxlength="160"></div>
        <div class="field"><label for="type">ধরন</label><select id="type" name="type" required><option value="service" @selected(old('type', $product->type ?: 'service') === 'service')>Website service</option><option value="software" @selected(old('type', $product->type) === 'software')>Software</option></select></div>
        <div class="field"><label for="summary">সংক্ষিপ্ত বিবরণ</label><textarea id="summary" name="summary" required maxlength="500">{{ old('summary', $product->summary) }}</textarea></div>
        <div class="field"><label for="description">বিস্তারিত (ঐচ্ছিক)</label><textarea id="description" name="description" maxlength="12000">{{ old('description', $product->description) }}</textarea></div>
        <div class="field"><label for="price">মূল্য (৳)</label><input id="price" type="number" step="0.01" min="0" name="price" value="{{ old('price', $product->price ?? '0.00') }}" required></div>
        <div class="field"><label for="download">Software file (software item-এর জন্য আবশ্যক, সর্বোচ্চ 50 MB)</label><input id="download" type="file" name="download" accept=".zip,.exe,.msi,.dmg,.apk,.pdf"><span class="small">Allowed: ZIP, EXE, MSI, DMG, APK, PDF. ফাইল private storage-এ থাকবে এবং confirmed order ছাড়া download করা যাবে না.</span>
            @if($product->download_filename)<span class="small">বর্তমান file: {{ $product->download_filename }}</span>@endif
        </div>
        <div class="field"><label><input type="checkbox" name="is_active" value="1" @checked(old('is_active', $product->exists ? $product->is_active : true))> Published</label></div>
        <button type="submit">Save</button> <a class="button muted" href="{{ route('admin.dashboard') }}">ফিরে যান</a>
    </form>
</section>
@endsection
