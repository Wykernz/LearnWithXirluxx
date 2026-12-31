<?php

declare(strict_types=1);

return [
    /*
    |--------------------------------------------------------------------------
    | Default AI Provider & Global Safety Guards
    |--------------------------------------------------------------------------
    */
    'default_provider' => env('AI_DEFAULT_PROVIDER', 'gemini'),
    'unlimited_chat' => (bool) env('AI_UNLIMITED_CHAT', true),
    'allow_paid_models' => (bool) env('AI_ALLOW_PAID_MODELS', false),
    'default_timeout_seconds' => (int) env('AI_TIMEOUT_SECONDS', 20),
    'default_max_output_tokens' => (int) env('AI_MAX_OUTPUT_TOKENS', 1024),

    /*
    |--------------------------------------------------------------------------
    | Intelligent Routing & Fallback Guardrails
    |--------------------------------------------------------------------------
    */
    'routing' => [
        'default_max_retries' => (int) env('AI_ROUTING_DEFAULT_MAX_RETRIES', 0),
        'max_retries_cap' => 2,
        'default_allow_paid_fallback' => false,
        'transient_error_codes' => [
            'connection_timeout',
            'http_500',
            'http_502',
            'http_503',
            'http_504',
        ],
    ],

    /*
    |--------------------------------------------------------------------------
    | Safe Shared Response Caching (Generic Non-Personalized Prompts Only)
    |--------------------------------------------------------------------------
    */
    'cache' => [
        'enabled' => (bool) env('AI_CACHE_ENABLED', true),
        'ttl_seconds' => (int) env('AI_CACHE_TTL_SECONDS', 3600),
        'key_prefix' => 'xirluxx:ai:shared:v1:',
        'max_prompt_length' => 400,
        'cacheable_categories' => [
            'programming_explanation',
            'quiz_generation',
            'simple_chat',
        ],
    ],

    /*
    |--------------------------------------------------------------------------
    | Multi-Model Parallel Processing (Simultaneous Free AIs Enabled by Default)
    |--------------------------------------------------------------------------
    */
    'parallel' => [
        'enabled' => (bool) env('AI_PARALLEL_ENABLED', true),
        'max_models' => (int) env('AI_PARALLEL_MAX_MODELS', 6),
        'hard_max_models' => 6,
        'timeout_seconds' => (int) env('AI_PARALLEL_TIMEOUT_SECONDS', 20),
        'eligible_categories' => [
            'programming_explanation',
            'complex_debugging',
            'code_review',
            'quiz_generation',
            'answer_evaluation',
            'document_analysis',
            'simple_chat',
        ],
    ],

    /*
    |--------------------------------------------------------------------------
    | Multi-LLM Provider Configurations (Server-Side Only — Never Expose to JS)
    |--------------------------------------------------------------------------
    */
    'providers' => [
        'gemini' => [
            'enabled' => (bool) env('GEMINI_ENABLED', true),
            'api_key' => env('GEMINI_API_KEY'),
            'base_url' => env('GEMINI_BASE_URL', 'https://generativelanguage.googleapis.com/v1beta'),
            'default_model' => env('GEMINI_MODEL', 'gemini-3.5-flash-lite'),
            'timeout' => (int) env('GEMINI_TIMEOUT_SECONDS', 20),
            'max_output_tokens' => (int) env('GEMINI_MAX_OUTPUT_TOKENS', 1024),
        ],

        'openrouter' => [
            'enabled' => (bool) env('OPENROUTER_ENABLED', false),
            'api_key' => env('OPENROUTER_API_KEY'),
            'base_url' => env('OPENROUTER_BASE_URL', 'https://openrouter.ai/api/v1'),
            'default_model' => env('OPENROUTER_MODEL', 'meta-llama/llama-3.3-70b-instruct:free'),
            'timeout' => (int) env('OPENROUTER_TIMEOUT_SECONDS', 25),
            'max_output_tokens' => (int) env('OPENROUTER_MAX_OUTPUT_TOKENS', 1024),
            'site_url' => env('APP_URL', 'http://localhost'),
            'site_name' => env('APP_NAME', 'Xirluxxkodo'),
        ],

        'groq' => [
            'enabled' => (bool) env('GROQ_ENABLED', false),
            'api_key' => env('GROQ_API_KEY'),
            'base_url' => env('GROQ_BASE_URL', 'https://api.groq.com/openai/v1'),
            'default_model' => env('GROQ_MODEL', 'llama-3.3-70b-versatile'),
            'timeout' => (int) env('GROQ_TIMEOUT_SECONDS', 20),
            'max_output_tokens' => (int) env('GROQ_MAX_OUTPUT_TOKENS', 1024),
        ],

        'cloudflare' => [
            'enabled' => (bool) env('CLOUDFLARE_AI_ENABLED', false),
            'api_key' => env('CLOUDFLARE_AI_API_TOKEN'),
            'account_id' => env('CLOUDFLARE_ACCOUNT_ID'),
            'base_url' => env('CLOUDFLARE_AI_BASE_URL', 'https://api.cloudflare.com/client/v4/accounts'),
            'default_model' => env('CLOUDFLARE_AI_MODEL', '@cf/meta/llama-3.3-70b-instruct-fp8-fast'),
            'timeout' => (int) env('CLOUDFLARE_AI_TIMEOUT_SECONDS', 25),
            'max_output_tokens' => (int) env('CLOUDFLARE_AI_MAX_OUTPUT_TOKENS', 1024),
        ],

        'nvidia_nim' => [
            'enabled' => (bool) env('NVIDIA_NIM_ENABLED', false),
            'api_key' => env('NVIDIA_NIM_API_KEY'),
            'base_url' => env('NVIDIA_NIM_BASE_URL', 'https://integrate.api.nvidia.com/v1'),
            'default_model' => env('NVIDIA_NIM_MODEL', 'meta/llama-3.1-70b-instruct'),
            'timeout' => (int) env('NVIDIA_NIM_TIMEOUT_SECONDS', 25),
            'max_output_tokens' => (int) env('NVIDIA_NIM_MAX_OUTPUT_TOKENS', 1024),
        ],

        'cerebras' => [
            'enabled' => (bool) env('CEREBRAS_ENABLED', false),
            'api_key' => env('CEREBRAS_API_KEY'),
            'base_url' => env('CEREBRAS_BASE_URL', 'https://api.cerebras.ai/v1'),
            'default_model' => env('CEREBRAS_MODEL', 'llama-3.3-70b'),
            'timeout' => (int) env('CEREBRAS_TIMEOUT_SECONDS', 20),
            'max_output_tokens' => (int) env('CEREBRAS_MAX_OUTPUT_TOKENS', 1024),
        ],
    ],
];
