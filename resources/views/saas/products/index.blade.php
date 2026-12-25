@extends('saas.layouts.workspace')

@section('title', 'Products & services')

@section('content')
<div class="intro" style="display:flex;justify-content:space-between;align-items:end;gap:14px;flex-wrap:wrap">
    <div><h1>Products & Services</h1><p>Manage the items published in your workspace.</p></div>
    <a class="button" href="{{ route('saas.workspace.products.create', $tenant) }}">+ Add product</a>
</div>
<section class="panel">
    <div class="table-wrap"><table>
        <thead><tr><th>Product</th><th>Type</th><th>Price</th><th>Status</th><th>Actions</th></tr></thead>
        <tbody>
        @forelse($products as $product)
            <tr>
                <td><strong>{{ $product->name }}</strong><br><small class="muted">{{ $product->slug }}</small></td>
                <td>{{ ucfirst($product->type) }}</td>
                <td>৳{{ number_format((float) $product->price, 2) }}</td>
                <td><span class="badge {{ $product->is_active ? '' : 'warning' }}">{{ $product->is_active ? 'Active' : 'Hidden' }}</span></td>
                <td><div class="inline"><a class="button secondary" href="{{ route('saas.workspace.products.edit', [$tenant, $product->slug]) }}">Edit</a>
                    <form method="POST" action="{{ route('saas.workspace.products.destroy', [$tenant, $product->slug]) }}" onsubmit="return confirm('Delete this product?')">
                        @csrf @method('DELETE') <button type="submit" style="background:#a73531">Delete</button>
                    </form></div></td>
            </tr>
        @empty
            <tr><td colspan="5" class="muted">No products in this workspace yet. Add your first product to get started.</td></tr>
        @endforelse
        </tbody>
    </table></div>
    <div style="margin-top:16px">{{ $products->links() }}</div>
</section>
@endsection
