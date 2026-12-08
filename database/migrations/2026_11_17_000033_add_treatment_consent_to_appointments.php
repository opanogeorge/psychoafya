<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/** Consent to assessment & treatment, confirmed with a one-time code (SMS + email). */
return new class extends Migration
{
    public function up(): void
    {
        Schema::table('appointments', function (Blueprint $table) {
            $table->timestamp('treatment_consent_at')->nullable()->after('consent_at');
            $table->timestamp('consent_verified_at')->nullable()->after('treatment_consent_at');
            $table->string('consent_verified_via', 150)->nullable()->after('consent_verified_at'); // e.g. "SMS to 0712•••678 + email to ge•••@x.com"
        });
    }

    public function down(): void
    {
        Schema::table('appointments', fn (Blueprint $t) => $t->dropColumn(['treatment_consent_at', 'consent_verified_at', 'consent_verified_via']));
    }
};
