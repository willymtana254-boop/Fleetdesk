<?php

namespace App\Services\Documents;

use App\Enums\TripStatus;
use App\Models\Transaction;
use App\Models\Trip;
use Barryvdh\DomPDF\Facade\Pdf;

/** Builds the PDF bytes for a waybill (per trip) and a receipt (per client payment). */
class DocumentPdf
{
    public static function waybill(Trip $trip): string
    {
        $trip->loadMissing(['driver:id,name,phone', 'truck:id,plate,make,capacity_kg', 'client:id,name,phone,email', 'events']);

        $at = fn (TripStatus $s) => $trip->events->first(fn ($e) => $e->status === $s)?->occurred_at;

        return Pdf::loadView('pdf.waybill', [
            'company' => config('fleet.company'),
            'trip' => $trip,
            'summary' => $trip->summary(),
            'loadedAt' => $at(TripStatus::Loaded),
            'departedAt' => $at(TripStatus::InTransit),
            'deliveredAt' => $trip->delivered_at,
        ])->setPaper('a4')->output();
    }

    public static function receipt(Transaction $tx): string
    {
        $tx->loadMissing('trip.client');
        $trip = $tx->trip;

        $paidToDate = (int) Transaction::where('trip_id', $trip->id)
            ->where('type', 'client_payment')
            ->where('status', 'matched')
            ->where('id', '<=', $tx->id)
            ->sum('amount');

        return Pdf::loadView('pdf.receipt', [
            'company' => config('fleet.company'),
            'tx' => $tx,
            'trip' => $trip,
            'receiptNo' => $tx->mpesa_receipt ?: 'RCPT-'.str_pad((string) $tx->id, 6, '0', STR_PAD_LEFT),
            'paidToDate' => $paidToDate,
            'balance' => $trip->agreed_fee - $paidToDate,
        ])->setPaper('a5', 'landscape')->output();
    }
}
