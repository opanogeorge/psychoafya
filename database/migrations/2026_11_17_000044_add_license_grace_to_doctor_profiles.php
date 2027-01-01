<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/**
 * Renewal allowance: an admin lets a clinician keep working until a date while their licence is being renewed.
 * After that date the usual automatic block applies again.
 */
return new class extends Migration
{
    public function up(): void
    {
        Schema::table('doctor_profiles', function (Blueprint $table) {
            $table->date('license_grace_until')->nullable()->after('license_expires_on');
            $table->string('license_grace_reason', 255)->nullable()->after('license_grace_until');
            $table->foreignId('license_grace_by')->nullable()->after('license_grace_reason')->constrained('users')->nullOnDelete();
            $table->timestamp('license_grace_at')->nullable()->after('license_grace_by');
        });
    }

    public function down(): void
    {
        Schema::table('doctor_profiles', function (Blueprint $table) {
            $table->dropConstrainedForeignId('license_grace_by');
            $table->dropColumn(['license_grace_until', 'license_grace_reason', 'license_grace_at']);
        });
    }
};
