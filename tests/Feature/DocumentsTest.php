<?php

use App\Mail\TripDocumentsMail;
use App\Models\Client;
use App\Models\Message;
use App\Models\Trip;
use App\Models\Truck;
use App\Models\User;
use App\Services\Mpesa\MockMpesaGateway;
use App\Services\Mpesa\MpesaReconciler;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Mail;
use Illuminate\Support\Facades\URL;
use Illuminate\Support\Str;

uses(RefreshDatabase::class);

function docsUser(string $role): User
{
    $u = (new User)->forceFill([
        'name' => ucfirst($role), 'email' => $role.'-'.Str::lower(Str::random(8)).'@docs.test', 'phone' => '25471'.random_int(1000000, 9999999),
        'role' => $role, 'password' => 'secret-password',
    ]);
    $u->save();

    return $u;
}

function docsTrip(?string $clientEmail = 'client@example.test'): Trip
{
    return Trip::create([
        'origin' => 'Eldoret', 'destination' => 'Nairobi', 'cargo_kg' => 5000, 'agreed_fee' => 1_000_000,
        'driver_id' => docsUser('driver')->id,
        'truck_id' => Truck::create(['plate' => 'K'.strtoupper(Str::random(6))])->id,
        'client_id' => Client::create(['name' => 'Acme Ltd', 'phone' => '254722000000', 'email' => $clientEmail])->id,
    ]);
}

it('lets staff download a waybill as a PDF but not drivers', function () {
    $trip = docsTrip();

    $response = $this->actingAs(docsUser('manager'))->get("/trips/{$trip->id}/waybill.pdf");
    $response->assertOk()->assertHeader('Content-Type', 'application/pdf');
    expect(str_starts_with($response->getContent(), '%PDF'))->toBeTrue();

    $this->actingAs(docsUser('driver'))->get("/trips/{$trip->id}/waybill.pdf")->assertForbidden();
});

it('serves client links only when the signature is valid', function () {
    $trip = docsTrip();

    $this->get("/docs/waybill/{$trip->id}")->assertForbidden();

    $url = URL::temporarySignedRoute('docs.waybill', now()->addDay(), ['trip' => $trip->id]);
    $this->get($url)->assertOk()->assertHeader('Content-Type', 'application/pdf');
});

it('issues a receipt only for matched client payments', function () {
    $trip = docsTrip();
    $manager = docsUser('manager');
    $reconciler = app(MpesaReconciler::class);

    $matched = $reconciler->handleC2B(MockMpesaGateway::c2bPayload($trip->fresh()->trip_code, 400_000));
    $unmatched = $reconciler->handleC2B(MockMpesaGateway::c2bPayload('nonsense', 100_000));

    $this->actingAs($manager)->get("/payments/{$matched->id}/receipt.pdf")->assertOk()->assertHeader('Content-Type', 'application/pdf');
    $this->actingAs($manager)->get("/payments/{$unmatched->id}/receipt.pdf")->assertNotFound();
});

it('emails the waybill and receipts to the client', function () {
    Mail::fake();
    $trip = docsTrip();
    app(MpesaReconciler::class)->handleC2B(MockMpesaGateway::c2bPayload($trip->fresh()->trip_code, 400_000));

    $this->actingAs(docsUser('manager'))->post("/trips/{$trip->id}/send-documents", ['channel' => 'email'])->assertRedirect();

    Mail::assertSent(TripDocumentsMail::class, fn ($mail) => $mail->hasTo('client@example.test') && $mail->receipts->count() === 1);
});

it('sends signed links by WhatsApp', function () {
    $trip = docsTrip();

    $this->actingAs(docsUser('manager'))->post("/trips/{$trip->id}/send-documents", ['channel' => 'whatsapp'])->assertRedirect();

    $message = Message::where('direction', 'out')->where('phone', '254722000000')->first();
    expect($message->body)->toContain('/docs/waybill/')->toContain('signature=');
});

it('reports a clear error when the client has no email', function () {
    $trip = docsTrip(clientEmail: null);

    $this->actingAs(docsUser('manager'))
        ->post("/trips/{$trip->id}/send-documents", ['channel' => 'email'])
        ->assertSessionHasErrors('channel');
});
