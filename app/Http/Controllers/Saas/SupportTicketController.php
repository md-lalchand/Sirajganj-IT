<?php

namespace App\Http\Controllers\Saas;

use App\Http\Controllers\Controller;
use App\Models\CommercialCustomer;
use App\Models\CommercialLicense;
use App\Models\CommercialSupportTicket;
use App\Models\CommercialTenant;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\View\View;

class SupportTicketController extends Controller
{
    public function index(Request $request): View
    {
        abort_unless(config('commercial.saas.enabled'), 404);
        $customer = $this->customerFor($request);

        return view('saas.support.index', [
            'tickets' => CommercialSupportTicket::query()
                ->where('customer_id', $customer->id)
                ->with(['tenant', 'license'])
                ->latest('id')
                ->paginate(20),
            'tenants' => CommercialTenant::query()
                ->whereHas('members', fn ($query) => $query->whereKey($request->user()->id))
                ->orderBy('name')
                ->get(),
            'licenses' => CommercialLicense::query()->where('customer_id', $customer->id)->orderBy('id')->get(),
        ]);
    }

    public function store(Request $request): RedirectResponse
    {
        abort_unless(config('commercial.saas.enabled'), 404);
        $customer = $this->customerFor($request);

        $data = $request->validate([
            'subject' => ['required', 'string', 'min:5', 'max:180'],
            'body' => ['required', 'string', 'min:10', 'max:10000'],
            'tenant_id' => ['nullable', 'integer', 'exists:commercial_tenants,id'],
            'license_id' => ['nullable', 'integer', 'exists:commercial_licenses,id'],
        ]);

        if (filled($data['tenant_id'] ?? null)) {
            $relatedTenant = CommercialTenant::query()->findOrFail($data['tenant_id']);
            $allowed = $relatedTenant->members()->whereKey($request->user()->id)->exists();
            abort_unless($allowed, 404);
        }

        if (filled($data['license_id'] ?? null)) {
            $owned = CommercialLicense::query()
                ->whereKey($data['license_id'])
                ->where('customer_id', $customer->id)
                ->exists();
            abort_unless($owned, 404);
        }

        $ticket = DB::transaction(function () use ($data, $customer, $request): CommercialSupportTicket {
            $ticket = CommercialSupportTicket::query()->create([
                'customer_id' => $customer->id,
                'tenant_id' => $data['tenant_id'] ?? null,
                'license_id' => $data['license_id'] ?? null,
                'subject' => $data['subject'],
                'status' => 'open',
                'priority' => 'normal',
                'last_reply_at' => now(),
            ]);
            $ticket->messages()->create([
                'author_user_id' => $request->user()->id,
                'author_type' => 'customer',
                'body' => $data['body'],
                'is_internal' => false,
            ]);
            $ticket->events()->create([
                'actor_user_id' => $request->user()->id,
                'event_type' => 'ticket_created',
                'summary' => 'Customer created the support ticket.',
            ]);

            return $ticket;
        });

        return redirect()->route('saas.support.show', $ticket)->with('success', 'Support ticket created.');
    }

    public function show(Request $request, CommercialSupportTicket $ticket): View
    {
        abort_unless(config('commercial.saas.enabled'), 404);
        $customer = $this->customerFor($request);
        abort_unless($ticket->customer_id === $customer->id, 404);

        return view('saas.support.show', [
            'ticket' => $ticket->load(['tenant', 'license', 'messages' => fn ($query) => $query->where('is_internal', false)->with('author')->oldest('id')]),
        ]);
    }

    public function reply(Request $request, CommercialSupportTicket $ticket): RedirectResponse
    {
        abort_unless(config('commercial.saas.enabled'), 404);
        $customer = $this->customerFor($request);
        abort_unless($ticket->customer_id === $customer->id, 404);
        $data = $request->validate(['body' => ['required', 'string', 'min:5', 'max:10000']]);

        DB::transaction(function () use ($ticket, $request, $data): void {
            $lockedTicket = CommercialSupportTicket::query()
                ->whereKey($ticket->id)
                ->lockForUpdate()
                ->firstOrFail();
            abort_if($lockedTicket->status === 'closed', 409, 'This ticket is closed.');

            $lockedTicket->messages()->create([
                'author_user_id' => $request->user()->id,
                'author_type' => 'customer',
                'body' => $data['body'],
                'is_internal' => false,
            ]);
            $previousStatus = $lockedTicket->status;
            $lockedTicket->forceFill(['status' => 'open', 'last_reply_at' => now(), 'closed_at' => null])->save();
            $lockedTicket->events()->create([
                'actor_user_id' => $request->user()->id,
                'event_type' => 'customer_reply',
                'summary' => 'Customer added a reply.',
                'metadata' => ['previous_status' => $previousStatus, 'new_status' => 'open'],
            ]);
        });

        return back()->with('success', 'Your reply was added.');
    }

    private function customerFor(Request $request): CommercialCustomer
    {
        $user = $request->user();
        $customer = CommercialCustomer::query()->where('user_id', $user->id)->first();

        if ($customer) {
            return $customer;
        }

        $customer = CommercialCustomer::query()
            ->whereNull('user_id')
            ->where('email', strtolower($user->email))
            ->first();

        if ($customer) {
            $customer->forceFill(['user_id' => $user->id])->save();

            return $customer;
        }

        return CommercialCustomer::query()->create([
            'user_id' => $user->id,
            'name' => $user->name,
            'email' => strtolower($user->email),
        ]);
    }
}
