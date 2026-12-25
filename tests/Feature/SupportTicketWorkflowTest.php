<?php

namespace Tests\Feature;

use App\Models\CommercialCustomer;
use App\Models\CommercialSupportTicket;
use App\Models\CommercialTenant;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class SupportTicketWorkflowTest extends TestCase
{
    use RefreshDatabase;

    public function test_customer_can_create_ticket_and_only_view_their_own_conversation(): void
    {
        config(['commercial.saas.enabled' => true]);

        $owner = User::factory()->create(['email_verified_at' => now()]);
        $tenant = CommercialTenant::query()->create([
            'owner_id' => $owner->id,
            'name' => 'Support Workspace',
            'slug' => 'support-workspace',
            'status' => 'active',
        ]);
        $tenant->members()->attach($owner->id, ['role' => 'owner']);

        $this->actingAs($owner)
            ->post(route('saas.support.store'), [
                'subject' => 'Need help with my workspace',
                'body' => 'The workspace product page is not displaying the new item.',
                'tenant_id' => $tenant->id,
            ])
            ->assertRedirect();

        $this->actingAs($owner)
            ->get(route('saas.support.index'))
            ->assertOk()
            ->assertSee('Support center');

        $customer = CommercialCustomer::query()->where('user_id', $owner->id)->firstOrFail();
        $ticket = CommercialSupportTicket::query()->where('customer_id', $customer->id)->firstOrFail();

        $this->assertSame('open', $ticket->status);
        $this->assertSame($tenant->id, $ticket->tenant_id);
        $this->assertDatabaseHas('commercial_support_ticket_events', [
            'ticket_id' => $ticket->id,
            'actor_user_id' => $owner->id,
            'event_type' => 'ticket_created',
        ]);
        $this->assertDatabaseHas('commercial_support_ticket_messages', [
            'ticket_id' => $ticket->id,
            'author_user_id' => $owner->id,
            'author_type' => 'customer',
            'is_internal' => false,
        ]);

        $this->actingAs($owner)
            ->get(route('saas.support.show', $ticket))
            ->assertOk()
            ->assertSee('The workspace product page is not displaying the new item.');

        $this->actingAs($owner)
            ->post(route('saas.support.reply', $ticket), ['body' => 'I can provide another screenshot if needed.'])
            ->assertRedirect()
            ->assertSessionHas('success');

        $this->assertDatabaseHas('commercial_support_ticket_events', [
            'ticket_id' => $ticket->id,
            'actor_user_id' => $owner->id,
            'event_type' => 'customer_reply',
        ]);

        $other = User::factory()->create(['email_verified_at' => now()]);
        $this->actingAs($other)
            ->get(route('saas.support.show', $ticket))
            ->assertNotFound();
    }

    public function test_admin_can_manage_ticket_and_internal_notes_are_hidden_from_customer(): void
    {
        config(['commercial.saas.enabled' => true]);

        $owner = User::factory()->create(['email_verified_at' => now()]);
        $admin = User::factory()->create(['is_admin' => true]);
        $customer = CommercialCustomer::query()->create([
            'user_id' => $owner->id,
            'name' => $owner->name,
            'email' => $owner->email,
        ]);
        $ticket = CommercialSupportTicket::query()->create([
            'customer_id' => $customer->id,
            'subject' => 'Billing question',
            'status' => 'open',
            'priority' => 'normal',
        ]);
        $ticket->messages()->create([
            'author_user_id' => $owner->id,
            'author_type' => 'customer',
            'body' => 'Please explain the latest invoice.',
        ]);

        $this->actingAs($admin)
            ->patch(route('admin.support.update', $ticket), [
                'status' => 'pending',
                'priority' => 'high',
                'assigned_admin_id' => $admin->id,
            ])
            ->assertRedirect()
            ->assertSessionHas('success');

        $this->assertDatabaseHas('commercial_support_ticket_events', [
            'ticket_id' => $ticket->id,
            'actor_user_id' => $admin->id,
            'event_type' => 'admin_ticket_updated',
        ]);

        $this->actingAs($admin)
            ->post(route('admin.support.reply', $ticket), [
                'body' => 'Internal note: verify gateway settlement before responding.',
                'is_internal' => 1,
            ])
            ->assertRedirect()
            ->assertSessionHas('success');

        $this->actingAs($owner)
            ->get(route('saas.support.show', $ticket))
            ->assertOk()
            ->assertDontSee('Internal note: verify gateway settlement');

        $this->actingAs($admin)
            ->get(route('admin.support.show', $ticket))
            ->assertOk()
            ->assertSee('Internal note: verify gateway settlement')
            ->assertSee('Audit history')
            ->assertSee('Admin internal note');
    }

    public function test_customer_cannot_reply_after_admin_closes_ticket(): void
    {
        config(['commercial.saas.enabled' => true]);

        $owner = User::factory()->create(['email_verified_at' => now()]);
        $admin = User::factory()->create(['is_admin' => true]);
        $customer = CommercialCustomer::query()->create([
            'user_id' => $owner->id,
            'name' => $owner->name,
            'email' => $owner->email,
        ]);
        $ticket = CommercialSupportTicket::query()->create([
            'customer_id' => $customer->id,
            'subject' => 'Closed support request',
            'status' => 'closed',
            'priority' => 'normal',
            'closed_at' => now(),
        ]);

        $this->actingAs($owner)
            ->post(route('saas.support.reply', $ticket), ['body' => 'I want to add more information.'])
            ->assertStatus(409);

        $this->assertDatabaseMissing('commercial_support_ticket_messages', [
            'ticket_id' => $ticket->id,
            'author_type' => 'customer',
        ]);
        $this->assertDatabaseMissing('commercial_support_ticket_events', [
            'ticket_id' => $ticket->id,
            'event_type' => 'customer_reply',
        ]);
    }

    public function test_customer_cannot_access_the_admin_support_queue(): void
    {
        config(['commercial.saas.enabled' => true]);

        $customer = User::factory()->create(['is_admin' => false]);

        $this->actingAs($customer)
            ->get(route('admin.support.index'))
            ->assertForbidden();
    }
}
