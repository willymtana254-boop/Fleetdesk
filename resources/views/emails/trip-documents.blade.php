<div style="font-family: Arial, sans-serif; font-size: 14px; color: #0f172a; max-width: 560px">
    <p>Hello {{ $trip->client->name }},</p>
    <p>
        Your load <strong>{{ $trip->trip_code }}</strong> from <strong>{{ $trip->origin }}</strong> to
        <strong>{{ $trip->destination }}</strong> has been delivered.
    </p>
    <p>Attached you will find the waybill@if($receipts->isNotEmpty()) and {{ $receipts->count() }} payment {{ \Illuminate\Support\Str::plural('receipt', $receipts->count()) }}@endif.</p>
    <p style="color: #64748b">{{ config('fleet.company.name') }}</p>
</div>
