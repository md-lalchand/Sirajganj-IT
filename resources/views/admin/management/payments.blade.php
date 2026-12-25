@extends('admin.layout')
@section('title', 'Payments')
@section('content')
<div class="page-intro"><div><h1>Payments & Transactions</h1><p>Read-only payment ledger. Gateway payment status is not manually editable here.</p></div></div>
<section class="section">
    <form method="get" class="inline" style="margin-bottom:18px"><input name="q" value="{{ $search }}" placeholder="Search transaction, validation ID or gateway" aria-label="Search payments"><button type="submit">Search</button>@if($search)<a class="button muted" href="{{ route('admin.payments.index') }}">Clear</a>@endif</form>
    <table><thead><tr><th>Transaction</th><th>Customer / Workspace</th><th>Gateway</th><th>Amount</th><th>Status</th><th>Paid</th></tr></thead><tbody>
    @forelse($payments as $payment)
        <tr><td><strong>{{ $payment->transaction_id ?: '—' }}</strong><p>Validation: {{ $payment->validation_id ?: '—' }}</p><p>Invoice: {{ $payment->invoice?->invoice_number ?: '—' }}</p></td><td>{{ $payment->invoice?->customer?->name ?: '—' }}<p>{{ $payment->invoice?->subscription?->tenant?->name ?: 'Self-hosted / no workspace' }}</p></td><td>{{ strtoupper($payment->gateway) }}</td><td>{{ $payment->currency }} {{ number_format((float) $payment->amount, 2) }}</td><td>{{ strtoupper($payment->status) }}</td><td>{{ $payment->paid_at?->format('Y-m-d H:i') ?: '—' }}</td></tr>
    @empty<tr><td colspan="6">No payment records found.</td></tr>@endforelse
    </tbody></table>{{ $payments->links() }}
</section>
@endsection