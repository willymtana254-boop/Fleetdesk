<?php

namespace App\Http\Controllers\Fleet;

use App\Enums\TxStatus;
use App\Http\Controllers\Controller;
use App\Models\Transaction;
use App\Models\Trip;
use App\Models\WebhookEvent;
use App\Services\Mpesa\MockMpesaGateway;
use App\Services\Mpesa\MpesaGateway;
use App\Services\Mpesa\MpesaReconciler;
use App\Support\Money;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Inertia\Inertia;
use Inertia\Response;

class PaymentController extends Controller
{
    public function index(MpesaGateway $mpesa): Response
    {
        return Inertia::render('fleet/payments/index', [
            'unmatched' => Transaction::where('status', TxStatus::Unmatched->value)->latest('id')->get(),
            'recent' => Transaction::with('trip:id,trip_code')->latest('id')->limit(30)->get(),
            'openTrips' => Trip::with('client:id,name')
                ->whereNotIn('status', ['closed', 'cancelled'])
                ->latest('id')
                ->get(['id', 'trip_code', 'client_id', 'origin', 'destination']),
            'isMock' => $mpesa instanceof MockMpesaGateway,
        ]);
    }

    /** Attach an unmatched payment to the right trip (the "needs review" queue). */
    public function assign(Request $request, Transaction $transaction): RedirectResponse
    {
        abort_unless($transaction->status === TxStatus::Unmatched, 422, 'Payment is already matched.');

        $data = $request->validate(['trip_id' => ['required', 'exists:trips,id']]);

        $transaction->update(['trip_id' => $data['trip_id'], 'status' => TxStatus::Matched]);

        return back();
    }

    /** Dev only: fire a fake customer payment through the same path a real Paybill callback takes. */
    public function simulate(Request $request, MpesaGateway $mpesa, MpesaReconciler $reconciler): RedirectResponse
    {
        abort_unless($mpesa instanceof MockMpesaGateway, 404);

        $data = $request->validate([
            'account_ref' => ['nullable', 'string', 'max:50'],
            'amount' => ['required', 'numeric', 'min:1'],
        ]);

        $payload = MockMpesaGateway::c2bPayload($data['account_ref'] ?? '', Money::cents($data['amount']));

        $log = WebhookEvent::create(['source' => 'mpesa', 'event' => 'c2b.confirmation', 'payload' => $payload]);
        $reconciler->handleC2B($payload);
        $log->update(['processed' => true]);

        return back();
    }
}
