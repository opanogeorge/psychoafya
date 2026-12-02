<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        // Clinicians working in each session (the rota). None attached = any clinician.
        Schema::create('clinic_session_doctor', function (Blueprint $table) {
            $table->foreignId('clinic_session_id')->constrained()->cascadeOnDelete();
            $table->foreignId('user_id')->constrained()->cascadeOnDelete();
            $table->primary(['clinic_session_id', 'user_id']);
        });

        // Express (VIP / priority) service
        Schema::table('services', function (Blueprint $table) {
            $table->boolean('express_available')->default(true)->after('payment_exempt');
            $table->decimal('express_fee', 10, 2)->nullable()->after('express_available');   // overrides the default surcharge
        });

        Schema::table('appointments', function (Blueprint $table) {
            $table->boolean('is_express')->default(false)->after('mode')->index();
            $table->decimal('express_fee', 10, 2)->nullable()->after('is_express');
        });
    }

    public function down(): void
    {
        Schema::table('appointments', function (Blueprint $table) {
            $table->dropColumn(['is_express', 'express_fee']);
        });
        Schema::table('services', function (Blueprint $table) {
            $table->dropColumn(['express_available', 'express_fee']);
        });
        Schema::dropIfExists('clinic_session_doctor');
    }
};
