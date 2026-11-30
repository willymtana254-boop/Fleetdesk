<?php

namespace App\Services\Mpesa;

use Illuminate\Support\Str;

/**
 * Stand-in for Safaricom so you can build and demo without credentials.
 * It returns Daraja-shaped responses; the controllers then feed the matching
 * fake callback payloads (below) through the same reconciler real callbacks use.
 */
class MockMpesaGateway implements MpesaGateway
{
    public function stkPush(string $phone, int $amountCents, string $accountRef, string $description): array
    {
        return [
            'MerchantRequestID' => 'mock-'.Str::uuid(),
            'CheckoutRequestID' => 'ws_CO_'.Str::upper(Str::random(20)),
            'ResponseCode' => '0',
            'ResponseDescription' => 'Success. Request accepted for processing',
            'CustomerMessage' => 'Success. Request accepted for processing',
        ];
    }

    public function b2c(string $phone, int $amountCents, string $remarks, string $occasion = ''): array
    {
        return [
            'ConversationID' => 'AG_'.Str::upper(Str::random(24)),
            'OriginatorConversationID' => Str::uuid()->toString(),
            'ResponseCode' => '0',
            'ResponseDescription' => 'Accept the service request successfully.',
        ];
    }

    // ---- Fake callback payloads, identical in shape to Safaricom's ----

    public static function receipt(): string
    {
        return 'SIM'.Str::upper(Str::random(7));
    }

    public static function c2bPayload(string $accountRef, int $amountCents, ?string $msisdn = null): array
    {
        return [
            'TransactionType' => 'Pay Bill',
            'TransID' => self::receipt(),
            'TransTime' => now('Africa/Nairobi')->format('YmdHis'),
            'TransAmount' => number_format($amountCents / 100, 2, '.', ''),
            'BusinessShortCode' => '600000',
            'BillRefNumber' => $accountRef,
            'MSISDN' => $msisdn ?: '254700000000',
            'FirstName' => 'Sim',
            'LastName' => 'Customer',
        ];
    }

    public static function stkPayload(string $checkoutRequestId, int $amountCents, string $phone): array
    {
        return ['Body' => ['stkCallback' => [
            'MerchantRequestID' => 'mock',
            'CheckoutRequestID' => $checkoutRequestId,
            'ResultCode' => 0,
            'ResultDesc' => 'The service request is processed successfully.',
            'CallbackMetadata' => ['Item' => [
                ['Name' => 'Amount', 'Value' => $amountCents / 100],
                ['Name' => 'MpesaReceiptNumber', 'Value' => self::receipt()],
                ['Name' => 'TransactionDate', 'Value' => (int) now('Africa/Nairobi')->format('YmdHis')],
                ['Name' => 'PhoneNumber', 'Value' => (int) $phone],
            ]],
        ]]];
    }

    public static function b2cPayload(string $conversationId): array
    {
        return ['Result' => [
            'ResultType' => 0,
            'ResultCode' => 0,
            'ResultDesc' => 'The service request is processed successfully.',
            'OriginatorConversationID' => 'mock',
            'ConversationID' => $conversationId,
            'TransactionID' => self::receipt(),
        ]];
    }
}
