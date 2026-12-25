@extends('admin.layout')
@section('title', 'Workspace Content')
@section('content')
<div class="page-intro">
    <div>
        <p><a href="{{ route('admin.workspaces.show', $workspace) }}">{{ $workspace->name }}</a> / Tenant content</p>
        <h1>{{ $workspace->name }} · Content</h1>
        <p>Manage products for this workspace. Every change is tenant-scoped and recorded in the content audit history.</p>
    </div>
</div>

<section class="section">
    <div class="grid">
        <div><span class="small">Workspace</span><p>{{ $workspace->name }} ({{ $workspace->slug }})</p></div>
        <div><span class="small">Products</span><p>{{ number_format($productCount) }}</p></div>
        <div><span class="small">Domain</span><p>{{ $workspace->custom_domain ?: 'Platform subdomain' }}</p></div>
    </div>
</section>

<section class="section">
    <form method="GET" action="{{ route('admin.workspaces.content', $workspace) }}" style="display:flex;gap:10px;flex-wrap:wrap;margin-bottom:18px">
        <input type="search" name="q" value="{{ $search }}" placeholder="Search product name, slug or type" style="min-width:260px;padding:10px;border:1px solid #d0d5dd;border-radius:8px">
        <button type="submit" class="button">Search</button>
        @if($search !== '')<a class="button secondary" href="{{ route('admin.workspaces.content', $workspace) }}">Clear</a>@endif
    </form>

    <div class="table-wrap">
        <table>
            <thead><tr><th>Product</th><th>Slug</th><th>Type</th><th>Price</th><th>Visibility</th><th>Created</th><th>Action</th></tr></thead>
            <tbody>
            @forelse($products as $product)
                <tr>
                    <td><strong>{{ $product->name }}</strong><br><span class="small">{{ \Illuminate\Support\Str::limit($product->summary, 90) }}</span></td>
                    <td>{{ $product->slug }}</td>
                    <td>{{ ucfirst($product->type) }}</td>
                    <td>{{ number_format((float) $product->price, 2) }}</td>
                    <td>{{ $product->is_active ? 'Published' : 'Hidden' }}</td>
                    <td>{{ $product->created_at?->toDateString() ?: '—' }}</td>
                    <td><a class="button muted" href="{{ route('admin.workspaces.content.edit', [$workspace, $product->id]) }}">Edit</a></td>
                </tr>
            @empty
                <tr><td colspan="7">No products found for this workspace.</td></tr>
            @endforelse
            </tbody>
        </table>
    </div>
    {{ $products->links() }}
</section>

<section class="section">
    <h2>Recent content audit events</h2>
    <div class="table-wrap"><table><thead><tr><th>Time</th><th>Action</th><th>Product</th><th>Admin</th></tr></thead><tbody>
    @forelse($events as $event)
        <tr><td>{{ $event->created_at->toDayDateTimeString() }}</td><td>{{ str_replace('_', ' ', ucfirst($event->action)) }}</td><td>{{ $event->product?->name ?? 'Deleted product' }}</td><td>{{ $event->actor?->name ?? 'System' }}</td></tr>
    @empty<tr><td colspan="4">No content changes recorded yet.</td></tr>@endforelse
    </tbody></table></div>

</section>
@endsection
