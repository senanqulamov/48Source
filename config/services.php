<?php

return [

    /*
    |--------------------------------------------------------------------------
    | Third Party Services
    |--------------------------------------------------------------------------
    |
    | This file is for storing the credentials for third party services such
    | as Mailgun, Postmark, AWS and more. This file provides the de facto
    | location for this type of information, allowing packages to have
    | a conventional file to locate the various service credentials.
    |
    */

    'postmark' => [
        'key' => env('POSTMARK_API_KEY'),
    ],

    'resend' => [
        'key' => env('RESEND_API_KEY'),
    ],

    'ses' => [
        'key' => env('AWS_ACCESS_KEY_ID'),
        'secret' => env('AWS_SECRET_ACCESS_KEY'),
        'region' => env('AWS_DEFAULT_REGION', 'us-east-1'),
    ],

    'slack' => [
        'notifications' => [
            'bot_user_oauth_token' => env('SLACK_BOT_USER_OAUTH_TOKEN'),
            'channel' => env('SLACK_BOT_USER_DEFAULT_CHANNEL'),
        ],
    ],

    /*
     * The language model behind Ask 48Source. Any provider with an OpenAI-compatible
     * "chat completions" API and tool calling works. Leave ASSISTANT_KEY empty to keep
     * the built-in helper, which sends nothing outside the application.
     */
    'assistant' => [
        'url' => env('ASSISTANT_URL'),
        'key' => env('ASSISTANT_KEY'),
        // One model, or several separated by commas: the next one is asked when the one before is busy or over its limit.
        'model' => env('ASSISTANT_MODEL'),
        'timeout' => (int) env('ASSISTANT_TIMEOUT', 12),
        'hourly' => (int) env('ASSISTANT_HOURLY', 60),
        'max_tokens' => (int) env('ASSISTANT_MAX_TOKENS', 2000),
        // Optional: low, medium or high, for models that think before answering. Low is faster.
        'effort' => env('ASSISTANT_EFFORT'),
    ],

];
