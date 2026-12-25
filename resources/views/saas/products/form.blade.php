<!doctype html>
<html lang="en">
<head><meta charset="utf-8"><meta name="viewport" content="width=device-width, initial-scale=1"><title>{{ $product ? 'Edit' : 'Add' }} product · {{ $tenant->name }}</title></head>
<body style="font-family:system-ui,sans-serif;background:#f4f6fa;padding:32px;color:#182230">
<main style="max-width:760px;margin:auto;background:white;padding:28px;border-radius:16px">
    <p><a href="{{ route('saas.workspace.products.index', $tenant) }}">← Products</a></p>
    <h1>{{ $product ? 'Edit product' : 'Add product' }}</h1>
    @if($errors->any())<ul style="color:#b42318">@foreach($errors->all() as $error)<li>{{ $error }}</li>@endforeach</ul>@endif
    <form method="POST" action="{{ $product ? route('saas.workspace.products.update', [$tenant, $product->slug]) : route('saas.workspace.products.store', $tenant) }}">
        @csrf
        @if($product) @method('PUT') @endif
        <p><label>Name<br><input required name="name" maxlength="160" value="{{ old('name', $product?->name) }}" style="width:100%;padding:11px"></label></p>
        <p><label>Slug (optional)<br><input name="slug" value="{{ old('slug', $product?->slug) }}" style="width:100%;padding:11px"></label></p>
        <p><label>Type<br><select name="type" style="padding:11px"><option value="software" @selected(old('type', $product?->type) === 'software')>Software</option><option value="service" @selected(old('type', $product?->type) === 'service')>Service</option></select></label></p>
        <p><label>Summary<br><input required name="summary" maxlength="500" value="{{ old('summary', $product?->summary) }}" style="width:100%;padding:11px"></label></p>
        <p><label>Description<br><textarea name="description" rows="5" style="width:100%;padding:11px">{{ old('description', $product?->description) }}</textarea></label></p>
        <p><label>Price (BDT)<br><input required type="number" min="0" step="0.01" name="price" value="{{ old('price', $product?->price ?? '0.00') }}" style="width:100%;padding:11px"></label></p>
        <p><label><input type="checkbox" name="is_active" value="1" @checked(old('is_active', $product?->is_active ?? true))> Published</label></p>
        <button style="padding:12px 18px;background:#172b4d;color:white;border:0;border-radius:8px">Save product</button>
    </form>
</main>
</body>
</html>
