<?php

namespace App\Services\Mpesa;

interface MpesaGateway
{
    /**
     * Prompt a customer to pay. Returns Daraja's response, which includes
     * MerchantRequestID and CheckoutRequestID.
     */
    public function stkPush(string $phone, int $amountCents, string $accountRef, string $description): array;

    /**
     * Send money to a phone (per-diem, fuel advance). Returns Daraja's response,
     * which includes ConversationID and OriginatorConversationID.
     */
    public function b2c(string $phone, int $amountCents, string $remarks, string $occasion = ''): array;
}
