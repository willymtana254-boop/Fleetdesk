@extends('pdf.layout')
@section('doc_title', 'WAYBILL')
@section('doc_no', $trip->trip_code.' · '.$trip->created_at->timezone('Africa/Nairobi')->format('d M Y'))

@section('content')
@php($kes = fn ($cents) => 'KES '.number_format($cents / 100, 2))

<h3>Shipment</h3>
<table class="box">
    <tr>
        <td width="50%"><div class="label">From</div><div class="val">{{ $trip->origin }}</div></td>
        <td width="50%"><div class="label">To</div><div class="val">{{ $trip->destination }}</div></td>
    </tr>
    <tr>
        <td><div class="label">Client</div><div class="val">{{ $trip->client->name }}</div>{{ $trip->client->phone }}</td>
        <td><div class="label">Cargo weight</div><div class="val">{{ number_format($trip->cargo_kg) }} kg</div>@if($trip->notes){{ $trip->notes }}@endif</td>
    </tr>
</table>

<h3>Vehicle &amp; driver</h3>
<table class="box">
    <tr>
        <td width="33%"><div class="label">Truck</div><div class="val mono">{{ $trip->truck->plate }}</div>{{ $trip->truck->make }}</td>
        <td width="33%"><div class="label">Driver</div><div class="val">{{ $trip->driver->name }}</div>{{ $trip->driver->phone }}</td>
        <td width="34%"><div class="label">Status</div><div class="val">{{ $trip->status->label() }}</div></td>
    </tr>
    <tr>
        <td><div class="label">Loaded</div>{{ $loadedAt ? $loadedAt->timezone('Africa/Nairobi')->format('d M Y H:i') : '—' }}</td>
        <td><div class="label">Departed</div>{{ $departedAt ? $departedAt->timezone('Africa/Nairobi')->format('d M Y H:i') : '—' }}</td>
        <td><div class="label">Delivered</div>{{ $deliveredAt ? $deliveredAt->timezone('Africa/Nairobi')->format('d M Y H:i') : '—' }}</td>
    </tr>
</table>

<h3>Freight charges</h3>
<table class="box">
    <tr><td>Agreed freight fee</td><td class="right">{{ $kes($summary['agreed_fee']) }}</td></tr>
    <tr><td>Paid to date</td><td class="right">{{ $kes($summary['paid']) }}</td></tr>
    <tr class="total"><td>Balance due</td><td class="right">{{ $kes(max($summary['outstanding'], 0)) }}</td></tr>
</table>

<h3>Proof of delivery</h3>
<table>
    <tr>
        <td width="48%">
            <div class="sig"></div>
            <div class="label">Driver: name &amp; signature</div>
        </td>
        <td width="4%"></td>
        <td width="48%">
            <div class="sig"></div>
            <div class="label">Received in good order by: name, signature, stamp &amp; date</div>
        </td>
    </tr>
</table>
@endsection
