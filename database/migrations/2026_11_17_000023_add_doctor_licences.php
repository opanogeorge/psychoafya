<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        // Every licence copy a clinician (or an admin for them) uploads – the renewal history.
        Schema::create('doctor_licenses', function (Blueprint $table) {
            $table->id();
            $table->foreignId('user_id')->constrained()->cascadeOnDelete();
            $table->string('license_number', 60)->nullable();
            $table->string('file_path');
            $table->string('original_name')->nullable();
            $table->date('issued_on');            // activation / effective date
            $table->date('expires_on');
            $table->string('status', 12)->default('unverified'); // unverified | verified | rejected
            $table->foreignId('submitted_by')->nullable()->constrained('users')->nullOnDelete();
            $table->foreignId('reviewed_by')->nullable()->constrained('users')->nullOnDelete();
            $table->timestamp('reviewed_at')->nullable();
            $table->string('review_note')->nullable();
            $table->json('ai_reading')->nullable();   // what the AI read from the copy, for the reviewer
            $table->timestamps();
            $table->index(['user_id', 'expires_on']);
        });

        // The current licence, kept on the profile for quick checks at every request.
        Schema::table('doctor_profiles', function (Blueprint $table) {
            $table->foreignId('current_license_id')->nullable()->after('registration_number')->constrained('doctor_licenses')->nullOnDelete();
            $table->date('license_issued_on')->nullable()->after('current_license_id');
            $table->date('license_expires_on')->nullable()->after('license_issued_on')->index();
            $table->string('license_status', 12)->nullable()->after('license_expires_on'); // unverified | verified | rejected
            $table->smallInteger('license_reminded_days')->nullable()->after('license_status'); // last reminder threshold sent (−1 = expired notice)
        });
    }

    public function down(): void
    {
        Schema::table('doctor_profiles', function (Blueprint $table) {
            $table->dropConstrainedForeignId('current_license_id');
            $table->dropColumn(['license_issued_on', 'license_expires_on', 'license_status', 'license_reminded_days']);
        });
        Schema::dropIfExists('doctor_licenses');
    }
};
