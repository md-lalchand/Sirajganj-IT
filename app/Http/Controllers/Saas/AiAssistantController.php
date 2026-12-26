<?php

namespace App\Http\Controllers\Saas;

use App\Http\Controllers\Controller;
use App\Jobs\SendAiOutboundMessage;
use App\Models\AiChannelConnection;
use App\Models\AiConversation;
use App\Models\AiFollowUpRule;
use App\Models\AiKnowledgeItem;
use App\Models\AiMessage;
use App\Models\CommercialTenant;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;
use Illuminate\View\View;

class AiAssistantController extends Controller
{
    public function index(Request $request, CommercialTenant $tenant): View
    {
        $this->authorizeMember($request, $tenant);

        return view('saas.ai.index', [
            'tenant' => $tenant,
            'connections' => AiChannelConnection::query()->where('tenant_id', $tenant->id)->withCount('conversations')->latest()->get(),
            'conversations' => AiConversation::query()->where('tenant_id', $tenant->id)->with(['connection', 'messages' => fn ($query) => $query->latest('id')->limit(1)])->latest('last_message_at')->paginate(20),
            'knowledgeItems' => AiKnowledgeItem::query()->where('tenant_id', $tenant->id)->latest()->get(),
            'followUpRules' => AiFollowUpRule::query()->where('tenant_id', $tenant->id)->latest()->get(),
            'availableChannels' => ['messenger' => 'Facebook Messenger', 'whatsapp' => 'WhatsApp', 'instagram' => 'Instagram', 'telegram' => 'Telegram', 'website' => 'Website Chat'],
            'aiConfigured' => (bool) config('ai-assistant.enabled') && filled(config('ai-assistant.api_key')),
        ]);
    }

    public function storeChannel(Request $request, CommercialTenant $tenant): RedirectResponse
    {
        $this->authorizeMember($request, $tenant, true);
        $data = $request->validate([
            'channel' => ['required', 'in:messenger,whatsapp,instagram,telegram,website'],
            'name' => ['required', 'string', 'max:120'],
            'provider_account_id' => ['nullable', 'string', 'max:190'],
            'access_token' => ['nullable', 'string', 'max:5000'],
            'app_secret' => ['nullable', 'string', 'max:5000'],
        ]);

        $webhookToken = Str::random(64);
        AiChannelConnection::query()->create([
            'tenant_id' => $tenant->id,
            ...$data,
            'webhook_token' => $webhookToken,
            'status' => 'pending',
        ]);

        return redirect()->route('saas.workspace.ai.index', $tenant)
            ->with('success', 'Channel endpoint created. Provider verification and outbound permissions must be completed before live replies.')
            ->with('new_webhook_token', $webhookToken);
    }

    public function storeKnowledge(Request $request, CommercialTenant $tenant): RedirectResponse
    {
        $this->authorizeMember($request, $tenant, true);
        $data = $request->validate([
            'title' => ['required', 'string', 'min:2', 'max:180'],
            'content' => ['required', 'string', 'min:10', 'max:20000'],
        ]);
        AiKnowledgeItem::query()->create(['tenant_id' => $tenant->id, ...$data, 'source_type' => 'manual', 'is_active' => true]);

        return back()->with('success', 'Business knowledge saved for the AI assistant.');
    }

    public function deleteKnowledge(Request $request, CommercialTenant $tenant, AiKnowledgeItem $knowledge): RedirectResponse
    {
        $this->authorizeMember($request, $tenant, true);
        abort_unless($knowledge->tenant_id === $tenant->id, 404);
        $knowledge->delete();

        return back()->with('success', 'Knowledge item deleted.');
    }

    public function storeFollowUpRule(Request $request, CommercialTenant $tenant): RedirectResponse
    {
        $this->authorizeMember($request, $tenant, true);
        $data = $request->validate([
            'name' => ['required', 'string', 'max:120'],
            'delay_minutes' => ['required', 'integer', 'min:15', 'max:43200'],
            'message_template' => ['required', 'string', 'min:5', 'max:2000'],
        ]);
        AiFollowUpRule::query()->create(['tenant_id' => $tenant->id, ...$data, 'is_active' => false]);

        return back()->with('success', 'Follow-up rule saved disabled. Enable only after an outbound channel is verified.');
    }

    public function showConversation(Request $request, CommercialTenant $tenant, AiConversation $conversation): View
    {
        $this->authorizeMember($request, $tenant);
        abort_unless($conversation->tenant_id === $tenant->id, 404);

        return view('saas.ai.conversation', [
            'tenant' => $tenant,
            'conversation' => $conversation->load(['connection', 'messages' => fn ($query) => $query->oldest('id')]),
        ]);
    }

    public function reply(Request $request, CommercialTenant $tenant, AiConversation $conversation): RedirectResponse
    {
        $this->authorizeMember($request, $tenant, true);
        abort_unless($conversation->tenant_id === $tenant->id, 404);
        $data = $request->validate(['body' => ['required', 'string', 'min:1', 'max:4000']]);

        $conversation->messages()->create([
            'direction' => 'outbound',
            'sender_type' => 'human',
            'body' => $data['body'],
            'status' => 'draft',
            'ai_generated' => false,
        ]);
        $conversation->forceFill(['status' => 'needs_human'])->save();

        return back()->with('success', 'Reply saved as a draft. It has not been sent to the customer.');
    }

    public function sendMessage(Request $request, CommercialTenant $tenant, AiConversation $conversation, AiMessage $message): RedirectResponse
    {
        $this->authorizeMember($request, $tenant, true);
        abort_unless($conversation->tenant_id === $tenant->id, 404);
        abort_unless($message->conversation_id === $conversation->id, 404);
        abort_unless($message->direction === 'outbound', 422);

        $queued = DB::transaction(function () use ($message): bool {
            $locked = AiMessage::query()->whereKey($message->id)->lockForUpdate()->first();

            if (! $locked || $locked->status !== 'draft') {
                return false;
            }

            $locked->forceFill(['status' => 'queued'])->save();

            return true;
        });

        if (! $queued) {
            return back()->withErrors(['body' => 'This message is no longer an unsent draft.']);
        }

        SendAiOutboundMessage::dispatch($message->id);

        return back()->with('success', 'Message queued for delivery. Check its delivery status before taking further action.');
    }

    private function authorizeMember(Request $request, CommercialTenant $tenant, bool $write = false): void
    {
        abort_unless(config('commercial.saas.enabled'), 404);
        $member = $tenant->members()->whereKey($request->user()->id)->first();
        abort_unless($member, 404);
        if ($write) {
            abort_unless(in_array($member->pivot->role, ['owner', 'admin', 'editor'], true), 403);
        }
        abort_unless(in_array($tenant->status, ['trial', 'active'], true), 402);
        abort_if($tenant->status === 'trial' && $tenant->trial_ends_at?->isPast(), 402);
    }
}
