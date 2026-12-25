@extends('saas.layouts.workspace')

@section('title', 'Conversation')

@section('content')
<div class="intro"><p><a href="{{ route('saas.workspace.ai.index', $tenant) }}">AI Customer Engagement</a></p><h1>{{ $conversation->customer_name ?: $conversation->customer_identifier ?: 'Customer conversation' }}</h1><p>{{ ucfirst($conversation->channel) }} · {{ $conversation->external_conversation_id }}</p></div>
<section class="panel">
    @foreach($conversation->messages as $message)
        <article style="max-width:820px;margin:12px 0 12px {{ $message->direction === 'outbound' ? 'auto' : '0' }};padding:15px;border:1px solid #e4ebe6;border-radius:12px;background:{{ $message->direction === 'outbound' ? '#edf7f0' : '#fff' }}">
            <div style="display:flex;justify-content:space-between;gap:12px"><strong>{{ ucfirst($message->sender_type) }} {{ $message->ai_generated ? '· AI draft' : '' }}</strong><small class="muted">{{ $message->created_at->diffForHumans() }} · {{ $message->status }}{{ $message->failure_reason ? " · ".$message->failure_reason : "" }}</small></div>
            <p style="white-space:pre-wrap">{{ $message->body }}</p>
            @if($message->direction === 'outbound' && $message->status === 'draft')
                <form method="POST" action="{{ route('saas.workspace.ai.conversations.messages.send', [$tenant, $conversation, $message]) }}">
                    @csrf
                    <button class="primary" type="submit">Approve & send</button>
                </form>
            @endif
        </article>
    @endforeach
</section>
<section class="panel">
    <h2>Write a reply</h2>
    <p class="muted">Replies are saved as drafts only. They are not sent until the official channel adapter is connected and verified.</p>
    <form method="POST" action="{{ route('saas.workspace.ai.conversations.reply', [$tenant, $conversation]) }}">@csrf
        <label class="field"><span>Message</span><textarea name="body" required maxlength="4000" rows="5" style="width:100%;border:1px solid #d5e0d9;border-radius:8px;padding:10px"></textarea></label>
        <button class="primary" type="submit">Save reply draft</button>
    </form>
</section>
@endsection
