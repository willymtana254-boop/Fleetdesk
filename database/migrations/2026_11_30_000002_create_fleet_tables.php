<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('trucks', function (Blueprint $table) {
            $table->id();
            $table->string('plate')->unique();
            $table->string('make')->nullable();
            $table->unsignedInteger('capacity_kg')->nullable();
            $table->boolean('active')->default(true);
            $table->timestamps();
        });

        Schema::create('clients', function (Blueprint $table) {
            $table->id();
            $table->string('name');
            $table->string('phone');
            $table->string('email')->nullable();
            $table->timestamps();
        });

        Schema::create('trips', function (Blueprint $table) {
            $table->id();
            $table->string('trip_code')->nullable()->unique(); // TRP-000123, set after insert
            $table->string('status')->default('created')->index();
            $table->string('origin');
            $table->string('destination');
            $table->unsignedInteger('cargo_kg');
            $table->unsignedBigInteger('agreed_fee');          // KES cents
            $table->foreignId('driver_id')->constrained('users');
            $table->foreignId('truck_id')->constrained();
            $table->foreignId('client_id')->constrained();
            $table->text('notes')->nullable();
            $table->foreignId('created_by')->nullable()->constrained('users');
            $table->timestamp('delivered_at')->nullable();
            $table->timestamps();
        });

        Schema::create('trip_events', function (Blueprint $table) {
            $table->id();
            $table->foreignId('trip_id')->constrained()->cascadeOnDelete();
            $table->string('status');
            $table->string('source')->default('dashboard'); // dashboard | whatsapp | pwa | sms
            $table->timestamp('occurred_at');               // device time (may be delayed when offline)
            $table->uuid('client_uuid')->nullable()->unique(); // dedupe for offline sync
            $table->text('notes')->nullable();
            $table->foreignId('created_by')->nullable()->constrained('users');
            $table->timestamps();
        });

        Schema::create('transactions', function (Blueprint $table) {
            $table->id();
            $table->foreignId('trip_id')->nullable()->constrained()->nullOnDelete();
            $table->string('type');
            $table->string('status')->index();
            $table->unsignedBigInteger('amount');            // KES cents
            $table->string('mpesa_receipt')->nullable()->unique(); // idempotency key
            $table->string('msisdn')->nullable();
            $table->string('account_ref')->nullable();       // what the payer typed as account number
            $table->string('payer_name')->nullable();
            $table->string('checkout_request_id')->nullable()->index(); // STK push
            $table->string('conversation_id')->nullable()->index();     // B2C
            $table->string('note')->nullable();
            $table->json('raw_payload')->nullable();
            $table->timestamps();
        });

        Schema::create('webhook_events', function (Blueprint $table) {
            $table->id();
            $table->string('source');
            $table->string('event');
            $table->json('payload');
            $table->boolean('processed')->default(false);
            $table->text('error')->nullable();
            $table->timestamps();
        });
    }

    public function down(): void
    {
        foreach (['webhook_events', 'transactions', 'trip_events', 'trips', 'clients', 'trucks'] as $t) {
            Schema::dropIfExists($t);
        }
    }
};
