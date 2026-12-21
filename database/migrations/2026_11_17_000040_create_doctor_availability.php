<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/** Clinicians set their own weekly hours and block dates off. Bookings with them must fit. */
return new class extends Migration
{
    public function up(): void
    {
        Schema::table('doctor_profiles', function (Blueprint $table) {
            $table->json('available_days')->nullable()->after('practice_address');   // ISO weekdays 1–7; null = not set (clinic sessions only)
            $table->time('available_from')->nullable()->after('available_days');
            $table->time('available_to')->nullable()->after('available_from');
        });

        Schema::create('doctor_time_off', function (Blueprint $table) {
            $table->id();
            $table->foreignId('user_id')->constrained()->cascadeOnDelete();
            $table->date('date');
            $table->string('reason', 150)->nullable();
            $table->timestamps();
            $table->unique(['user_id', 'date']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('doctor_time_off');
        Schema::table('doctor_profiles', fn (Blueprint $t) => $t->dropColumn(['available_days', 'available_from', 'available_to']));
    }
};
