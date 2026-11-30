<?php

return [
    // "mock" works with no Safaricom account. Switch to "daraja" once you have credentials.
    'driver' => env('MPESA_DRIVER', 'mock'),
    'env' => env('MPESA_ENV', 'sandbox'), // sandbox | production

    'consumer_key' => env('MPESA_CONSUMER_KEY'),
    'consumer_secret' => env('MPESA_CONSUMER_SECRET'),
    'shortcode' => env('MPESA_SHORTCODE'),
    'passkey' => env('MPESA_PASSKEY'),
    // CustomerPayBillOnline (Paybill) or CustomerBuyGoodsOnline (Till)
    'transaction_type' => env('MPESA_TRANSACTION_TYPE', 'CustomerPayBillOnline'),
    'till_number' => env('MPESA_TILL_NUMBER'), // PartyB for Till STK pushes

    // B2C (driver disbursements)
    'initiator_name' => env('MPESA_INITIATOR_NAME'),
    'initiator_password' => env('MPESA_INITIATOR_PASSWORD'),
    'cert_path' => env('MPESA_CERT_PATH', storage_path('app/mpesa/SandboxCertificate.cer')),

    // Public HTTPS URL Safaricom can reach (ngrok / Cloudflare Tunnel in dev)
    'callback_base_url' => env('MPESA_CALLBACK_BASE_URL'),
    // Long random string; part of the webhook URL because Daraja callbacks are unsigned.
    'webhook_secret' => env('MPESA_WEBHOOK_SECRET', 'change-me'),
];
