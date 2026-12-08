<?php

use App\Http\Controllers\Fleet\BoardController;
use App\Http\Controllers\Fleet\BrokerController;
use App\Http\Controllers\Fleet\ClientController;
use App\Http\Controllers\Fleet\DocumentController;
use App\Http\Controllers\Fleet\DriverController;
use App\Http\Controllers\Fleet\DriverLinkController;
use App\Http\Controllers\Fleet\MessageController;
use App\Http\Controllers\Fleet\FleetSummaryController;
use App\Http\Controllers\Fleet\PaymentController;
use App\Http\Controllers\Fleet\TripController;
use App\Http\Controllers\Fleet\TripMoneyController;
use App\Http\Controllers\Fleet\TruckController;
use App\Http\Middleware\EnsureRole;
use Illuminate\Support\Facades\Route;

// Manager only (declared first so trips/create is not swallowed by trips/{trip})
Route::middleware(['auth', EnsureRole::class.':manager'])->group(function () {
    Route::get('trips/create', [TripController::class, 'create'])->name('trips.create');
    Route::post('trips', [TripController::class, 'store'])->name('trips.store');
    Route::post('trips/{trip}/status', [TripController::class, 'updateStatus'])->whereNumber('trip')->name('trips.status');

    Route::get('trucks', [TruckController::class, 'index'])->name('trucks.index');
    Route::post('trucks', [TruckController::class, 'store'])->name('trucks.store');
    Route::delete('trucks/{truck}', [TruckController::class, 'destroy'])->name('trucks.destroy');

    Route::get('clients', [ClientController::class, 'index'])->name('clients.index');
    Route::post('clients', [ClientController::class, 'store'])->name('clients.store');
    Route::delete('clients/{client}', [ClientController::class, 'destroy'])->name('clients.destroy');

    Route::get('drivers', [DriverController::class, 'index'])->name('drivers.index');
    Route::post('drivers', [DriverController::class, 'store'])->name('drivers.store');
    Route::delete('drivers/{driver}', [DriverController::class, 'destroy'])->name('drivers.destroy');

    Route::get('brokers', [BrokerController::class, 'index'])->name('brokers.index');
    Route::post('brokers', [BrokerController::class, 'store'])->name('brokers.store');
    Route::delete('brokers/{broker}', [BrokerController::class, 'destroy'])->name('brokers.destroy');

    Route::post('board/loads/{load}/interest', [BoardController::class, 'interest'])->name('board.interest');

    Route::post('trips/{trip}/send-link', [DriverLinkController::class, 'send'])->whereNumber('trip')->name('trips.send-link');

    Route::get('messages', [MessageController::class, 'index'])->name('messages.index');
    Route::post('messages/simulate', [MessageController::class, 'simulate'])->name('messages.simulate');
});

// Manager + accountant
Route::middleware(['auth', EnsureRole::class.':manager,accountant'])->group(function () {
    Route::redirect('fleet', '/trips');
    Route::get('fleet/summary', FleetSummaryController::class)->name('fleet.summary');

    Route::get('trips', [TripController::class, 'index'])->name('trips.index');
    Route::get('trips/{trip}', [TripController::class, 'show'])->whereNumber('trip')->name('trips.show');

    Route::get('trips/{trip}/waybill.pdf', [DocumentController::class, 'waybill'])->whereNumber('trip')->name('trips.waybill');
    Route::get('payments/{transaction}/receipt.pdf', [DocumentController::class, 'receipt'])->whereNumber('transaction')->name('payments.receipt');
    Route::post('trips/{trip}/send-documents', [DocumentController::class, 'send'])->whereNumber('trip')->name('trips.send-documents');

    Route::post('trips/{trip}/stk', [TripMoneyController::class, 'stk'])->whereNumber('trip')->name('trips.stk');
    Route::post('trips/{trip}/expenses', [TripMoneyController::class, 'expense'])->whereNumber('trip')->name('trips.expense');

    Route::get('payments', [PaymentController::class, 'index'])->name('payments.index');
    Route::post('payments/simulate', [PaymentController::class, 'simulate'])->name('payments.simulate');
    Route::post('payments/{transaction}/assign', [PaymentController::class, 'assign'])->name('payments.assign');
});

// Backhaul board: managers browse and offer, brokers post and accept
Route::middleware(['auth', EnsureRole::class.':manager,broker'])->group(function () {
    Route::get('board', [BoardController::class, 'index'])->name('board.index');
    Route::post('board/loads/{load}/cancel', [BoardController::class, 'cancel'])->name('board.cancel');
});

Route::middleware(['auth', EnsureRole::class.':broker'])->group(function () {
    Route::post('board/loads', [BoardController::class, 'storeLoad'])->name('board.store');
    Route::post('board/interests/{interest}/accept', [BoardController::class, 'accept'])->name('board.accept');
    Route::post('board/interests/{interest}/decline', [BoardController::class, 'decline'])->name('board.decline');
});
