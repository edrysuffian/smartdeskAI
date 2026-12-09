<?php

return [

    /*
    |--------------------------------------------------------------------------
    | AI Driver
    |--------------------------------------------------------------------------
    |
    | Supported: "openai", "anthropic", "fake", "fallback"
    |
    */

    'driver' => env('AI_DRIVER', 'fake'),

    'timeout' => (int) env('AI_TIMEOUT', 30),

    'retries' => (int) env('AI_RETRIES', 2),

    'openai' => [
        'api_key' => env('OPENAI_API_KEY'),
        'model' => env('OPENAI_MODEL', 'gpt-4o-mini'),
        'base_url' => env('OPENAI_BASE_URL', 'https://api.openai.com/v1'),
        'embedding_model' => env('OPENAI_EMBEDDING_MODEL', 'text-embedding-3-small'),
    ],

    'anthropic' => [
        'api_key' => env('ANTHROPIC_API_KEY'),
        'model' => env('ANTHROPIC_MODEL', 'claude-3-5-haiku-latest'),
        'base_url' => env('ANTHROPIC_BASE_URL', 'https://api.anthropic.com/v1'),
        'version' => env('ANTHROPIC_VERSION', '2023-06-01'),
    ],

    'fallback_driver' => env('AI_FALLBACK_DRIVER', 'openai'),

    'draft_cache_ttl' => (int) env('AI_DRAFT_CACHE_TTL', 600),

];
