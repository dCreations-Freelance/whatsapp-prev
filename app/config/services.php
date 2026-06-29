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

    'whatsapp' => [
        'phone_number_id' => env('WHATSAPP_PHONE_NUMBER_ID'),
        'business_account_id' => env('WHATSAPP_BUSINESS_ACCOUNT_ID'),
        'access_token' => env('WHATSAPP_ACCESS_TOKEN'),
        'verify_token' => env('WHATSAPP_VERIFY_TOKEN'),
        'app_secret' => env('WHATSAPP_APP_SECRET'),
        'api_version' => env('WHATSAPP_API_VERSION', 'v20.0'),
        'api_base_url' => 'https://graph.facebook.com',
        'templates' => [
            'first_reminder' => env('WHATSAPP_TEMPLATE_FIRST_REMINDER', 'first_reminder'),
            'second_reminder' => env('WHATSAPP_TEMPLATE_SECOND_REMINDER', 'second_reminder'),
        ],
        'template_language' => env('WHATSAPP_TEMPLATE_LANGUAGE', 'es_ES'),
    ],

    'telegram' => [
        'bot_token' => env('TELEGRAM_BOT_TOKEN'),
        'webhook_secret' => env('TELEGRAM_WEBHOOK_SECRET'),
        'api_base_url' => 'https://api.telegram.org',
        'parse_mode' => env('TELEGRAM_PARSE_MODE', ''),
    ],

    'messaging' => [
        'default_provider' => env('MESSAGING_PROVIDER', 'whatsapp'),
    ],

    'ai' => [
        'provider' => env('AI_PROVIDER', 'opencode-go'),
        'base_url' => env('AI_BASE_URL', 'https://opencode.ai/zen/go/v1'),
        'model' => env('AI_MODEL', 'deepseek-v4-flash'),
        'api_key' => env('AI_API_KEY'),
        'confidence_threshold' => (float) env('AI_CONFIDENCE_THRESHOLD', 0.75),
        'timeout' => (int) env('AI_TIMEOUT', 15),
        'temperature' => (float) env('AI_TEMPERATURE', 0.2),
        'max_output_tokens' => (int) env('AI_MAX_OUTPUT_TOKENS', 500),
        'history_size' => (int) env('AI_HISTORY_SIZE', 5),
        'use_response_format' => filter_var(env('AI_USE_RESPONSE_FORMAT', true), FILTER_VALIDATE_BOOLEAN),
    ],

];
