<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;
use Illuminate\Support\Str;

return new class extends Migration
{
    public function up(): void
    {
        // Secret per-trip token: the driver's no-login link is /d/{driver_token}
        Schema::table('trips', function (Blueprint $table) {
            $table->string('driver_token', 64)->nullable()->unique()->after('trip_code');
        });

        DB::table('trips')->whereNull('driver_token')->orderBy('id')->each(function ($trip) {
            DB::table('trips')->where('id', $trip->id)->update(['driver_token' => Str::random(40)]);
        });

        Schema::create('documents', function (Blueprint $table) {
            $table->id();
            $table->foreignId('trip_id')->constrained()->cascadeOnDelete();
            $table->string('kind')->default('delivery_note');
            $table->string('path');
            $table->string('mime')->nullable();
            $table->string('source')->default('dashboard'); // pwa | whatsapp | sms | dashboard
            $table->uuid('client_uuid')->nullable()->unique(); // dedupe offline retries
            $table->foreignId('created_by')->nullable()->constrained('users')->nullOnDelete();
            $table->timestamps();
        });

        Schema::create('messages', function (Blueprint $table) {
            $table->id();
            $table->string('channel');                // whatsapp | sms
            $table->string('direction');              // in | out
            $table->string('phone');
            $table->text('body');
            $table->foreignId('trip_id')->nullable()->constrained()->nullOnDelete();
            $table->string('external_id')->nullable()->unique(); // provider message id (webhook retries)
            $table->string('status')->default('sent');
            $table->text('error')->nullable();
            $table->timestamps();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('messages');
        Schema::dropIfExists('documents');
        Schema::table('trips', fn (Blueprint $table) => $table->dropColumn('driver_token'));
    }
};
