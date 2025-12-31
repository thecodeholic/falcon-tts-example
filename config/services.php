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

    'openai' => [
        'api_key' => env('OPENAI_API_KEY'),
        'model_whisper' => env('OPENAI_MODEL_WHISPER', 'whisper-1'),
        'model_translation' => env('OPENAI_MODEL_TRANSLATION', 'gpt-4o-mini'),
        'model_tts' => env('OPENAI_MODEL_TTS', 'gpt-4o-mini-tts'),
    ],

    'tts' => [
        'provider' => env('TTS_PROVIDER', 'murf'), // 'openai' or 'murf'
    ],

    'murf' => [
        'api_key' => env('MURF_API_KEY'),
        'api_url' => env('MURF_API_URL', 'https://global.api.murf.ai/v1'),
    ],

];
