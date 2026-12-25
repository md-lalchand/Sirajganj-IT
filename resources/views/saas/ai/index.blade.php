@extends('saas.layouts.workspace')

@section('title', 'AI Customer Engagement')

@section('content')
<div class="intro">
    <h1>AI Customer Engagement</h1>
    <p>Manage customer conversations, channel endpoints, business knowledge and follow-up rules from this workspace.</p>
</div>
<div class="grid">
    <article class="stat"><small>Connected channels</small><strong>{{ $connections->where('status', 'active')->count() }} / {{ $connections->count() }}</strong></article>
    <article class="stat"><small>Open conversations</small><strong>{{ $conversations->total() }}</strong></article>
    <article class="stat"><small>Knowledge entries</small><strong>{{ $knowledgeItems->count() }}</strong></article>
    <article class="stat"><small>AI provider</small><strong style="font-size:17px">{{ $aiConfigured ? 'Configured' : 'Not configured' }}</strong></article>
</div>

@if(session('new_webhook_token'))
<section class="panel">
    <h2>Webhook token — copy now</h2>
    <p class="muted">This token is shown only once. Store it securely in your channel bridge. Do not publish it in browser code.</p>
    <code style="display:block;overflow-wrap:anywhere;padding:12px;background:#f1f5f2;border-radius:8px">{{ session('new_webhook_token') }}</code>
    <p class="muted">Inbound endpoint: <code>{{ url('/api/v1/ai/inbound/{connection}') }}</code></p>
</section>
@endif

<section class="panel">
    <h2>Channel connections</h2>
    <p class="muted">Supported channel records: Facebook Messenger, WhatsApp, Instagram, Telegram and Website Chat. A channel is not live until its official provider webhook and outbound credentials are verified.</p>
    <div class="table-wrap"><table><thead><tr><th>Channel</th><th>Name</th><th>Account ID</th><th>Status</th><th>Conversations</th></tr></thead><tbody>
    @forelse($connections as $connection)
        <tr><td>{{ $availableChannels[$connection->channel] ?? $connection->channel }}</td><td>{{ $connection->name }}</td><td>{{ $connection->provider_account_id ?: '—' }}</td><td><span class="badge {{ $connection->status === 'active' ? '' : 'warning' }}">{{ ucfirst($connection->status) }}</span></td><td>{{ $connection->conversations_count }}</td></tr>
    @empty<tr><td colspan="5">No channel connections configured.</td></tr>@endforelse
    </tbody></table></div>
    <form method="POST" action="{{ route('saas.workspace.ai.channels.store', $tenant) }}" style="margin-top:20px">
        @csrf
        <div class="grid">
            <label class="field"><span>Channel</span><select name="channel" required><option value="">Select channel</option>@foreach($availableChannels as $key => $label)<option value="{{ $key }}">{{ $label }}</option>@endforeach</select></label>
            <label class="field"><span>Connection name</span><input name="name" required maxlength="120" placeholder="Main Facebook Page"></label>
            <label class="field"><span>Provider account / page ID</span><input name="provider_account_id" maxlength="190"></label>
            <label class="field"><span>Access token (optional now)</span><input name="access_token" type="password" autocomplete="new-password"></label>
            <label class="field"><span>App secret (optional now)</span><input name="app_secret" type="password" autocomplete="new-password"></label>
        </div>
        <button class="primary" type="submit">Create channel endpoint</button>
    </form>
</section>

<section class="panel">
    <h2>Unified inbox</h2>
    <div class="table-wrap"><table><thead><tr><th>Customer</th><th>Channel</th><th>Last message</th><th>Status</th><th>Action</th></tr></thead><tbody>
    @forelse($conversations as $conversation)
        <tr><td>{{ $conversation->customer_name ?: $conversation->customer_identifier ?: 'Unknown customer' }}</td><td>{{ $availableChannels[$conversation->channel] ?? $conversation->channel }}</td><td>{{ $conversation->last_message_at?->diffForHumans() ?: '—' }}</td><td><span class="badge">{{ str_replace('_', ' ', ucfirst($conversation->status)) }}</span></td><td><a class="button secondary" href="{{ route('saas.workspace.ai.conversations.show', [$tenant, $conversation]) }}">Open</a></td></tr>
    @empty<tr><td colspan="5">No conversations received yet.</td></tr>@endforelse
    </tbody></table></div>
    {{ $conversations->links() }}
</section>

<div class="grid">
    <section class="panel">
        <h2>AI business knowledge</h2>
        <p class="muted">Add accurate policies, service details, opening hours, delivery terms and FAQs. Active catalogue prices are also included in AI context.</p>
        @foreach($knowledgeItems as $item)
            <div style="padding:10px 0;border-bottom:1px solid #edf1ee"><strong>{{ $item->title }}</strong><p class="muted" style="margin:4px 0">{{ \Illuminate\Support\Str::limit($item->content, 140) }}</p>
                <form method="POST" action="{{ route('saas.workspace.ai.knowledge.delete', [$tenant, $item]) }}">@csrf @method('DELETE')<button class="button secondary" type="submit">Delete</button></form>
            </div>
        @endforeach
        <form method="POST" action="{{ route('saas.workspace.ai.knowledge.store', $tenant) }}" style="margin-top:14px">@csrf
            <label class="field"><span>Title</span><input name="title" required maxlength="180"></label>
            <label class="field"><span>Business information</span><textarea name="content" required minlength="10" maxlength="20000" rows="5" style="width:100%;border:1px solid #d5e0d9;border-radius:8px;padding:10px"></textarea></label>
            <button class="primary" type="submit">Save knowledge</button>
        </form>
    </section>
    <section class="panel">
        <h2>Automated follow-up rules</h2>
        <p class="muted">Rules are saved disabled. Sending is intentionally blocked until a channel's official outbound API is integrated and verified.</p>
        @foreach($followUpRules as $rule)
            <p><strong>{{ $rule->name }}</strong><br><small class="muted">{{ $rule->delay_minutes }} minutes · {{ $rule->is_active ? 'Enabled' : 'Disabled' }}</small></p>
        @endforeach
        <form method="POST" action="{{ route('saas.workspace.ai.followups.store', $tenant) }}">@csrf
            <label class="field"><span>Rule name</span><input name="name" required maxlength="120" placeholder="Follow up unanswered inquiry"></label>
            <label class="field"><span>Delay (minutes)</span><input name="delay_minutes" type="number" min="15" max="43200" value="1440" required></label>
            <label class="field"><span>Message template</span><textarea name="message_template" required minlength="5" maxlength="2000" rows="4" style="width:100%;border:1px solid #d5e0d9;border-radius:8px;padding:10px" placeholder="Hello @{{customer_name}}, can we help you with anything?"></textarea></label>
            <button class="primary" type="submit">Save disabled rule</button>
        </form>
    </section>
</div>
@endsection
