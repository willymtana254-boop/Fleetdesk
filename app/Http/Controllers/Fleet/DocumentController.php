<?php

namespace App\Http\Controllers\Fleet;

use App\Http\Controllers\Controller;
use App\Models\Transaction;
use App\Models\Trip;
use App\Services\Documents\DocumentPdf;
use App\Services\Documents\DocumentSender;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Http\Response;
use Illuminate\Validation\Rule;

class DocumentController extends Controller
{
    private function pdf(string $bytes, string $filename): Response
    {
        return response($bytes, 200, [
            'Content-Type' => 'application/pdf',
            'Content-Disposition' => "inline; filename=\"{$filename}\"",
        ]);
    }

    /** Used by the dashboard (logged in) and by signed links sent to clients. */
    public function waybill(Trip $trip): Response
    {
        return $this->pdf(DocumentPdf::waybill($trip), "{$trip->trip_code}-waybill.pdf");
    }

    public function receipt(Transaction $transaction): Response
    {
        abort_unless(
            $transaction->trip_id
            && $transaction->type->value === 'client_payment'
            && $transaction->status->value === 'matched',
            404,
        );

        return $this->pdf(DocumentPdf::receipt($transaction), 'receipt-'.($transaction->mpesa_receipt ?: $transaction->id).'.pdf');
    }

    public function send(Request $request, Trip $trip, DocumentSender $sender): RedirectResponse
    {
        $data = $request->validate(['channel' => ['required', Rule::in(['email', 'whatsapp', 'sms'])]]);

        $sender->send($trip, [$data['channel']]);

        return back();
    }
}
