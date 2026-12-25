@extends('admin.layout')
@section('title', 'Workspaces')
@section('content')
<div class="page-intro"><div><h1>SaaS Workspaces</h1><p>Workspace ownership, plan, domain and subscription overview.</p></div></div>
<section class="section">
    <form method="get" class="inline" style="margin-bottom:18px"><input name="q" value="{{ $search }}" placeholder="Search workspace, slug or domain" aria-label="Search workspaces"><button type="submit">Search</button>@if($search)<a class="button muted" href="{{ route('admin.workspaces.index') }}">Clear</a>@endif</form>
    <table><thead><tr><th>Workspace</th><th>Owner</th><th>Plan</th><th>Status</th><th>Members</th><th>Subscriptions</th><th>Created</th></tr></thead><tbody>
    @forelse($workspaces as $workspace)
        <tr><td><strong><a href="{{ route('admin.workspaces.show', $workspace) }}">{{ $workspace->name }}</a></strong><p>{{ $workspace->slug }} · {{ $workspace->custom_domain ?: 'No custom domain' }}</p></td><td>{{ $workspace->owner?->name ?: '—' }}<p>{{ $workspace->owner?->email }}</p></td><td>{{ $workspace->plan?->name ?: 'No plan assigned' }}</td><td>{{ ucfirst($workspace->status) }}</td><td>{{ $workspace->members_count }}</td><td>{{ $workspace->subscriptions_count }}</td><td>{{ $workspace->created_at?->toDateString() }}</td></tr>
    @empty<tr><td colspan="7">No workspaces found.</td></tr>@endforelse
    </tbody></table>{{ $workspaces->links() }}
</section>
@endsection