<?php

return [
    /*
    |--------------------------------------------------------------------------
    | AI Chat Feature Enabled
    |--------------------------------------------------------------------------
    |
    | Controls whether the AI Chatbot feature is enabled or disabled.
    | When disabled, the chatbot will display a configuration notice.
    |
    */
    'enabled' => filter_var(env('AI_CHAT_ENABLED', false), FILTER_VALIDATE_BOOLEAN),

    /*
    |--------------------------------------------------------------------------
    | AI Provider & Connection Settings
    |--------------------------------------------------------------------------
    |
    | The default AI provider (e.g. openai, compatible gateways),
    | API credentials, model name, and endpoint settings.
    |
    */
    'provider' => env('AI_PROVIDER', 'openai'),
    'api_key' => env('AI_API_KEY'),
    'model' => env('AI_MODEL', 'gpt-4o-mini'),
    'base_url' => env('AI_BASE_URL', 'https://api.openai.com/v1'),
    'max_tokens' => (int) env('AI_MAX_TOKENS', 1200),
    'temperature' => (float) env('AI_TEMPERATURE', 0.2),
    'timeout' => (int) env('AI_TIMEOUT', 30),
    'rate_limit_per_minute' => (int) env('AI_RATE_LIMIT_PER_MINUTE', 10),
];
