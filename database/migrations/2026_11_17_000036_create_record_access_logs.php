<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/** Audit trail: who opened, changed, printed or sent a patient's record, and when. Append-only. */
return new class extends Migration
{
    public function up(): void
    {
        Schema::create('record_access_logs', function (Blueprint $table) {
            $table->id();
            $table->foreignId('user_id')->nullable()->constrained()->nullOnDelete();
            $table->string('user_name', 150)->nullable();       // kept even if the account is deleted
            $table->string('user_role', 40)->nullable();
            $table->string('action', 20);                       // view | update | sign | print | send | export
            $table->string('area', 80);                         // e.g. Clerking record, Patient profile
            $table->string('route', 120)->nullable();
            $table->foreignId('appointment_id')->nullable()->constrained()->nullOnDelete();
            $table->foreignId('clinical_record_id')->nullable()->constrained()->nullOnDelete();
            $table->foreignId('patient_id')->nullable()->constrained('users')->nullOnDelete();
            $table->string('patient_name', 150)->nullable();
            $table->string('patient_phone', 30)->nullable();
            $table->string('reference', 40)->nullable();        // appointment reference / prescription code
            $table->string('ip_address', 45)->nullable();
            $table->string('user_agent', 255)->nullable();
            $table->timestamp('created_at')->useCurrent();

            $table->index('created_at');
            $table->index(['patient_phone', 'created_at']);
            $table->index(['patient_id', 'created_at']);
            $table->index(['user_id', 'created_at']);
            $table->index(['appointment_id', 'created_at']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('record_access_logs');
    }
};
