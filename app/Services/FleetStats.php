<?php

namespace App\Services;

use App\Models\Trip;
use Illuminate\Support\Facades\DB;

/** Headline numbers shared by the trips page and the dashboard. Money in cents. */
class FleetStats
{
    public static function overview(): array
    {
        $fees = (int) Trip::where('status', '!=', 'cancelled')->sum('agreed_fee');

        $collected = (int) DB::table('transactions')
            ->join('trips', 'trips.id', '=', 'transactions.trip_id')
            ->where('transactions.type', 'client_payment')
            ->where('transactions.status', 'matched')
            ->where('trips.status', '!=', 'cancelled')
            ->sum('transactions.amount');

        $unmatched = DB::table('transactions')->where('status', 'unmatched');

        return [
            'total' => Trip::count(),
            'active' => Trip::whereIn('status', ['loaded', 'in_transit'])->count(),
            'delivered' => Trip::where('status', 'delivered')->count(),
            'collected' => $collected,
            'outstanding' => max($fees - $collected, 0),
            'unmatched_count' => (clone $unmatched)->count(),
            'unmatched_total' => (int) (clone $unmatched)->sum('amount'),
        ];
    }
}
