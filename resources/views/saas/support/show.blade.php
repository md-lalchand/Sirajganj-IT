@extends('saas.layouts.workspace')
@section('title', 'Ticket #'.$ticket->id)
@section('content')
<div class="intro"><p><a href="{{ route('saas.support.index') }}">Support center</a></p><h1>#{{ $ticket->id }} · {{ $ticket->subject }}</h1><p>{{ ucfirst($ticket->status) }} · {{ ucfirst($ticket->priority) }}</p></div>
<div class="panel">
    @foreach($ticket->messages as $message)
        <article style="padding:14px;border-bottom:1px solid #e5ebe7">
            <strong>{{ $message->author_type === 'admin' ? 'Sirajganj IT Support' : 'You' }}</strong>
            <span class="muted"> · {{ $message->created_at->toDayDateTimeString() }}</span>
            <p style="white-space:pre-wrap">{{ $message->body }}</p>
        </article>
    @endforeach
</div>
@if($ticket->status !== 'closed')
<div class="panel">
    <h2>Reply</h2>
    <form method="POST" action="{{ route('saas.support.reply', $ticket) }}">@csrf
        <textarea name="body" required minlength="5" maxlength="10000" rows="4">{{ old('body') }}</textarea>
        <button class="primary" type="submit">Send reply</button>
    </form>
</div>
@else
<div class="panel"><p>This ticket is closed. Create a new ticket if you need further assistance.</p></div>
@endif
@endsection
