<!doctype html>
<html lang="en">
<head><meta charset="utf-8"><meta name="viewport" content="width=device-width, initial-scale=1"><title>Billing · {{ $tenant->name }}</title></head>
<body style="font-family:system-ui,sans-serif;background:#f4f6fa;padding:32px;color:#182230">
<main style="max-width:1050px;margin:auto;background:white;padding:28px;border-radius:16px">
    <p><a href="{{ route('saas.workspace.show', $tenant) }}">← {{ $tenant->name }}</a></p>
    <h1>Subscription & billing</h1>
    @if(session('success'))<p style="color:#176b3a">{{ session('success') }}</p>@endif
    @if(session('billing_error'))<p style="color:#b42318">{{ session('billing_error') }}</p>@endif
    @if($errors->any())<ul style="color:#b42318">@foreach($errors->all() as $error)<li>{{ $error }}</li>@endforeach</ul>@endif
    <section style="padding:16px;background:#f8fafc;border-radius:12px;margin:20px 0">
        <h2>Current subscription</h2>
        <p>Workspace: {{ $tenant->name }} · Status: {{ ucfirst($tenant->status) }}</p>
        <p>Plan: {{ $subscription?->plan?->name ?? $tenant->plan?->name ?? 'Trial' }}</p>
        <p>Subscription status: {{ $subscription?->status ?? 'Not configured' }}</p>
        <p>Current period ends: {{ $subscription?->current_period_ends_at?->toDayDateTimeString() ?? ($tenant->trial_ends_at?->toDayDateTimeString() ?? 'Not set') }}</p>
        @if($subscription?->cancel_at_period_end)
            <p style="color:#8a5a0a;font-weight:600">Cancellation scheduled for {{ $subscription->current_period_ends_at?->toDayDateTimeString() ?? 'the end of the current period' }}. Your workspace remains available until then.</p>
        @elseif($subscription && in_array($subscription->status, ['active', 'trialing'], true))
            <form method="POST" action="{{ route('saas.workspace.billing.cancel', $tenant) }}" style="margin-top:14px;padding-top:14px;border-top:1px solid #e5e7eb">
                @csrf
                <label style="display:block;font-size:13px">Reason for cancellation
                    <textarea required minlength="10" maxlength="500" name="reason" rows="2" style="display:block;width:100%;padding:9px;border:1px solid #d0d5dd;border-radius:7px;margin-top:6px">{{ old('reason') }}</textarea>
                </label>
                <button type="submit" style="margin-top:10px;padding:10px 14px;border:0;border-radius:8px;background:#9d3027;color:white" onclick="return confirm('Schedule cancellation at the end of the current period? Your workspace will remain available until then.')">Cancel at period end</button>
            </form>
        @endif
    </section>
    <h2>Available plans</h2>
    @if(!$gatewayReady)<p style="color:#b54708">Online checkout is unavailable until SSLCommerz sandbox/live credentials are configured by the platform operator.</p>@endif
    <div style="display:grid;grid-template-columns:repeat(auto-fit,minmax(230px,1fr));gap:16px">
        @forelse($plans as $plan)
            <article style="border:1px solid #e5e7eb;border-radius:12px;padding:18px">
                <h3>{{ $plan->name }}</h3>
                <p style="font-size:24px;font-weight:700">৳{{ number_format((float)$plan->price,2) }} <small style="font-size:13px;font-weight:400">/ {{ $plan->billing_cycle }}</small></p>
                <ul>@foreach($plan->features ?? [] as $feature)<li>{{ str($feature)->replace('_',' ')->title() }}</li>@endforeach</ul>
                <form method="POST" action="{{ route('saas.workspace.billing.checkout', [$tenant, $plan]) }}">
                    @csrf
                    <label style="display:block;margin:10px 0;font-size:13px">Billing phone<input required name="phone" type="tel" pattern="\\+?[0-9]{10,15}" value="{{ old('phone') }}" placeholder="01XXXXXXXXX" style="display:block;width:100%;padding:9px;border:1px solid #d0d5dd;border-radius:7px"></label>
                    <button @disabled(!$gatewayReady || (float)$plan->price <= 0) style="padding:10px 14px;border:0;border-radius:8px;background:#172b4d;color:white;opacity:{{ (!$gatewayReady || (float)$plan->price <= 0) ? '.45' : '1' }}">Continue to secure checkout</button>
                </form>
            </article>
        @empty
            <p>No paid SaaS plans are currently available.</p>
        @endforelse
    </div>
    <h2 style="margin-top:32px">Invoices</h2>
    <div style="overflow-x:auto">
        <table style="width:100%;border-collapse:collapse;text-align:left">
            <thead><tr><th style="padding:10px">Invoice</th><th>Amount</th><th>Status</th><th>Due</th><th>Paid</th><th>Action</th></tr></thead>
            <tbody>
            @forelse($invoices as $invoice)
                <tr style="border-top:1px solid #e5e7eb">
                    <td style="padding:10px"> <a href="{{ route('saas.workspace.billing.invoices.show', [$tenant, $invoice]) }}">{{ $invoice->invoice_number }}</a></td>
                    <td>{{ $invoice->currency }} {{ number_format((float)$invoice->amount,2) }}</td>
                    <td>{{ ucfirst($invoice->status) }}</td>
                    <td>{{ $invoice->due_at?->toDateString() ?? '—' }}</td>
                    <td>{{ $invoice->paid_at?->toDateString() ?? '—' }}</td>
                    <td>
                        @if($invoice->status === 'open' && $invoice->period_starts_at && $invoice->subscription?->status === 'active' && ! $invoice->subscription->cancel_at_period_end)
                            <form method="POST" action="{{ route('saas.workspace.billing.invoices.pay', [$tenant, $invoice]) }}">@csrf<button type="submit" style="padding:7px 10px;border:0;border-radius:7px;background:#14734e;color:white">Pay renewal</button></form>
                        @else — @endif
                    </td>
                </tr>
            @empty
                <tr><td colspan="6" style="padding:16px;color:#667085">No invoices yet.</td></tr>
            @endforelse
            </tbody>
        </table>
    </div>
    <p>{{ $invoices->links() }}</p>
</main>
</body>
</html>
