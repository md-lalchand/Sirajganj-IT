<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\AiChannelConnection;
use App\Models\AiConversation;
use App\Models\AiFollowUpRule;
use App\Models\AiKnowledgeItem;
use Illuminate\View\View;

class AiAssistantController extends Controller
{
    public function index(): View
    {
        return view('admin.ai-engagement', [
            'connections' => AiChannelConnection::query()
                ->with('tenant:id,name,slug')
                ->withCount('conversations')
                ->latest()
                ->paginate(30),
            'conversationCount' => AiConversation::query()->count(),
            'openConversationCount' => AiConversation::query()->whereIn('status', ['open', 'needs_human'])->count(),
            'knowledgeCount' => AiKnowledgeItem::query()->count(),
            'followUpRuleCount' => AiFollowUpRule::query()->count(),
            'aiConfigured' => (bool) config('ai-assistant.enabled') && filled(config('ai-assistant.api_key')),
        ]);
    }
}
