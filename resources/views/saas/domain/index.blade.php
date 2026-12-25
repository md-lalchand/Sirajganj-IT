@extends('saas.layouts.workspace')

@section('title', 'Custom domain')

@section('content')
<div class="intro">
    <h1>Custom domain</h1>
    <p>Connect a domain you control to this workspace. Ownership verification is separate from DNS routing and TLS setup.</p>
</div>

<section class="panel">
    <h2>Domain ownership</h2>
    @if($tenant->custom_domain_verified_at)
        <div class="notice">Verified: <strong>{{ $tenant->custom_domain }}</strong> · {{ $tenant->custom_domain_verified_at->toDayDateTimeString() }}</div>
    @elseif($tenant->custom_domain)
        <div class="notice error">Pending verification: <strong>{{ $tenant->custom_domain }}</strong></div>
    @else
        <p class="muted">No custom domain has been requested for this workspace.</p>
    @endif

    <form method="POST" action="{{ route('saas.workspace.domain.store', $tenant) }}" class="field">
        @csrf
        <label for="custom_domain">Custom domain</label>
        <input id="custom_domain" name="custom_domain" type="text" required maxlength="253" value="{{ old('custom_domain', $tenant->custom_domain) }}" placeholder="shop.example.com">
        <button class="primary" type="submit">Save domain and generate DNS proof</button>
    </form>

    @if($tenant->custom_domain && !$tenant->custom_domain_verified_at && $tenant->custom_domain_verification_token)
        <div class="panel">
            <h2>Add this DNS TXT record</h2>
            <p><strong>Record type:</strong> TXT</p>
            <p><strong>Name / Host:</strong> _sirajganj-it-verification.{{ $tenant->custom_domain }}</p>
            <p><strong>Value:</strong></p>
            <code style="display:block;overflow-wrap:anywhere;padding:12px;background:#f4f7f5;border-radius:8px">sirajganj-it-verification={{ $tenant->custom_domain_verification_token }}</code>
            <p class="muted">Challenge expires: {{ $tenant->custom_domain_verification_expires_at?->toDayDateTimeString() }}</p>
            <form method="POST" action="{{ route('saas.workspace.domain.verify', $tenant) }}">
                @csrf
                <button class="primary" type="submit">Verify DNS ownership</button>
            </form>
        </div>
    @endif
</section>

<section class="panel">
    <h2>DNS routing and TLS</h2>
    <p>After ownership is verified, point the domain to the hosting destination provided by the platform operator. Configure and test HTTPS/TLS at the hosting layer before using the domain publicly.</p>
    <p class="muted">This screen verifies ownership only. It does not provision DNS records, issue certificates, or claim that TLS is ready.</p>
</section>
@endsection
