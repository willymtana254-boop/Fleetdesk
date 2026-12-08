<?php

use App\Http\Controllers\Fleet\DocumentController;
use App\Http\Controllers\Fleet\DriverPortalController;
use App\Http\Controllers\Fleet\MpesaWebhookController;
use App\Http\Controllers\Fleet\SmsWebhookController;
use App\Http\Controllers\Fleet\WhatsAppWebhookController;
use Illuminate\Support\Facades\Route;

// NOTE: Daraja rejects callback URLs that contain words like "mpesa" or "safaricom",
// so the path is deliberately /hooks/pay/...  The secret segment stands in for a signature.
Route::prefix('hooks/pay/{secret}')->group(function () {
    Route::post('c2b/validation', [MpesaWebhookController::class, 'receive'])->defaults('event', 'c2b.validation');
    Route::post('c2b/confirmation', [MpesaWebhookController::class, 'receive'])->defaults('event', 'c2b.confirmation');
    Route::post('stk', [MpesaWebhookController::class, 'receive'])->defaults('event', 'stk');
    Route::post('b2c/result', [MpesaWebhookController::class, 'receive'])->defaults('event', 'b2c.result');
    Route::post('b2c/timeout', [MpesaWebhookController::class, 'receive'])->defaults('event', 'b2c.timeout');
});

// Driver messages: Meta WhatsApp Cloud API and Africa's Talking SMS
Route::get('hooks/chat/{secret}', [WhatsAppWebhookController::class, 'verify']);
Route::post('hooks/chat/{secret}', [WhatsAppWebhookController::class, 'receive']);
Route::post('hooks/sms/{secret}', [SmsWebhookController::class, 'receive']);

// The driver's personal, no-login page for one trip (installable, works offline)
Route::prefix('d/{token}')->middleware('throttle:120,1')->group(function () {
    Route::get('/', [DriverPortalController::class, 'show'])->name('driver.portal');
    Route::get('manifest.webmanifest', [DriverPortalController::class, 'manifest']);
    Route::post('events', [DriverPortalController::class, 'event']);
    Route::post('photo', [DriverPortalController::class, 'photo']);
});

// Links sent to clients by email/WhatsApp/SMS: signed and expiring, so ids cannot be guessed.
Route::get('docs/waybill/{trip}', [DocumentController::class, 'waybill'])->middleware('signed')->name('docs.waybill');
Route::get('docs/receipt/{transaction}', [DocumentController::class, 'receipt'])->middleware('signed')->name('docs.receipt');
