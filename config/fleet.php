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
];
