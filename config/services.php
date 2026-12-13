<?php

return [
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

    'buatqris' => [
        'base_url' => env('BUATQRIS_BASE_URL', 'https://app.buatqris.site/api'),
        'account_id' => env('BUATQRIS_ACCOUNT_ID'),
        'secret_token' => env('BUATQRIS_SECRET_TOKEN'),
        'webhook_secret' => env('BUATQRIS_WEBHOOK_SECRET'),
        'qris_method' => env('BUATQRIS_QRIS_METHOD', 'qris_two'),
        'fee_by' => env('BUATQRIS_FEE_BY', 'user'),
        'test_mode' => filter_var(env('BUATQRIS_TEST_MODE', true), FILTER_VALIDATE_BOOLEAN),
        'callback_url' => env('BUATQRIS_CALLBACK_URL'),
        'ca_bundle' => env('BUATQRIS_CA_BUNDLE'),
    ],

];
