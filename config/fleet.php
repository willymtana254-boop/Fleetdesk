<?php

return [
    // Printed at the top of waybills and receipts.
    'company' => [
        'name' => env('FLEET_COMPANY_NAME', 'FleetDesk Logistics'),
        'phone' => env('FLEET_COMPANY_PHONE'),
        'email' => env('FLEET_COMPANY_EMAIL'),
        'address' => env('FLEET_COMPANY_ADDRESS', 'Eldoret, Kenya'),
        'paybill' => env('FLEET_PAYBILL'),   // shown as "Pay to Paybill ..., account = Trip ID"
    ],

    // Send the waybill + receipts to the client automatically the moment a trip is marked Delivered.
    'auto_send_documents' => (bool) env('FLEET_AUTO_SEND_DOCS', false),
    'auto_send_channels' => array_values(array_filter(array_map('trim', explode(',', (string) env('FLEET_AUTO_SEND_CHANNELS', 'email,whatsapp'))))),

    // First manager account for a fresh production database (see `php artisan fleet:ensure-admin`).
    // Only used when no manager exists yet; remove the password from the environment afterwards.
    'admin' => [
        'name' => env('FLEET_ADMIN_NAME', 'Fleet Manager'),
        'email' => env('FLEET_ADMIN_EMAIL'),
        'password' => env('FLEET_ADMIN_PASSWORD'),
    ],
];
