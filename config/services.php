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

    'stripe' => [
    'key' => env('STRIPE_KEY'),
    'secret' => env('STRIPE_SECRET'),
    'webhook_secret' => env('STRIPE_WEBHOOK_SECRET'),
],

'frontend' => [
    'url' => env('FRONTEND_URL', 'http://localhost:5173'),
],

    'gemini' => [
        'key' => env('GEMINI_API_KEY'),
        'model' => env('GEMINI_MODEL', 'gemini-3.5-flash-lite'),
        'base_url' => env('GEMINI_BASE_URL', 'https://generativelanguage.googleapis.com/v1beta'),
        'timeout' => (int) env('GEMINI_TIMEOUT', 90),
    ],

 'balamcore' => [
    'base_url' => env('BALAMCORE_API_URL'),
    'api_key' => env('BALAMCORE_API_KEY'),
    'timeout' => (int) env('BALAMCORE_TIMEOUT', 60),
    'workspace_id' => (int) env('BALAMCORE_WORKSPACE_ID', 0),
],

    /*
    | Para consumidores externos del listado de folios G-SEA (docs/INTEGRACION_LISTADO_FOLIOS.md).
    | En el servidor G-SEA las keys viven en integration_api_keys (php artisan gsea:api-key).
    */
    'gsea_listados' => [
        'public_base_url' => env('GSEA_PUBLIC_API_URL', env('APP_URL').'/api'),
    ],    

];
