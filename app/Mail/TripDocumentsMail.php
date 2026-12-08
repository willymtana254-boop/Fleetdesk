<?php

namespace App\Mail;

use App\Models\Trip;
use App\Services\Documents\DocumentPdf;
use Illuminate\Mail\Mailable;
use Illuminate\Mail\Mailables\Attachment;
use Illuminate\Mail\Mailables\Content;
use Illuminate\Mail\Mailables\Envelope;
use Illuminate\Support\Collection;

class TripDocumentsMail extends Mailable
{
    /** @param  Collection<int, \App\Models\Transaction>  $receipts */
    public function __construct(public Trip $trip, public Collection $receipts) {}

    public function envelope(): Envelope
    {
        return new Envelope(subject: "Waybill {$this->trip->trip_code}: {$this->trip->origin} → {$this->trip->destination}");
    }

    public function content(): Content
    {
        return new Content(view: 'emails.trip-documents');
    }

    public function attachments(): array
    {
        $files = [
            Attachment::fromData(fn () => DocumentPdf::waybill($this->trip), "{$this->trip->trip_code}-waybill.pdf")
                ->withMime('application/pdf'),
        ];

        foreach ($this->receipts as $tx) {
            $files[] = Attachment::fromData(fn () => DocumentPdf::receipt($tx), 'receipt-'.($tx->mpesa_receipt ?: $tx->id).'.pdf')
                ->withMime('application/pdf');
        }

        return $files;
    }
}
