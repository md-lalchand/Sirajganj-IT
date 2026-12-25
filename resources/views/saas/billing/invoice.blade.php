<!doctype html>
<html lang="en">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title>Invoice {{ $invoice->invoice_number }} · Sirajganj-IT</title>
    <style>
        body{font-family:Arial,sans-serif;background:#f3f5f8;color:#182230;margin:0;padding:32px}
        .sheet{max-width:800px;margin:auto;background:#fff;padding:42px;border:1px solid #e5e7eb}
        .top,.totals{display:flex;justify-content:space-between;gap:24px}.muted{color:#667085}
        table{width:100%;border-collapse:collapse;margin:32px 0}th,td{text-align:left;padding:14px;border-bottom:1px solid #e5e7eb}
        .right{text-align:right}.status{font-weight:bold;text-transform:uppercase}
        .actions{max-width:800px;margin:0 auto 16px;display:flex;justify-content:space-between}
        button,a{padding:10px 14px;border:1px solid #d0d5dd;border-radius:7px;background:#fff;color:#182230;text-decoration:none;cursor:pointer}
        @media print{body{background:#fff;padding:0}.sheet{border:0;max-width:none;padding:20px}.actions{display:none}}
    </style>
</head>
<body>
<div class="actions">
    <a href="{{ route('saas.workspace.billing', $tenant) }}">← Back to billing</a>
    <div style="display:flex;gap:8px">
        @if($invoice->status === 'open' && $invoice->period_starts_at && $invoice->subscription?->status === 'active' && ! $invoice->subscription->cancel_at_period_end)
            <form method="POST" action="{{ route('saas.workspace.billing.invoices.pay', [$tenant, $invoice]) }}">@csrf<button type="submit">Pay renewal</button></form>
        @endif
        <button type="button" onclick="window.print()">Print / Save as PDF</button>
    </div>
</div>
<main class="sheet">
    <div class="top">
        <div><h1>INVOICE</h1><strong>Sirajganj-IT</strong><p class="muted">Commercial subscription billing</p></div>
        <div class="right"><h2>{{ $invoice->invoice_number }}</h2><p class="status">{{ $invoice->status }}</p><p class="muted">Issued {{ $invoice->created_at?->toFormattedDateString() }}</p></div>
    </div>
    <hr>
    <div class="top" style="margin-top:28px">
        <div><strong>Bill to</strong><p>{{ $invoice->customer?->name }}</p><p>{{ $invoice->customer?->email }}</p><p>{{ $invoice->customer?->phone }}</p></div>
        <div class="right"><strong>Workspace</strong><p>{{ $tenant->name }}</p><p class="muted">Due: {{ $invoice->due_at?->toFormattedDateString() ?? '—' }}</p><p class="muted">Paid: {{ $invoice->paid_at?->toFormattedDateString() ?? '—' }}</p></div>
    </div>
    <table>
        <thead><tr><th>Description</th><th class="right">Qty</th><th class="right">Amount</th></tr></thead>
        <tbody>
        @forelse($invoice->line_items ?? [] as $item)
            <tr><td>{{ $item['description'] ?? 'Subscription' }}</td><td class="right">{{ $item['quantity'] ?? 1 }}</td><td class="right">{{ $invoice->currency }} {{ number_format((float)($item['amount'] ?? 0),2) }}</td></tr>
        @empty
            <tr><td>Subscription</td><td class="right">1</td><td class="right">{{ $invoice->currency }} {{ number_format((float)$invoice->amount,2) }}</td></tr>
        @endforelse
        </tbody>
    </table>
    <div class="totals"><div class="muted">Thank you for your business.</div><div class="right"><h2>Total: {{ $invoice->currency }} {{ number_format((float)$invoice->amount,2) }}</h2><p class="status">{{ $invoice->status }}</p></div></div>
    @if($invoice->payments->isNotEmpty())
        <h3>Payment reference</h3>
        @foreach($invoice->payments as $payment)
            <p class="muted">{{ $payment->gateway }} · {{ $payment->transaction_id }} · {{ strtoupper($payment->status) }}</p>
        @endforeach
    @endif
</main>
</body>
</html>
