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

    'webex' => [
        'client_id' => env('WEBEX_CLIENT_ID'),
        'client_secret' => env('WEBEX_CLIENT_SECRET'),
        // Long-lived token for the single host account, shown once by /admin/webex/connect.
        'refresh_token' => env('WEBEX_REFRESH_TOKEN'),
        // Set only when using a Service App: the licensed host whose meetings the
        // app manages. Sent as hostEmail on every meeting call.
        'host_email' => env('WEBEX_HOST_EMAIL'),
        'base_url' => env('WEBEX_BASE_URL', 'https://webexapis.com/v1'),
        'scopes' => 'meeting:schedules_read meeting:schedules_write meeting:participants_read',
    ],

    'admin' => [
        'password' => env('ADMIN_PASSWORD'),
    ],

    'slack' => [
        'notifications' => [
            'bot_user_oauth_token' => env('SLACK_BOT_USER_OAUTH_TOKEN'),
            'channel' => env('SLACK_BOT_USER_DEFAULT_CHANNEL'),
        ],
    ],

];
