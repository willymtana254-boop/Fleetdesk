<?php

return [
    // "mock" works with no WhatsApp/SMS account: messages are only stored and shown in the Messages page.
    // Switch to "live" once you have Meta WhatsApp Cloud API and/or Africa's Talking credentials.
    'driver' => env('MESSAGING_DRIVER', 'mock'),

    // Long random string in the webhook URLs (/hooks/chat/{secret}, /hooks/sms/{secret}).
    'webhook_secret' => env('MESSAGING_WEBHOOK_SECRET', 'change-me-too'),

    'whatsapp' => [
        'token' => env('WHATSAPP_TOKEN'),                    // permanent system-user access token
        'phone_number_id' => env('WHATSAPP_PHONE_NUMBER_ID'),
        'verify_token' => env('WHATSAPP_VERIFY_TOKEN'),      // any string; you also type it into Meta's webhook form
        'app_secret' => env('WHATSAPP_APP_SECRET'),          // verifies Meta's X-Hub-Signature-256 header
        'graph_version' => env('WHATSAPP_GRAPH_VERSION', 'v21.0'),
    ],

    'sms' => [
        'username' => env('AT_USERNAME', 'sandbox'),
        'api_key' => env('AT_API_KEY'),
        'sender_id' => env('AT_SENDER_ID'),
        'sandbox' => env('AT_SANDBOX', true),
    ],
];
