<?php

namespace App\Http\Controllers\Fleet;

use App\Enums\TxStatus;
use App\Enums\TxType;
use App\Http\Controllers\Controller;
use App\Models\Transaction;
use App\Models\Trip;
use App\Services\Mpesa\MockMpesaGateway;
use App\Services\Mpesa\MpesaGateway;
use App\Services\Mpesa\MpesaReconciler;
use App\Support\Money;
use App\Support\Phone;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Validation\Rule;

class TripMoneyController extends Controller
{
    /** Ask the client to pay on their phone (STK push). */
    public function stk(Request $request, Trip $trip, MpesaGateway $mpesa, MpesaReconciler $reconciler): RedirectResponse
    {
        $data = $request->validate([
            'phone' => ['required', 'string', 'max:20'],
            'amount' => ['required', 'numeric', 'min:1'],
        ]);

        $phone = Phone::require($data['phone']);
        $cents = Money::cents($data['amount']);

        $response = $mpesa->stkPush($phone, $cents, $trip->trip_code, 'Freight '.$trip->trip_code);

        $tx = Transaction::create([
            'trip_id' => $trip->id,
            'type' => TxType::ClientPayment,
            'status' => TxStatus::Pending,
            'amount' => $cents,
            'msisdn' => $phone,
            'account_ref' => $trip->trip_code,
            'checkout_request_id' => $response['CheckoutRequestID'] ?? null,
            'note' => 'STK push sent',
        ]);

        // Mock mode: pretend the customer entered their PIN.
        if ($mpesa instanceof MockMpesaGateway) {
            $reconciler->handleStk(MockMpesaGateway::stkPayload($tx->checkout_request_id, $cents, $phone));
        }

        return back();
    }

    /** Record fuel / per-diem / other costs; optionally send per-diem to the driver's phone via B2C. */
    public function expense(Request $request, Trip $trip, MpesaGateway $mpesa, MpesaReconciler $reconciler): RedirectResponse
    {
        $data = $request->validate([
            'type' => ['required', Rule::in([TxType::DriverDisbursement->value, TxType::Fuel->value, TxType::Expense->value])],
            'amount' => ['required', 'numeric', 'min:1'],
            'note' => ['nullable', 'string', 'max:255'],
            'send_mpesa' => ['sometimes', 'boolean'],
        ]);

        $cents = Money::cents($data['amount']);
        $send = ($data['send_mpesa'] ?? false) && $data['type'] === TxType::DriverDisbursement->value;

        if (! $send) {
            Transaction::create([
                'trip_id' => $trip->id,
                'type' => $data['type'],
                'status' => TxStatus::Matched,
                'amount' => $cents,
                'note' => $data['note'] ?? null,
            ]);

            return back();
        }

        abort_unless($request->user()->role === 'manager', 403, 'Only a manager can send money.');

        $phone = Phone::require($trip->driver->phone, 'amount');
        $response = $mpesa->b2c($phone, $cents, 'Per-diem '.$trip->trip_code, $trip->trip_code);

        Transaction::create([
            'trip_id' => $trip->id,
            'type' => TxType::DriverDisbursement,
            'status' => TxStatus::Pending,
            'amount' => $cents,
            'msisdn' => $phone,
            'conversation_id' => $response['ConversationID'] ?? null,
            'note' => $data['note'] ?? null,
        ]);

        if ($mpesa instanceof MockMpesaGateway) {
            $reconciler->handleB2C(MockMpesaGateway::b2cPayload($response['ConversationID']));
        }

        return back();
    }
}
