@extends('admin.layout')
@section('title', 'Edit Tenant Product')
@section('content')
<div class="page-intro">
    <div>
        <p><a href="{{ route('admin.workspaces.content', $workspace) }}">{{ $workspace->name }} content</a> / Edit product</p>
        <h1>Edit {{ $product->name }}</h1>
        <p>Changes are restricted to this workspace and written to the content audit log.</p>
    </div>
</div>
<section class="section">
    <form method="POST" action="{{ route('admin.workspaces.content.update', [$workspace, $product->id]) }}">
        @csrf
        @method('PATCH')
        <label class="field">Product name<input name="name" required minlength="3" maxlength="180" value="{{ old('name', $product->name) }}"></label>
        <label class="field">Slug<input name="slug" required maxlength="180" value="{{ old('slug', $product->slug) }}"></label>
        <label class="field">Type<select name="type" required><option value="software" @selected(old('type', $product->type) === 'software')>Software</option><option value="service" @selected(old('type', $product->type) === 'service')>Service</option></select></label>
        <label class="field">Summary<textarea name="summary" required minlength="5" maxlength="2000" rows="3">{{ old('summary', $product->summary) }}</textarea></label>
        <label class="field">Description<textarea name="description" maxlength="30000" rows="7">{{ old('description', $product->description) }}</textarea></label>
        <label class="field">Price (BDT)<input name="price" type="number" min="0" max="999999999" step="0.01" required value="{{ old('price', $product->price) }}"></label>
        <label style="display:flex;gap:8px;align-items:center;margin:14px 0"><input type="hidden" name="is_active" value="0"><input type="checkbox" name="is_active" value="1" @checked((bool) old('is_active', $product->is_active))> Published / visible in storefront</label>
        <div class="inline"><button class="button" type="submit">Save changes</button><a class="button muted" href="{{ route('admin.workspaces.content', $workspace) }}">Cancel</a></div>
    </form>
</section>
@endsection
