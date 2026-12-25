@extends('admin.layout')
@section('title', 'Overview')
@section('content')
<div class="page-intro">
    <div><h1>Business overview</h1><p>Manage website services, software orders and customer requests from this single admin panel.</p></div>
    <div class="inline"><a class="button muted" href="{{ route('admin.system-check') }}">System health</a><a class="button muted" href="{{ route('admin.settings.edit') }}">Website settings</a><a class="button" href="{{ route('admin.products.create') }}">+ Add catalog item</a></div>
</div>
<section class="section">
    <h2>Service & software catalog</h2>
    @if($products->isEmpty())<p class="small">এখনো item যোগ করা হয়নি।</p>@else
    <table><thead><tr><th>নাম</th><th>ধরন</th><th>মূল্য</th><th>অবস্থা</th><th>কাজ</th></tr></thead><tbody>
    @foreach($products as $product)<tr><td><strong>{{ $product->name }}</strong><p class="small">{{ $product->summary }}</p></td><td>{{ $product->type }}</td><td>৳{{ number_format($product->price, 2) }}</td><td>{{ $product->is_active ? 'Published' : 'Hidden' }}</td><td><div class="inline"><a class="button muted" href="{{ route('admin.products.edit', $product) }}">Edit</a><form method="post" action="{{ route('admin.products.destroy', $product) }}" onsubmit="return confirm('Delete this item?')">@csrf @method('delete')<button class="button danger" type="submit">Delete</button></form></div></td></tr>@endforeach
    </tbody></table>{{ $products->links() }}@endif
</section>
<section class="section">
    <h2>Software orders & payment verification</h2>
    @if($orders->isEmpty())<p class="small">এখনো কোনো order আসেনি।</p>@else
    <table><thead><tr><th>Order</th><th>Customer</th><th>Payment</th><th>Amount</th><th>Status & fulfillment</th></tr></thead><tbody>
    @foreach($orders as $order)<tr><td><strong>{{ $order->order_number }}</strong><p>{{ $order->product->name }}</p></td><td>{{ $order->customer_name }}<p>{{ $order->customer_email }} · {{ $order->customer_phone }}</p></td><td>{{ strtoupper($order->payment_method) }} / {{ $order->payment_mode }}<p>Reference: {{ $order->transaction_reference ?: '—' }}</p>@if($order->gateway_transaction_id)<p>Gateway TX: {{ $order->gateway_transaction_id }}</p>@endif</td><td>৳{{ number_format($order->amount, 2) }}</td><td><form class="inline" method="post" action="{{ route('admin.orders.update', $order) }}">@csrf @method('patch')<select name="status"><option value="pending" @selected($order->status === 'pending')>Pending</option><option value="confirmed" @selected($order->status === 'confirmed')>Confirmed</option><option value="rejected" @selected($order->status === 'rejected')>Rejected</option></select><input type="text" name="confirmation_reason" minlength="5" maxlength="1000" placeholder="Reason required to confirm"><button type="submit">Save</button></form>@if($order->status === 'confirmed' && $order->download_path)<form method="post" action="{{ route('admin.orders.fulfill', $order) }}" style="margin-top:8px">@csrf<label class="small" for="license-{{ $order->id }}">License key</label><input id="license-{{ $order->id }}" name="license_key" maxlength="2000" placeholder="{{ $order->delivery_email_sent_at ? 'আগের key রেখে resend' : 'Customer license key' }}"><button type="submit">{{ $order->delivery_email_sent_at ? 'Resend delivery' : 'Send delivery' }}</button><p class="small">{{ $order->delivery_email_sent_at ? 'Email sent '.$order->delivery_email_sent_at->format('Y-m-d H:i') : 'Payment confirmed; delivery pending' }}</p></form>@endif</td></tr>@endforeach
    </tbody></table>{{ $orders->links() }}@endif
</section>
<section class="section">
    <h2>Website service requests</h2>
    @if($inquiries->isEmpty())<p class="small">এখনো কোনো service request আসেনি।</p>@else
    <table><thead><tr><th>Customer</th><th>Service / Message</th><th>অবস্থা</th></tr></thead><tbody>
    @foreach($inquiries as $inquiry)<tr><td><strong>{{ $inquiry->name }}</strong><p>{{ $inquiry->email }} · {{ $inquiry->phone }}</p></td><td>{{ $inquiry->product?->name ?: 'General inquiry' }}<p>{{ $inquiry->message }}</p></td><td><form class="inline" method="post" action="{{ route('admin.inquiries.update', $inquiry) }}">@csrf @method('patch')<select name="status"><option value="new" @selected($inquiry->status === 'new')>New</option><option value="contacted" @selected($inquiry->status === 'contacted')>Contacted</option><option value="closed" @selected($inquiry->status === 'closed')>Closed</option></select><button type="submit">Save</button></form></td></tr>@endforeach
    </tbody></table>{{ $inquiries->links() }}@endif
</section>
@endsection
