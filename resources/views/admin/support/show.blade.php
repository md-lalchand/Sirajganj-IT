@extends('admin.layout')
@section('title', 'Ticket #'.$ticket->id)
@section('content')
<div class="page-intro"><div><p><a href="{{ route('admin.support.index') }}">Support tickets</a> / #{{ $ticket->id }}</p><h1>{{ $ticket->subject }}</h1><p>{{ $ticket->customer?->name }} · {{ $ticket->customer?->email }}</p></div></div>
<div class="grid" style="grid-template-columns:2fr 1fr;gap:18px">
    <section class="section">
        <h2>Conversation</h2>
        @foreach($ticket->messages as $message)
            <article style="padding:14px;border-bottom:1px solid #e5e7eb;{{ $message->is_internal ? 'background:#fff8e7' : '' }}">
                <strong>{{ $message->author_type === 'admin' ? 'Admin' : 'Customer' }}</strong>
                @if($message->is_internal)<span class="small"> · Internal note (not visible to customer)</span>@endif
                <span class="small"> · {{ $message->created_at->toDayDateTimeString() }}</span>
                <p style="white-space:pre-wrap">{{ $message->body }}</p>
            </article>
        @endforeach
        <form method="POST" action="{{ route('admin.support.reply', $ticket) }}" style="margin-top:18px">
            @csrf
            <label>Reply / internal note<textarea name="body" required minlength="5" maxlength="10000" rows="5"></textarea></label>
            <label style="display:flex;gap:8px;align-items:center;margin:10px 0"><input type="checkbox" name="is_internal" value="1"> Internal note only</label>
            <button class="button" type="submit">Save message</button>
        </form>
    </section>
    <section class="section">
        <h2>Audit history</h2>
        @forelse($ticket->events as $event)
            <article style="padding:10px 0;border-bottom:1px solid #e5e7eb">
                <strong>{{ str_replace('_', ' ', ucfirst($event->event_type)) }}</strong>
                <p>{{ $event->summary }}</p>
                <span class="small">{{ $event->actor?->name ?? 'System / deleted user' }} · {{ $event->created_at->toDayDateTimeString() }}</span>
                @if($event->metadata)
                    <details style="margin-top:6px"><summary class="small">Change details</summary><pre style="white-space:pre-wrap;font-size:11px">{{ json_encode($event->metadata, JSON_PRETTY_PRINT | JSON_UNESCAPED_SLASHES) }}</pre></details>
                @endif
            </article>
        @empty
            <p class="small">No audit events recorded.</p>
        @endforelse
    </section>
    <section class="section">
        <h2>Ticket controls</h2>
        <p><strong>Workspace:</strong> {{ $ticket->tenant?->name ?? 'General' }}</p>
        <p><strong>License:</strong> {{ $ticket->license?->key_prefix ?? '—' }}</p>
        <form method="POST" action="{{ route('admin.support.update', $ticket) }}">@csrf @method('PATCH')
            <label>Status<select name="status">@foreach(['open','pending','resolved','closed'] as $value)<option value="{{ $value }}" @selected($ticket->status === $value)>{{ ucfirst($value) }}</option>@endforeach</select></label>
            <label>Priority<select name="priority">@foreach(['low','normal','high','urgent'] as $value)<option value="{{ $value }}" @selected($ticket->priority === $value)>{{ ucfirst($value) }}</option>@endforeach</select></label>
            <label>Assigned Admin<select name="assigned_admin_id"><option value="{{ auth()->id() }}">Current Admin</option></select></label>
            <button class="button" type="submit">Update ticket</button>
        </form>
    </section>
</div>
@endsection
