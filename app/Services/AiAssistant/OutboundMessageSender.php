<?php

namespace App\Services\AiAssistant;

use App\Models\AiConversation;
use App\Models\AiMessage;
use Illuminate\Support\Facades\Http;
use RuntimeException;

class OutboundMessageSender
{
    public function send(AiMessage $message): array
    {
        $conversation = $message->conversation()->with('connection')->firstOrFail();
        $connection = $conversation->connection;

        if ($message->direction !== 'outbound' || ! in_array($message->status, ['queued', 'sending'], true)) {
            throw new RuntimeException('Only queued outbound messages can be sent.');
        }

        if (! $connection || $connection->status !== 'active' || blank($connection->access_token)) {
            throw new RuntimeException('The channel is not active or its access token is missing.');
        }

        $recipient = $conversation->customer_identifier;
        if (blank($recipient)) {
            throw new RuntimeException('The customer recipient identifier is missing.');
        }

        return match ($connection->channel) {
            'telegram' => $this->sendTelegram($connection->access_token, $recipient, $message->body),
            'whatsapp' => $this->sendWhatsApp($connection->provider_account_id, $connection->access_token, $conversation, $recipient, $message->body),
            'messenger', 'instagram' => $this->sendMeta($connection->channel, $connection->provider_account_id, $connection->access_token, $conversation, $recipient, $message->body),
            default => throw new RuntimeException('Outbound delivery is not implemented for this channel yet.'),
        };
    }

    private function sendTelegram(string $token, string $chatId, string $body): array
    {
        $response = Http::acceptJson()
            ->asJson()
            ->timeout(20)
            ->post('https://api.telegram.org/bot'.$token.'/sendMessage', [
                'chat_id' => $chatId,
                'text' => mb_substr($body, 0, 4096),
            ]);

        if (! $response->successful() || ! $response->json('ok')) {
            throw new RuntimeException('Telegram delivery failed with HTTP '.$response->status().'.');
        }

        $providerMessageId = (string) $response->json('result.message_id');
        if ($providerMessageId === '') {
            throw new RuntimeException('Telegram accepted the request without returning a message ID.');
        }

        return [
            'provider_message_id' => $providerMessageId,
            'provider' => 'telegram',
        ];
    }

    private function sendWhatsApp(?string $phoneNumberId, string $token, AiConversation $conversation, string $recipient, string $body): array
    {
        $this->assertMetaReplyWindow($conversation);

        if (blank($phoneNumberId)) {
            throw new RuntimeException('WhatsApp phone number ID is missing.');
        }

        $version = (string) config('ai-assistant.meta_graph_version', 'v27.0');
        $response = Http::withToken($token)
            ->acceptJson()
            ->asJson()
            ->timeout(20)
            ->post('https://graph.facebook.com/'.$version.'/'.$phoneNumberId.'/messages', [
                'messaging_product' => 'whatsapp',
                'recipient_type' => 'individual',
                'to' => $recipient,
                'type' => 'text',
                'text' => ['preview_url' => false, 'body' => mb_substr($body, 0, 4096)],
            ]);

        if (! $response->successful()) {
            throw new RuntimeException('WhatsApp delivery failed with HTTP '.$response->status().'.');
        }

        $providerMessageId = (string) $response->json('messages.0.id');
        if ($providerMessageId === '') {
            throw new RuntimeException('WhatsApp accepted the request without returning a message ID.');
        }

        return [
            'provider_message_id' => $providerMessageId,
            'provider' => 'whatsapp',
        ];
    }

    private function sendMeta(string $channel, ?string $pageOrInstagramId, string $token, AiConversation $conversation, string $recipient, string $body): array
    {
        $this->assertMetaReplyWindow($conversation);

        if (blank($pageOrInstagramId)) {
            throw new RuntimeException('Meta Page or Instagram account ID is missing.');
        }

        $version = (string) config('ai-assistant.meta_graph_version', 'v27.0');
        $response = Http::withToken($token)
            ->acceptJson()
            ->asJson()
            ->timeout(20)
            ->post('https://graph.facebook.com/'.$version.'/'.$pageOrInstagramId.'/messages', [
                'recipient' => ['id' => $recipient],
                'messaging_type' => 'RESPONSE',
                'message' => ['text' => mb_substr($body, 0, 2000)],
            ]);

        if (! $response->successful()) {
            throw new RuntimeException(ucfirst($channel).' delivery failed with HTTP '.$response->status().'.');
        }

        $providerMessageId = (string) $response->json('message_id');
        if ($providerMessageId === '') {
            throw new RuntimeException(ucfirst($channel).' accepted the request without returning a message ID.');
        }

        return [
            'provider_message_id' => $providerMessageId,
            'provider' => $channel,
        ];
    }

    private function assertMetaReplyWindow(AiConversation $conversation): void
    {
        $lastInbound = $conversation->messages()
            ->where('direction', 'inbound')
            ->latest('created_at')
            ->first();

        if (! $lastInbound || $lastInbound->created_at->lt(now()->subHours(24))) {
            throw new RuntimeException('The 24-hour customer-service reply window has expired. Use an approved template or wait for the customer to message again.');
        }
    }
}
