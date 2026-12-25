@extends('admin.layout')

@section('title', 'AI Customer Engagement')

@section('content')
<div class="page-intro">
    <div>
        <h1>AI Customer Engagement</h1>
        <p>Central monitoring for Self-Hosted and SaaS customer messaging. This is part of the existing Admin Control Center.</p>
    </div>
</div>

<div class="grid">
    <section class="section"><span class="small">Channel connections</span><h2>{{ $connections->total() }}</h2></section>
    <section class="section"><span class="small">All conversations</span><h2>{{ $conversationCount }}</h2></section>
    <section class="section"><span class="small">Needs attention</span><h2>{{ $openConversationCount }}</h2></section>
    <section class="section"><span class="small">Knowledge / follow-up rules</span><h2>{{ $knowledgeCount }} / {{ $followUpRuleCount }}</h2></section>
</div>

<section class="section">
    <h2>AI provider configuration</h2>
    <p class="small">Status: <strong>{{ $aiConfigured ? 'Configured' : 'Not configured' }}</strong></p>
    <p class="small">The API key is server-side only. This screen never displays stored access tokens, app secrets or webhook tokens.</p>
    <p class="small">Set AI_ASSISTANT_ENABLED, AI_ASSISTANT_BASE_URL, AI_ASSISTANT_API_KEY and AI_ASSISTANT_MODEL in the deployment environment.</p>
</section>

<section class="section">
    <h2>All channel connections</h2>
    <div style="overflow-x:auto">
        <table>
            <thead><tr><th>Workspace</th><th>Channel</th><th>Connection</th><th>Provider account</th><th>Status</th><th>Conversations</th><th>Last verified</th></tr></thead>
            <tbody>
            @forelse($connections as $connection)
                <tr>
                    <td>{{ $connection->tenant?->name ?? 'Self-Hosted / Global' }}</td>
                    <td>{{ ucfirst($connection->channel) }}</td>
                    <td>{{ $connection->name }}</td>
                    <td>{{ $connection->provider_account_id ?: '—' }}</td>
                    <td>{{ ucfirst($connection->status) }}</td>
                    <td>{{ $connection->conversations_count }}</td>
                    <td>{{ $connection->last_verified_at?->format('Y-m-d H:i') ?: 'Not verified' }}</td>
                </tr>
            @empty
                <tr><td colspan="7">No AI channel connections have been registered.</td></tr>
            @endforelse
            </tbody>
        </table>
    </div>
    {{ $connections->links() }}
</section>

<section class="section">
    <h2>Provider readiness</h2>
    <p class="small">Channel records are not proof of a live integration. Official provider webhook verification, outbound API credentials and delivery checks must pass before any channel can be marked active.</p>
    <p class="small">AI responses remain reviewable drafts. Follow-up rules are not dispatched automatically yet.</p>
</section>
@endsection
