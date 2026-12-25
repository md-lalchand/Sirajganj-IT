@extends('admin.layout')
@section('title', 'Invoices')
@section('content')
<div class="page-intro"><div><h1>Invoices</h1><p>Central invoice register across SaaS subscriptions and self-hosted sales.</p></div></div>
<section class="section">
    <form method="get" class="inline" style="margin-bottom:18px"><input name="q" value="{{ $search }}" placeholder="Search invoice number, customer or email" aria-label="Search invoices"><button type="submit">Search</button>@if($search)<a class="button muted" href="{{ route('admin.invoices.index') }}">Clear</a>@endif</form>
    <table><thead><tr><th>Invoice</th><th>Customer</th><th>Workspace</th><th>Amount</th><th>Status</th><th>Due / Paid</th><th>Payments</th></tr></thead><tbody>
    @forelse($invoices as $invoice)
        <tr><td><strong>{{ $invoice->invoice_number }}</strong><p>{{ $invoice->created_at?->toDateString() }}</p></td><td>{{ $invoice->customer?->name ?: '—' }}<p>{{ $invoice->customer?->email }}</p></td><td>{{ $invoice->subscription?->tenant?->name ?: '—' }}</td><td>{{ $invoice->currency }} {{ number_format((float) $invoice->amount, 2) }}</td><td>{{ strtoupper($invoice->status) }}</td><td>Due: {{ $invoice->due_at?->toDateString() ?: '—' }}<p>Paid: {{ $invoice->paid_at?->toDateString() ?: '—' }}</p></td><td>{{ $invoice->payments->count() }}</td></tr>
    @empty<tr><td colspan="7">No invoices found.</td></tr>@endforelse
    </tbody></table>{{ $invoices->links() }}
</section>
@endsection