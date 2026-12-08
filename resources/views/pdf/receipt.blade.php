@extends('pdf.layout')
@section('doc_title', 'PAYMENT RECEIPT')
@section('doc_no', 'No. '.$receiptNo)

@section('content')
@php($kes = fn ($cents) => 'KES '.number_format($cents / 100, 2))

<h3>Received from</h3>
<table class="box">
    <tr>
        <td width="50%"><div class="label">Client</div><div class="val">{{ $trip->client->name }}</div></td>
        <td width="50%"><div class="label">Paid by</div><div class="val">{{ $tx->payer_name ?: '—' }}</div>{{ $tx->msisdn }}</td>
    </tr>
    <tr>
        <td><div class="label">Date</div><div class="val">{{ $tx->created_at->timezone('Africa/Nairobi')->format('d M Y H:i') }}</div></td>
        <td><div class="label">Method</div><div class="val">M-Pesa</div>{{ $tx->mpesa_receipt }}</td>
    </tr>
</table>

<h3>Applied to</h3>
<table class="box">
    <tr>
        <td width="50%"><div class="label">Trip</div><div class="val mono">{{ $trip->trip_code }}</div>{{ $trip->origin }} → {{ $trip->destination }}</td>
        <td width="50%"><div class="label">Freight fee</div><div class="val">{{ $kes($trip->agreed_fee) }}</div></td>
    </tr>
</table>

<table class="box" style="margin-top: 14px">
    <tr class="total"><td>Amount received</td><td class="right">{{ $kes($tx->amount) }}</td></tr>
    <tr><td>Paid to date</td><td class="right">{{ $kes($paidToDate) }}</td></tr>
    <tr><td>Balance remaining</td><td class="right"><strong>{{ $kes(max($balance, 0)) }}</strong></td></tr>
</table>
@endsection
