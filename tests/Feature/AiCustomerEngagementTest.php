<?php

namespace Tests\Feature;

use App\Models\AiChannelConnection;
use App\Models\AiConversation;
use App\Models\AiKnowledgeItem;
use App\Models\AiMessage;
use App\Models\CommercialTenant;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Http;
use Tests\TestCase;

class AiCustomerEngagementTest extends TestCase
{
    use RefreshDatabase;

    private function connectionFor(User $owner): array
    {
        config(['commercial.saas.enabled' => true]);
        $tenant = CommercialTenant::query()->create([
            'owner_id' => $owner->id,
            'name' => 'AI Workspace',
            'slug' => 'ai-workspace',
            'status' => 'active',
        ]);
        $tenant->members()->attach($owner->id, ['role' => 'owner']);
        $connection = AiChannelConnection::query()->create([
            'tenant_id' => $tenant->id,
            'channel' => 'website',
            'name' => 'Website chat',
            'webhook_token' => 'test-webhook-secret',
            'status' => 'active',
        ]);

        return [$tenant, $connection];
    }

    public function test_inbound_webhook_creates_message_and_ai_reply_as_reviewable_draft(): void
    {
        $owner = User::factory()->create(['email_verified_at' => now()]);
        [$tenant, $connection] = $this->connectionFor($owner);
        AiKnowledgeItem::query()->create([
            'tenant_id' => $tenant->id,
            'title' => 'Business hours',
            'content' => 'We are open from 9 AM to 6 PM, Saturday to Thursday.',
            'is_active' => true,
        ]);
        config([
            'ai-assistant.enabled' => true,
            'ai-assistant.api_key' => 'test-api-key',
            'ai-assistant.base_url' => 'https://ai.example.test/v1',
            'ai-assistant.model' => 'test-model',
        ]);
        Http::fake([
            'ai.example.test/v1/chat/completions' => Http::response([
                'choices' => [['message' => ['content' => 'We are open 9 AM to 6 PM, Saturday to Thursday.']]],
            ], 200),
        ]);

        $payload = [
            'external_conversation_id' => 'visitor-123',
            'external_message_id' => 'message-123',
            'customer_name' => 'Test Customer',
            'message' => 'What time are you open?',
        ];

        $this->withHeader('X-Sirajganj-Webhook-Token', 'test-webhook-secret')
            ->postJson(route('ai.inbound', $connection), $payload)
            ->assertAccepted()
            ->assertJsonPath('reply_status', 'draft_for_review');

        $conversation = AiConversation::query()->where('tenant_id', $tenant->id)->firstOrFail();
        $this->assertSame('needs_human', $conversation->status);
        $this->assertDatabaseHas('ai_messages', [
            'conversation_id' => $conversation->id,
            'external_message_id' => 'message-123',
            'direction' => 'inbound',
        ]);
        $this->assertDatabaseHas('ai_messages', [
            'conversation_id' => $conversation->id,
            'sender_type' => 'ai',
            'status' => 'draft',
            'ai_generated' => true,
        ]);
        Http::assertSent(fn ($request) => str_contains($request['messages'][0]['content'], 'Business hours'));
    }

    public function test_webhook_rejects_invalid_token_and_deduplicates_external_message_ids(): void
    {
        $owner = User::factory()->create();
        [$tenant, $connection] = $this->connectionFor($owner);
        $payload = [
            'external_conversation_id' => 'visitor-duplicate',
            'external_message_id' => 'message-duplicate',
            'message' => 'Hello, I need help.',
        ];

        $this->withHeader('X-Sirajganj-Webhook-Token', 'wrong-token')
            ->postJson(route('ai.inbound', $connection), $payload)
            ->assertForbidden();

        $this->withHeader('X-Sirajganj-Webhook-Token', 'test-webhook-secret')
            ->postJson(route('ai.inbound', $connection), $payload)
            ->assertAccepted();

        $this->withHeader('X-Sirajganj-Webhook-Token', 'test-webhook-secret')
            ->postJson(route('ai.inbound', $connection), $payload)
            ->assertAccepted()
            ->assertJsonPath('duplicate', true);

        $this->assertSame(1, AiMessage::query()->where('conversation_id', AiConversation::query()->where('tenant_id', $tenant->id)->value('id'))
            ->where('external_message_id', 'message-duplicate')->count());
        $this->assertSame(1, AiConversation::query()->where('tenant_id', $tenant->id)->count());
    }

    public function test_workspace_ai_screen_is_tenant_scoped_and_members_only(): void
    {
        $owner = User::factory()->create(['email_verified_at' => now()]);
        [$tenant] = $this->connectionFor($owner);

        $this->actingAs($owner)
            ->get(route('saas.workspace.ai.index', $tenant))
            ->assertOk()
            ->assertSee('AI Customer Engagement');

        $outsider = User::factory()->create(['email_verified_at' => now()]);
        $this->actingAs($outsider)
            ->get(route('saas.workspace.ai.index', $tenant))
            ->assertNotFound();
    }
    public function test_single_admin_can_monitor_saas_and_self_hosted_channel_connections(): void
    {
        $admin = User::factory()->create(['is_admin' => true]);
        $owner = User::factory()->create();
        [$tenant, $connection] = $this->connectionFor($owner);

        $this->actingAs($admin)
            ->get(route('admin.ai-engagement.index'))
            ->assertOk()
            ->assertSee('AI Customer Engagement')
            ->assertSee('Website')
            ->assertSee('AI Workspace');

        $this->actingAs($owner)
            ->get(route('admin.ai-engagement.index'))
            ->assertForbidden();
    }

}
