@extends('admin.layout')
@section('title', 'Customers')
@section('content')
<div class="page-intro"><div><h1>Customers</h1><p>All registered commercial customers and their account footprint.</p></div></div>
<section class="section">
    <form method="get" class="inline" style="margin-bottom:18px"><input name="q" value="{{ $search }}" placeholder="Search name, email or company" aria-label="Search customers"><button type="submit">Search</button>@if($search)<a class="button muted" href="{{ route('admin.customers.index') }}">Clear</a>@endif</form>
    <table><thead><tr><th>Customer</th><th>Company / Phone</th><th>Account</th><th>Licenses</th><th>Subscriptions</th><th>Joined</th></tr></thead><tbody>
    @forelse($customers as $customer)
        <tr><td><strong><a href="{{ route('admin.customers.show', $customer) }}">{{ $customer->name }}</a></strong><p>{{ $customer->email }}</p></td><td>{{ $customer->company ?: '—' }}<p>{{ $customer->phone ?: '—' }}</p></td><td>{{ $customer->user_id ? 'Registered user #'.$customer->user_id : 'Commercial contact' }}</td><td>{{ $customer->licenses_count }}</td><td>{{ $customer->subscriptions_count }}</td><td>{{ $customer->created_at?->toDateString() }}</td></tr>
    @empty<tr><td colspan="6">No customers found.</td></tr>@endforelse
    </tbody></table>{{ $customers->links() }}
</section>
@endsection