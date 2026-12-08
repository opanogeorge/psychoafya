<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/** The audit trail also records system changes (services, forms, settings, staff…): what was changed. */
return new class extends Migration
{
    public function up(): void
    {
        Schema::table('record_access_logs', function (Blueprint $table) {
            $table->string('subject', 190)->nullable()->after('reference');   // e.g. "Service: Psychotherapy"
            $table->boolean('is_patient_record')->default(true)->after('subject');
            $table->index(['is_patient_record', 'created_at']);
        });
    }

    public function down(): void
    {
        Schema::table('record_access_logs', function (Blueprint $table) {
            $table->dropIndex(['is_patient_record', 'created_at']);
            $table->dropColumn(['subject', 'is_patient_record']);
        });
    }
};
