@extends('admin.layout')
@section('title', 'Support Tickets')
@section('content')
<div class="page-intro"><div><h1>Support tickets</h1><p>Customer support queue for the single Admin Control Center.</p></div></div>
<section class="section">
    <form method="GET" style="display:flex;gap:8px;flex-wrap:wrap;margin-bottom:16px">
        <input name="q" value="{{ $search }}" placeholder="Search subject, customer or email" style="padding:9px;border:1px solid #d0d5dd;border-radius:8px">
        <select name="status"><option value="">All statuses</option>@foreach(['open','pending','resolved','closed'] as $value)<option value="{{ $value }}" @selected($status === $value)>{{ ucfirst($value) }}</option>@endforeach</select>
        <select name="priority"><option value="">All priorities</option>@foreach(['low','normal','high','urgent'] as $value)<option value="{{ $value }}" @selected($priority === $value)>{{ ucfirst($value) }}</option>@endforeach</select>
        <button class="button" type="submit">Filter</button>
        <a class="button secondary" href="{{ route('admin.support.index') }}">Clear</a>
    </form>
    <div class="table-wrap"><table><thead><tr><th>Ticket</th><th>Customer</th><th>Workspace / License</th><th>Status</th><th>Priority</th><th>Updated</th></tr></thead><tbody>
    @forelse($tickets as $ticket)
        <tr>
            <td><a href="{{ route('admin.support.show', $ticket) }}">#{{ $ticket->id }} · {{ $ticket->subject }}</a></td>
            <td>{{ $ticket->customer?->name }}<br><span class="small">{{ $ticket->customer?->email }}</span></td>
            <td>{{ $ticket->tenant?->name ?? ($ticket->license?->key_prefix ?? 'General') }}</td>
            <td>{{ ucfirst($ticket->status) }}</td><td>{{ ucfirst($ticket->priority) }}</td>
            <td>{{ $ticket->last_reply_at?->diffForHumans() ?? $ticket->created_at->diffForHumans() }}</td>
        </tr>
    @empty<tr><td colspan="6">No tickets match these filters.</td></tr>@endforelse
    </tbody></table></div>
    {{ $tickets->links() }}
</section>
@endsection
