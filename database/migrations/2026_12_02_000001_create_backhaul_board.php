<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        // Brokers/farmers who post loads are users with role "broker", created by a manager (that is the verification).
        Schema::table('users', function (Blueprint $table) {
            $table->string('company')->nullable()->after('phone');
        });

        Schema::create('backhaul_loads', function (Blueprint $table) {
            $table->id();
            $table->foreignId('posted_by')->constrained('users')->cascadeOnDelete();
            $table->string('origin');
            $table->string('destination');
            $table->unsignedInteger('cargo_kg');
            $table->string('cargo_desc')->nullable();            // e.g. "Maize, 90kg bags"
            $table->unsignedBigInteger('offered_fee')->nullable(); // KES cents; null = negotiable
            $table->date('available_from');
            $table->date('available_until')->nullable();
            $table->string('contact_phone')->nullable();
            $table->text('notes')->nullable();
            $table->string('status')->default('open')->index();  // open | matched | cancelled
            $table->foreignId('matched_trip_id')->nullable()->constrained('trips')->nullOnDelete();
            $table->timestamps();
        });

        Schema::create('backhaul_interests', function (Blueprint $table) {
            $table->id();
            $table->foreignId('load_id')->constrained('backhaul_loads')->cascadeOnDelete();
            $table->foreignId('user_id')->constrained('users')->cascadeOnDelete(); // the fleet manager making the offer
            $table->foreignId('truck_id')->constrained();
            $table->foreignId('driver_id')->constrained('users');
            $table->unsignedBigInteger('fee');                    // KES cents proposed
            $table->text('message')->nullable();
            $table->string('status')->default('pending');         // pending | accepted | declined
            $table->timestamps();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('backhaul_interests');
        Schema::dropIfExists('backhaul_loads');
        Schema::table('users', fn (Blueprint $table) => $table->dropColumn('company'));
    }
};
