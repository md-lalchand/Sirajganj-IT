<!doctype html>
<html lang="en">
<head><meta charset="utf-8"><meta name="viewport" content="width=device-width, initial-scale=1"><title>Products · {{ $tenant->name }}</title></head>
<body style="font-family:system-ui,sans-serif;background:#f4f6fa;padding:32px;color:#182230">
<main style="max-width:1100px;margin:auto;background:white;padding:28px;border-radius:16px">
    <p><a href="{{ route('saas.workspace.show', $tenant) }}">← {{ $tenant->name }}</a></p>
    <h1>Workspace products</h1>
    @if(session('success'))<p style="color:#176b3a">{{ session('success') }}</p>@endif
    <p><a href="{{ route('saas.workspace.products.create', $tenant) }}" style="display:inline-block;background:#172b4d;color:white;padding:10px 16px;border-radius:8px">Add product</a></p>
    <table style="width:100%;border-collapse:collapse;text-align:left">
        <thead><tr><th style="padding:10px">Product</th><th>Type</th><th>Price</th><th>Status</th><th>Actions</th></tr></thead>
        <tbody>
        @forelse($products as $product)
            <tr style="border-top:1px solid #e5e7eb">
                <td style="padding:10px">{{ $product->name }}<br><small>{{ $product->slug }}</small></td>
                <td>{{ ucfirst($product->type) }}</td>
                <td>৳{{ number_format((float) $product->price, 2) }}</td>
                <td>{{ $product->is_active ? 'Active' : 'Hidden' }}</td>
                <td>
                    <a href="{{ route('saas.workspace.products.edit', [$tenant, $product->slug]) }}">Edit</a>
                    <form method="POST" action="{{ route('saas.workspace.products.destroy', [$tenant, $product->slug]) }}" style="display:inline" onsubmit="return confirm('Delete this product?')">
                        @csrf @method('DELETE') <button>Delete</button>
                    </form>
                </td>
            </tr>
        @empty
            <tr><td colspan="5" style="padding:20px;color:#667085">No products in this workspace yet.</td></tr>
        @endforelse
        </tbody>
    </table>
    <p>{{ $products->links() }}</p>
</main>
</body>
</html>
