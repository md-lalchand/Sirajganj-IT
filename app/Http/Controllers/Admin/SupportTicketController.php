<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\CommercialSupportTicket;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\Rule;
use Illuminate\View\View;

class SupportTicketController extends Controller
{
    public function index(Request $request): View
    {
        $status = $request->query('status');
        $priority = $request->query('priority');
        $search = trim((string) $request->query('q', ''));

        $tickets = CommercialSupportTicket::query()
            ->with(['customer', 'tenant', 'license', 'assignedAdmin'])
            ->when(in_array($status, ['open', 'pending', 'resolved', 'closed'], true), fn ($query) => $query->where('status', $status))
            ->when(in_array($priority, ['low', 'normal', 'high', 'urgent'], true), fn ($query) => $query->where('priority', $priority))
            ->when($search !== '', fn ($query) => $query->where(function ($query) use ($search) {
                $query->where('subject', 'like', "%{$search}%")
                    ->orWhereHas('customer', fn ($customer) => $customer->where('name', 'like', "%{$search}%")->orWhere('email', 'like', "%{$search}%"));
            }))
            ->latest('last_reply_at')
            ->paginate(25)
            ->withQueryString();

        return view('admin.support.index', compact('tickets', 'status', 'priority', 'search'));
    }

    public function show(CommercialSupportTicket $ticket): View
    {
        return view('admin.support.show', [
            'ticket' => $ticket->load(['customer', 'tenant', 'license', 'assignedAdmin', 'messages.author', 'events.actor']),
        ]);
    }

    public function update(Request $request, CommercialSupportTicket $ticket): RedirectResponse
    {
        $data = $request->validate([
            'status' => ['required', Rule::in(['open', 'pending', 'resolved', 'closed'])],
            'priority' => ['required', Rule::in(['low', 'normal', 'high', 'urgent'])],
            'assigned_admin_id' => ['nullable', 'integer', Rule::in([(int) $request->user()->id])],
        ]);

        $data['assigned_admin_id'] = $data['assigned_admin_id'] ?? $request->user()->id;

        DB::transaction(function () use ($ticket, $data, $request): void {
            $lockedTicket = CommercialSupportTicket::query()
                ->whereKey($ticket->id)
                ->lockForUpdate()
                ->firstOrFail();
            $before = [
                'status' => $lockedTicket->status,
                'priority' => $lockedTicket->priority,
                'assigned_admin_id' => $lockedTicket->assigned_admin_id,
            ];
            $data['closed_at'] = $data['status'] === 'closed' ? ($lockedTicket->closed_at ?? now()) : null;
            $lockedTicket->update($data);
            $after = [
                'status' => $lockedTicket->status,
                'priority' => $lockedTicket->priority,
                'assigned_admin_id' => $lockedTicket->assigned_admin_id,
            ];
            $changes = [];
            foreach ($before as $field => $value) {
                if ($value != $after[$field]) {
                    $changes[$field] = ['from' => $value, 'to' => $after[$field]];
                }
            }

            if ($changes !== []) {
                $lockedTicket->events()->create([
                    'actor_user_id' => $request->user()->id,
                    'event_type' => 'admin_ticket_updated',
                    'summary' => 'Admin updated ticket status, priority or assignment.',
                    'metadata' => ['changes' => $changes],
                ]);
            }
        });

        return back()->with('success', 'Ticket status and priority updated.');
    }

    public function reply(Request $request, CommercialSupportTicket $ticket): RedirectResponse
    {
        $data = $request->validate([
            'body' => ['required', 'string', 'min:5', 'max:10000'],
            'is_internal' => ['nullable', 'boolean'],
        ]);

        DB::transaction(function () use ($ticket, $request, $data): void {
            $lockedTicket = CommercialSupportTicket::query()
                ->whereKey($ticket->id)
                ->lockForUpdate()
                ->firstOrFail();
            $internal = (bool) ($data['is_internal'] ?? false);
            $lockedTicket->messages()->create([
                'author_user_id' => $request->user()->id,
                'author_type' => 'admin',
                'body' => $data['body'],
                'is_internal' => $internal,
            ]);

            $previousStatus = $lockedTicket->status;
            $lockedTicket->forceFill([
                'last_reply_at' => now(),
                'status' => $internal ? $lockedTicket->status : 'pending',
                'closed_at' => $internal ? $lockedTicket->closed_at : null,
            ])->save();
            $lockedTicket->events()->create([
                'actor_user_id' => $request->user()->id,
                'event_type' => $internal ? 'admin_internal_note' : 'admin_reply',
                'summary' => $internal ? 'Admin added an internal note.' : 'Admin sent a customer-visible reply.',
                'metadata' => ['previous_status' => $previousStatus, 'new_status' => $lockedTicket->status],
            ]);
        });

        return back()->with('success', 'Ticket reply saved.');
    }
}
