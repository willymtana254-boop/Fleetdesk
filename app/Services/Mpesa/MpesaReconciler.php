<?php

namespace App\Services\Mpesa;

use App\Enums\TxStatus;
use App\Enums\TxType;
use App\Models\Transaction;
use App\Models\Trip;
use App\Support\Phone;
use Illuminate\Database\UniqueConstraintViolationException;
use Illuminate\Support\Facades\DB;
use InvalidArgumentException;

/**
 * Turns Safaricom callbacks into Transactions. Every handler is idempotent:
 * Daraja retries, and the same receipt can reach us more than once.
 */
class MpesaReconciler
{
    public const EVENTS = ['c2b.confirmation', 'stk', 'b2c.result'];

    public function process(string $event, array $payload): ?Transaction
    {
        return match ($event) {
            'c2b.confirmation' => $this->handleC2B($payload),
            'stk' => $this->handleStk($payload),
            'b2c.result' => $this->handleB2C($payload),
            default => throw new InvalidArgumentException("Unknown event {$event}"),
        };
    }

    /** Client paid our Paybill/Till directly. Account number should be the Trip ID. */
    public function handleC2B(array $p): Transaction
    {
        $receipt = (string) ($p['TransID'] ?? '');
        if ($receipt === '') {
            throw new InvalidArgumentException('C2B payload has no TransID');
        }

        if ($existing = Transaction::where('mpesa_receipt', $receipt)->first()) {
            return $existing;
        }

        $ref = isset($p['BillRefNumber']) ? trim((string) $p['BillRefNumber']) : null;
        $trip = $this->findTrip($ref);
        $payer = trim(implode(' ', array_filter([$p['FirstName'] ?? null, $p['MiddleName'] ?? null, $p['LastName'] ?? null])));

        try {
            // Wrapped in a transaction so a duplicate-key error rolls back cleanly (PostgreSQL
            // refuses further queries in a transaction after an error, unlike SQLite/MySQL).
            return DB::transaction(fn () => Transaction::create([
                'trip_id' => $trip?->id,
                'type' => TxType::ClientPayment,
                'status' => $trip ? TxStatus::Matched : TxStatus::Unmatched,
                'amount' => (int) round(((float) ($p['TransAmount'] ?? 0)) * 100),
                'mpesa_receipt' => $receipt,
                'msisdn' => $p['MSISDN'] ?? null, // production C2B v2 sends this hashed
                'account_ref' => $ref,
                'payer_name' => $payer ?: null,
                'raw_payload' => $p,
            ]));
        } catch (UniqueConstraintViolationException) {
            // Two retries raced; the other one won.
            return Transaction::where('mpesa_receipt', $receipt)->firstOrFail();
        }
    }

    /** Result of an STK push we initiated. */
    public function handleStk(array $payload): ?Transaction
    {
        $cb = $payload['Body']['stkCallback'] ?? null;
        if (! $cb) {
            throw new InvalidArgumentException('Not an STK callback');
        }

        $tx = Transaction::where('checkout_request_id', $cb['CheckoutRequestID'] ?? '')->first();
        if (! $tx || $tx->status !== TxStatus::Pending) {
            return $tx; // unknown or already processed
        }

        if ((int) ($cb['ResultCode'] ?? 1) !== 0) {
            $tx->update([
                'status' => TxStatus::Failed,
                'note' => $cb['ResultDesc'] ?? 'Payment not completed',
                'raw_payload' => $payload,
            ]);

            return $tx;
        }

        $meta = collect($cb['CallbackMetadata']['Item'] ?? [])->pluck('Value', 'Name');
        $receipt = (string) ($meta['MpesaReceiptNumber'] ?? '');

        // The same payment may already have arrived through the C2B confirmation URL.
        if ($receipt !== '' && ($dupe = Transaction::where('mpesa_receipt', $receipt)->first())) {
            $tx->delete();

            return $dupe;
        }

        $tx->update([
            'status' => TxStatus::Matched,
            'amount' => (int) round(((float) ($meta['Amount'] ?? 0)) * 100),
            'mpesa_receipt' => $receipt ?: null,
            'msisdn' => isset($meta['PhoneNumber']) ? Phone::normalize((string) $meta['PhoneNumber']) : $tx->msisdn,
            'raw_payload' => $payload,
        ]);

        return $tx;
    }

    /** Result of a B2C disbursement we initiated. */
    public function handleB2C(array $payload): ?Transaction
    {
        $r = $payload['Result'] ?? null;
        if (! $r) {
            throw new InvalidArgumentException('Not a B2C result');
        }

        $tx = Transaction::where('conversation_id', $r['ConversationID'] ?? '')->first();
        if (! $tx || $tx->status !== TxStatus::Pending) {
            return $tx;
        }

        $ok = (int) ($r['ResultCode'] ?? 1) === 0;
        $tx->update([
            'status' => $ok ? TxStatus::Matched : TxStatus::Failed,
            'mpesa_receipt' => $ok ? ($r['TransactionID'] ?? null) : null,
            'note' => $ok ? $tx->note : ($r['ResultDesc'] ?? 'Disbursement failed'),
            'raw_payload' => $payload,
        ]);

        return $tx;
    }

    /** "TRP-000123", "trp000123", "TRP 123" all resolve to the same trip. Anything else -> review queue. */
    public function findTrip(?string $ref): ?Trip
    {
        if (! $ref) {
            return null;
        }

        $clean = strtoupper(preg_replace('/[^A-Za-z0-9]/', '', $ref));
        if (! preg_match('/^TRP0*(\d+)$/', $clean, $m)) {
            return null;
        }

        return Trip::where('trip_code', sprintf('TRP-%06d', (int) $m[1]))->first();
    }
}
