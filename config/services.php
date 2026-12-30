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
        'token' => env('POSTMARK_TOKEN'),
    ],

    'openai' => [
        'key' => env('OPENAI_API_KEY'),
        'assistant_id' => env('OPENAI_ASSISTANT_ID'),
    ],


    'ses' => [
        'key' => env('AWS_ACCESS_KEY_ID'),
        'secret' => env('AWS_SECRET_ACCESS_KEY'),
        'region' => env('AWS_DEFAULT_REGION', 'us-east-1'),
    ],

    'resend' => [
        'key' => env('RESEND_KEY'),
    ],

    'slack' => [
        'notifications' => [
            'bot_user_oauth_token' => env('SLACK_BOT_USER_OAUTH_TOKEN'),
            'channel' => env('SLACK_BOT_USER_DEFAULT_CHANNEL'),
        ],
        'webhook' => env('SLACK_WEBHOOK_URL'),
    ],

    'assemblyai' => [
        'api_key' => env('ASSEMBLYAI_API_KEY'),
    ],

    'google' => [
        'cloud' => [
            'credentials' => env('GOOGLE_CLOUD_CREDENTIALS'),
        ],
        'cloud_credentials' => env('GOOGLE_CLOUD_CREDENTIALS'),
        'client_id' => env('GOOGLE_CLIENT_ID'),
        'client_secret' => env('GOOGLE_CLIENT_SECRET'),
        'redirect_uri' => env('GOOGLE_REDIRECT_URI'),
    ],

    'twilio' => [
        'sid' => env('TWILIO_SID', env('TWILIO_ACCOUNT_SID')),
        'token' => env('TWILIO_TOKEN', env('TWILIO_AUTH_TOKEN')),
        'from' => env('TWILIO_FROM', env('TWILIO_FROM_NUMBER')),
    ],

    'availity' => [
        'npi' => env('AVAILITY_PROVIDER_NPI'),
    ],

    'change_healthcare' => [
        'npi' => env('CHANGE_HEALTHCARE_NPI'),
    ],

    'waystar' => [
        'npi' => env('WAYSTAR_NPI'),
    ],

    'push_notifications' => [
        'fcm' => [
            'server_key' => env('FCM_SERVER_KEY'),
        ],
    ],

    'clearinghouse' => [
        'auth_url' => env('CLEARINGHOUSE_AUTH_URL', 'https://api.clearinghouse.com/auth'),
        'submit_url' => env('CLEARINGHOUSE_SUBMIT_URL', 'https://api.clearinghouse.com/submit'),
        'status_url' => env('CLEARINGHOUSE_STATUS_URL', 'https://api.clearinghouse.com/status'),
        'responses_url' => env('CLEARINGHOUSE_RESPONSES_URL', 'https://api.clearinghouse.com/responses'),
    ],

    'medical' => [
        'transcription_provider' => env('TRANSCRIPTION_PROVIDER', 'assemblyai'),
    ],

    'python' => [
        'binary' => env('PYTHON_BINARY'),
        'timeout' => (int) env('PYTHON_PROCESS_TIMEOUT', 30),
        'training_timeout' => (int) env('PYTHON_TRAINING_TIMEOUT', 300),
        'model_dir' => env('PYTHON_MODEL_DIR'),
    ],

    'ffmpeg' => [
        'binary' => env('FFMPEG_BINARY', 'ffmpeg'),
        'ffprobe_binary' => env('FFPROBE_BINARY', 'ffprobe'),
        'timeout' => (int) env('FFMPEG_TIMEOUT', 60),
    ],

    'doctor_domains' => [
        'cache_ttl' => (int) env('DOCTOR_DOMAINS_CACHE_TTL', 300),
    ],

    'google_analytics' => [
        'tracking_id' => env('GOOGLE_ANALYTICS_TRACKING_ID'),
    ],

    'dental' => [
        // Digits only (e.g. 962790000000). Blank falls back to the contact page.
        'support_whatsapp' => env('MEDCURA_SUPPORT_WHATSAPP'),
    ],

];
