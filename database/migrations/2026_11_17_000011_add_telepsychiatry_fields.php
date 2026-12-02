<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('appointments', function (Blueprint $table) {
            // Video session details (Zoom or a manually pasted link)
            $table->string('meeting_provider', 20)->nullable()->after('confirmed_for');   // zoom | manual
            $table->string('meeting_id', 64)->nullable()->after('meeting_provider');
            $table->text('meeting_join_url')->nullable()->after('meeting_id');
            $table->text('meeting_start_url')->nullable()->after('meeting_join_url');     // host-only Zoom link
            $table->string('meeting_password', 32)->nullable()->after('meeting_start_url');
            $table->text('meeting_error')->nullable()->after('meeting_password');
            // Safety information for remote sessions
            $table->string('remote_location')->nullable()->after('notes');               // where the patient will be
            $table->timestamp('telehealth_consent_at')->nullable()->after('consent_at');
        });

        Schema::table('doctor_profiles', function (Blueprint $table) {
            // Zoom user (email) who hosts this clinician's meetings – must be a user on your Zoom account
            $table->string('zoom_user')->nullable()->after('offers_telehealth');
        });
    }

    public function down(): void
    {
        Schema::table('appointments', function (Blueprint $table) {
            $table->dropColumn(['meeting_provider', 'meeting_id', 'meeting_join_url', 'meeting_start_url',
                'meeting_password', 'meeting_error', 'remote_location', 'telehealth_consent_at']);
        });
        Schema::table('doctor_profiles', function (Blueprint $table) {
            $table->dropColumn('zoom_user');
        });
    }
};
