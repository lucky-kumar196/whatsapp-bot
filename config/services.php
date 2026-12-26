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

    'slack' => [
        'notifications' => [
            'bot_user_oauth_token' => env('SLACK_BOT_USER_OAUTH_TOKEN'),
            'channel' => env('SLACK_BOT_USER_DEFAULT_CHANNEL'),
        ],
    ],

    'whatsapp' => [
        'token' => env('WHATSAPP_TOKEN'),
        'phone_id' => env('WHATSAPP_PHONE_NUMBER_ID'),
        'verify_token' => env('WHATSAPP_VERIFY_TOKEN', 'secret_123'),
        'version' => env('WHATSAPP_API_VERSION', 'v25.0'),
    ],

    'admin_alert' => [
        'phone' => env('ADMIN_ALERT_PHONE'),
        'phone_id' => env('SYSTEM_WA_PHONE_ID'),
        'token' => env('SYSTEM_WA_TOKEN'),
        'version' => env('WHATSAPP_API_VERSION', 'v25.0'),
    ],

    'admin_panel' => [
        'username' => env('ADMIN_PANEL_USERNAME'),
        'password' => env('ADMIN_PANEL_PASSWORD'),
    ],

    'razorpay' => [
        'key_id' => env('RAZORPAY_KEY_ID'),
        'key_secret' => env('RAZORPAY_KEY_SECRET'),
        'price_basic' => (int) env('RAZORPAY_PRICE_BASIC', 49900),
        'price_pro' => (int) env('RAZORPAY_PRICE_PRO', 99900),
    ],

];
