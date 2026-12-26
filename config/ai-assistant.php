<?php

return [
    'enabled' => (bool) env('AI_ASSISTANT_ENABLED', false),
    'base_url' => rtrim((string) env('AI_ASSISTANT_BASE_URL', 'https://api.openai.com/v1'), '/'),
    'api_key' => env('AI_ASSISTANT_API_KEY', ''),
    'meta_graph_version' => env('AI_ASSISTANT_META_GRAPH_VERSION', 'v27.0'),
    'model' => env('AI_ASSISTANT_MODEL', 'gpt-4o-mini'),
    'timeout' => (int) env('AI_ASSISTANT_TIMEOUT', 20),
    'max_context_items' => (int) env('AI_ASSISTANT_MAX_CONTEXT_ITEMS', 12),
];
