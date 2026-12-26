<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Models\AiChannelConnection;
use App\Models\AiConversation;
use App\Models\AiMessage;
use App\Services\AiAssistant\ReplyGenerator;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Throwable;

class AiInboundWebhookController extends Controller
{
    public function __invoke(Request $request, AiChannelConnection $connection, ReplyGenerator $replyGenerator): JsonResponse
    {
        abort_unless($connection->status === 'active', 404);
        $this->assertProviderRequest($request, $connection);

        $data = $request->validate([
            'external_conversation_id' => ['required', 'string', 'max:190'],
            'external_message_id' => ['required', 'string', 'max:190'],
            'message' => ['required', 'string', 'min:1', 'max:6000'],
            'customer_name' => ['nullable', 'string', 'max:160'],
            'customer_identifier' => ['nullable', 'string', 'max:190'],
            'metadata' => ['nullable', 'array'],
        ]);

        $message = DB::transaction(function () use ($connection, $data): ?AiMessage {
            $conversation = AiConversation::query()->firstOrCreate(
                ['channel_connection_id' => $connection->id, 'external_conversation_id' => $data['external_conversation_id']],
                [
                    'tenant_id' => $connection->tenant_id,
                    'channel' => $connection->channel,
                    'customer_name' => $data['customer_name'] ?? null,
                    'customer_identifier' => $data['customer_identifier'] ?? null,
                    'status' => 'open',
                ],
            );

            $message = $conversation->messages()->firstOrCreate(
                ['external_message_id' => $data['external_message_id']],
                [
                    'direction' => 'inbound',
                    'sender_type' => 'customer',
                    'body' => $data['message'],
                    'status' => 'received',
                    'metadata' => $data['metadata'] ?? null,
                ],
            );

            if (! $message->wasRecentlyCreated) {
                return null;
            }
            $conversation->forceFill(['last_message_at' => now(), 'customer_name' => $data['customer_name'] ?? $conversation->customer_name])->save();

            return $message;
        });

        if (! $message) {
            return response()->json(['accepted' => true, 'duplicate' => true], 202);
        }

        $conversation = $message->conversation;
        $replyStatus = 'human_required';
        try {
            $draft = $replyGenerator->generate($conversation, $message->body);
            $conversation->messages()->create([
                'direction' => 'outbound',
                'sender_type' => 'ai',
                'body' => $draft,
                'status' => 'draft',
                'ai_generated' => true,
            ]);
            $conversation->forceFill(['status' => 'needs_human'])->save();
            $replyStatus = 'draft_for_review';
        } catch (Throwable $exception) {
            report($exception);
            $conversation->forceFill(['status' => 'needs_human'])->save();
        }

        return response()->json([
            'accepted' => true,
            'reply_status' => $replyStatus,
            'conversation_id' => $conversation->id,
        ], 202);
    }

    private function assertProviderRequest(Request $request, AiChannelConnection $connection): void
    {
        if (in_array($connection->channel, ['messenger', 'instagram', 'whatsapp'], true)) {
            $signature = (string) $request->header('X-Hub-Signature-256', '');
            $secret = (string) $connection->app_secret;
            abort_unless($secret !== '' && preg_match('/^sha256=[a-f0-9]{64}$/', $signature) === 1, 403);

            $expected = 'sha256='.hash_hmac('sha256', $request->getContent(), $secret);
            abort_unless(hash_equals($expected, $signature), 403);

            return;
        }

        if ($connection->channel === 'telegram') {
            $providedToken = (string) $request->header('X-Telegram-Bot-Api-Secret-Token', '');
        } else {
            $providedToken = (string) $request->header('X-Sirajganj-Webhook-Token', '');
        }

        $storedToken = (string) $connection->webhook_token;
        abort_unless($storedToken !== '' && $providedToken !== '' && hash_equals($storedToken, $providedToken), 403);
    }
}
