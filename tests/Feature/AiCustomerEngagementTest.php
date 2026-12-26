<?php

namespace Tests\Feature;

use App\Models\AiChannelConnection;
use App\Models\AiConversation;
use App\Models\AiKnowledgeItem;
use App\Models\AiMessage;
use App\Models\CommercialTenant;
use App\Models\User;
use App\Services\AiAssistant\OutboundMessageSender;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Http;
use RuntimeException;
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
        AiKnowledgeItem::query()->create([
            'tenant_id' => $tenant->id,
            'title' => 'Old pricing',
            'content' => 'This inactive price list must never be sent to the AI provider.',
            'is_active' => false,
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
        Http::assertSent(fn ($request) => str_contains($request['messages'][0]['content'], 'Business hours')
            && ! str_contains($request['messages'][0]['content'], 'Old pricing'));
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

    public function test_telegram_outbound_delivery_uses_the_customer_chat_identifier(): void
    {
        $owner = User::factory()->create();
        [$tenant, $connection] = $this->connectionFor($owner);
        $connection->forceFill([
            'channel' => 'telegram',
            'access_token' => 'telegram-test-token',
        ])->save();

        $conversation = AiConversation::query()->create([
            'tenant_id' => $tenant->id,
            'channel_connection_id' => $connection->id,
            'channel' => 'telegram',
            'external_conversation_id' => 'chat-123',
            'customer_identifier' => '123456',
            'status' => 'needs_human',
        ]);
        $message = $conversation->messages()->create([
            'direction' => 'outbound',
            'sender_type' => 'human',
            'body' => 'Hello from the support team.',
            'status' => 'queued',
        ]);

        Http::fake([
            'api.telegram.org/*' => Http::response([
                'ok' => true,
                'result' => ['message_id' => 456],
            ], 200),
        ]);

        $result = app(OutboundMessageSender::class)->send($message);

        $this->assertSame('456', $result['provider_message_id']);
        Http::assertSent(fn ($request) => str_contains($request->url(), 'bottelegram-test-token/sendMessage')
            && $request['chat_id'] === '123456');
    }

    public function test_whatsapp_success_response_without_provider_message_id_is_not_treated_as_delivery(): void
    {
        $owner = User::factory()->create();
        [$tenant, $connection] = $this->connectionFor($owner);
        $connection->forceFill([
            'channel' => 'whatsapp',
            'provider_account_id' => 'phone-number-123',
            'access_token' => 'whatsapp-test-token',
        ])->save();

        $conversation = AiConversation::query()->create([
            'tenant_id' => $tenant->id,
            'channel_connection_id' => $connection->id,
            'channel' => 'whatsapp',
            'external_conversation_id' => 'wa-thread-123',
            'customer_identifier' => '8801700000000',
            'status' => 'needs_human',
        ]);
        $conversation->messages()->create([
            'direction' => 'inbound',
            'sender_type' => 'customer',
            'body' => 'I need help.',
            'status' => 'received',
        ]);
        $message = $conversation->messages()->create([
            'direction' => 'outbound',
            'sender_type' => 'human',
            'body' => 'Hello.',
            'status' => 'queued',
        ]);

        Http::fake([
            'graph.facebook.com/*' => Http::response(['messages' => []], 200),
        ]);

        $this->expectException(RuntimeException::class);
        $this->expectExceptionMessage('without returning a message ID');

        app(OutboundMessageSender::class)->send($message);
    }

    public function test_meta_outbound_reply_is_blocked_after_the_24_hour_service_window(): void
    {
        $owner = User::factory()->create();
        [$tenant, $connection] = $this->connectionFor($owner);
        $connection->forceFill([
            'channel' => 'messenger',
            'provider_account_id' => 'page-123',
            'access_token' => 'meta-test-token',
        ])->save();

        $conversation = AiConversation::query()->create([
            'tenant_id' => $tenant->id,
            'channel_connection_id' => $connection->id,
            'channel' => 'messenger',
            'external_conversation_id' => 'thread-123',
            'customer_identifier' => 'psid-123',
            'status' => 'needs_human',
        ]);
        $lastInbound = $conversation->messages()->create([
            'direction' => 'inbound',
            'sender_type' => 'customer',
            'body' => 'I need help.',
            'status' => 'received',
        ]);
        $lastInbound->forceFill([
            'created_at' => now()->subHours(25),
            'updated_at' => now()->subHours(25),
        ])->save();
        $message = $conversation->messages()->create([
            'direction' => 'outbound',
            'sender_type' => 'human',
            'body' => 'Following up on your request.',
            'status' => 'queued',
        ]);

        $this->expectException(RuntimeException::class);
        $this->expectExceptionMessage('24-hour customer-service reply window has expired');

        app(OutboundMessageSender::class)->send($message);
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

    public function test_meta_webhook_requires_a_valid_sha256_signature_of_the_raw_payload(): void
    {
        $owner = User::factory()->create();
        [, $connection] = $this->connectionFor($owner);
        $connection->forceFill([
            'channel' => 'messenger',
            'app_secret' => 'meta-app-secret',
        ])->save();

        $body = json_encode([
            'external_conversation_id' => 'meta-thread-1',
            'external_message_id' => 'meta-message-1',
            'message' => 'Hello from Messenger.',
        ], JSON_THROW_ON_ERROR);
        $signature = 'sha256='.hash_hmac('sha256', $body, 'meta-app-secret');

        $this->call('POST', route('ai.inbound', $connection), [], [], [], [
            'CONTENT_TYPE' => 'application/json',
            'HTTP_X_HUB_SIGNATURE_256' => 'sha256='.str_repeat('0', 64),
        ], $body)->assertForbidden();

        $this->call('POST', route('ai.inbound', $connection), [], [], [], [
            'CONTENT_TYPE' => 'application/json',
            'HTTP_X_HUB_SIGNATURE_256' => $signature,
        ], $body)->assertAccepted();
    }

    public function test_telegram_webhook_uses_its_native_secret_header(): void
    {
        $owner = User::factory()->create();
        [, $connection] = $this->connectionFor($owner);
        $connection->forceFill(['channel' => 'telegram'])->save();
        $payload = [
            'external_conversation_id' => 'telegram-chat-1',
            'external_message_id' => 'telegram-message-1',
            'message' => 'Hello from Telegram.',
        ];

        $this->withHeader('X-Sirajganj-Webhook-Token', 'test-webhook-secret')
            ->postJson(route('ai.inbound', $connection), $payload)
            ->assertForbidden();

        $this->withHeader('X-Telegram-Bot-Api-Secret-Token', 'test-webhook-secret')
            ->postJson(route('ai.inbound', $connection), $payload)
            ->assertAccepted();
    }

}
