<?php

return [

    /*
    |--------------------------------------------------------------------------
    | Third Party Services
    |--------------------------------------------------------------------------
    |
    | This file is for storing the credentials for third party services such
    | as Resend, Postmark, AWS, and more. This file provides the de facto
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

    'sms' => [
        'base_url' => env('SMS_BASE_URL', 'https://messaging-service.co.tz/link/sms/v1/text/single'),
        'username' => env('SMS_USERNAME'),
        'password' => env('SMS_PASSWORD'),
        'from' => env('SMS_FROM', 'OfisiLink'),
        'verify_ssl' => (bool) env('SMS_VERIFY_SSL', true),
        'per_minute' => (int) env('SMS_PER_MINUTE', 300),
    ],

    'slack' => [
        'notifications' => [
            'bot_user_oauth_token' => env('SLACK_BOT_USER_OAUTH_TOKEN'),
            'channel' => env('SLACK_BOT_USER_DEFAULT_CHANNEL'),
        ],
    ],

    'turnstile' => [
        'site_key' => env('CLOUDFLARE_TURNSTILE_SITE_KEY'),
        'secret_key' => env('CLOUDFLARE_TURNSTILE_SECRET_KEY'),
    ],

    /*
    | WATI WhatsApp API credentials for later outbound messaging.
    | Delivery still uses wa.me click-to-chat until a sender is wired up.
    | Host examples: https://live-mt-server.wati.io (Global), https://eu-api.wati.io (EU)
    */
    'wati' => [
        'token' => env('WATI_API_TOKEN'),
        // Host only, no /api suffix. Paths are appended by the client.
        'api_host' => rtrim((string) env('WATI_API_HOST', 'https://live-mt-server.wati.io'), '/'),
    ],

    'canva' => [
        'client_id' => env('CANVA_CLIENT_ID'),
        'client_secret' => env('CANVA_CLIENT_SECRET'),
        'redirect_uri' => env(
            'CANVA_REDIRECT_URI',
            env('APP_ENV') === 'local'
                ? 'http://127.0.0.1:'.env('CANVA_LOCAL_PORT', '3001').'/auth/canva/callback'
                : rtrim((string) env('APP_URL', ''), '/').'/auth/canva/callback'
        ),
        'local_port' => (int) env('CANVA_LOCAL_PORT', 3001),
        // Set false until Return navigation + Return URL are configured in the Canva portal.
        'return_navigation' => (bool) env('CANVA_RETURN_NAVIGATION', false),
        'scopes' => env('CANVA_SCOPES', 'design:content:write design:content:read design:meta:read asset:write'),
        'design_width' => (int) env('CANVA_DESIGN_WIDTH', 1080),
        'design_height' => (int) env('CANVA_DESIGN_HEIGHT', 1520),
    ],

];
