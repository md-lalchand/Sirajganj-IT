<?php

namespace App\Jobs;

use App\Models\AiMessage;
use App\Services\AiAssistant\OutboundMessageSender;
use Illuminate\Bus\Queueable;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Foundation\Bus\Dispatchable;
use Illuminate\Queue\InteractsWithQueue;
use Illuminate\Queue\SerializesModels;
use Illuminate\Support\Facades\DB;
use Throwable;

class SendAiOutboundMessage implements ShouldQueue
{
    use Dispatchable, InteractsWithQueue, Queueable, SerializesModels;

    public int $tries = 1;

    public function __construct(public int $messageId)
    {
    }

    public function handle(OutboundMessageSender $sender): void
    {
        $message = DB::transaction(function (): ?AiMessage {
            $message = AiMessage::query()->whereKey($this->messageId)->lockForUpdate()->first();

            if ($message === null || $message->status !== 'queued') {
                return null;
            }

            $message->forceFill(['status' => 'sending', 'failure_reason' => null])->save();

            return $message;
        });

        if ($message === null) {
            return;
        }

        try {
            $delivery = $sender->send($message);
            $message->refresh();
            $message->forceFill([
                'status' => 'sent',
                'sent_at' => now(),
                'failure_reason' => null,
                'metadata' => array_merge($message->metadata ?? [], $delivery),
            ])->save();
        } catch (Throwable $exception) {
            $message->refresh();
            $message->forceFill([
                'status' => 'failed',
                'failure_reason' => mb_substr($exception->getMessage(), 0, 500),
            ])->save();

            report($exception);
        }
    }
}
