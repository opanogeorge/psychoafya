<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        // Every hand-over of a patient from one clinician to another.
        Schema::create('appointment_transfers', function (Blueprint $table) {
            $table->id();
            $table->foreignId('appointment_id')->constrained()->cascadeOnDelete();
            $table->foreignId('from_doctor_id')->nullable()->constrained('users')->nullOnDelete();
            $table->foreignId('to_doctor_id')->nullable()->constrained('users')->nullOnDelete();
            $table->foreignId('transferred_by')->nullable()->constrained('users')->nullOnDelete();
            $table->string('reason')->nullable();
            $table->timestamps();
        });

        // Workload: who clerked and who saw each patient, and when.
        Schema::table('appointments', function (Blueprint $table) {
            $table->timestamp('clerked_at')->nullable()->after('doctor_notes');
            $table->foreignId('clerked_by')->nullable()->after('clerked_at')->constrained('users')->nullOnDelete();
            $table->timestamp('completed_at')->nullable()->after('clerked_by');
            $table->foreignId('seen_by')->nullable()->after('completed_at')->constrained('users')->nullOnDelete();
        });
    }

    public function down(): void
    {
        Schema::table('appointments', function (Blueprint $table) {
            $table->dropConstrainedForeignId('clerked_by');
            $table->dropConstrainedForeignId('seen_by');
            $table->dropColumn(['clerked_at', 'completed_at']);
        });
        Schema::dropIfExists('appointment_transfers');
    }
};
