@extends('saas.layouts.workspace')
@section('title', 'Support')
@section('content')
<div class="intro"><h1>Support center</h1><p>Create a support ticket or follow up on an existing request.</p></div>
<div class="panel">
    <h2>Open a ticket</h2>
    <form method="POST" action="{{ route('saas.support.store') }}">
        @csrf
        <label>Subject<input name="subject" required minlength="5" maxlength="180" value="{{ old('subject') }}"></label>
        <label>Related workspace (optional)
            <select name="tenant_id"><option value="">Not workspace-specific</option>
                @foreach($tenants as $tenant)<option value="{{ $tenant->id }}" @selected(old('tenant_id') == $tenant->id)>{{ $tenant->name }}</option>@endforeach
            </select>
        </label>
        <label>Related license (optional)
            <select name="license_id"><option value="">Not license-specific</option>
                @foreach($licenses as $license)<option value="{{ $license->id }}" @selected(old('license_id') == $license->id)>{{ $license->key_prefix }} · {{ $license->plan?->name ?? 'License' }}</option>@endforeach
            </select>
        </label>
        <label>Message<textarea name="body" required minlength="10" maxlength="10000" rows="5">{{ old('body') }}</textarea></label>
        <button class="primary" type="submit">Create ticket</button>
    </form>
</div>
<div class="panel">
    <h2>Your tickets</h2>
    <div class="table-wrap"><table><thead><tr><th>Ticket</th><th>Workspace / License</th><th>Status</th><th>Priority</th><th>Last update</th></tr></thead><tbody>
    @forelse($tickets as $ticket)
        <tr>
            <td><a href="{{ route('saas.support.show', $ticket) }}">#{{ $ticket->id }} · {{ $ticket->subject }}</a></td>
            <td>{{ $ticket->tenant?->name ?? ($ticket->license?->key_prefix ?? 'General') }}</td>
            <td>{{ ucfirst($ticket->status) }}</td><td>{{ ucfirst($ticket->priority) }}</td>
            <td>{{ $ticket->last_reply_at?->diffForHumans() ?? $ticket->created_at->diffForHumans() }}</td>
        </tr>
    @empty<tr><td colspan="5">No support tickets yet.</td></tr>@endforelse
    </tbody></table></div>
    {{ $tickets->links() }}
</div>
@endsection
