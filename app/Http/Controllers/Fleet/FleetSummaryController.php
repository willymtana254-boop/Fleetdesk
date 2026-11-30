<?php

namespace App\Http\Controllers\Fleet;

use App\Http\Controllers\Controller;
use App\Models\Trip;
use App\Services\FleetStats;
use Illuminate\Http\JsonResponse;

/** JSON feed for the dashboard cards (manager + accountant only, see routes/fleet.php). */
class FleetSummaryController extends Controller
{
    public function __invoke(): JsonResponse
    {
        $recent = Trip::with(['truck:id,plate', 'client:id,name'])
            ->withSum(['transactions as paid_cents' => fn ($t) => $t->where('type', 'client_payment')->where('status', 'matched')], 'amount')
            ->latest('id')
            ->limit(5)
            ->get()
            ->map(fn (Trip $t) => [
                'id' => $t->id,
                'trip_code' => $t->trip_code,
                'status' => $t->status->value,
                'origin' => $t->origin,
                'destination' => $t->destination,
                'plate' => $t->truck->plate,
                'client' => $t->client->name,
                'agreed_fee' => $t->agreed_fee,
                'paid_cents' => (int) $t->paid_cents,
            ]);

        return response()->json(['stats' => FleetStats::overview(), 'recent' => $recent]);
    }
}
