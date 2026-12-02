<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        // Date of birth on every booking (guests too) – used to pick the right clerking form.
        Schema::table('appointments', function (Blueprint $table) {
            $table->date('date_of_birth')->nullable()->after('email');
            $table->string('gender', 30)->nullable()->after('date_of_birth');
        });

        // Different clerking forms (adult, child & adolescent…). Form-specific answers go in `extra`.
        Schema::table('clinical_records', function (Blueprint $table) {
            $table->string('form_type', 20)->default('adult')->after('doctor_id')->index();
            $table->json('extra')->nullable()->after('premorbid_personality');
        });
    }

    public function down(): void
    {
        Schema::table('clinical_records', function (Blueprint $table) {
            $table->dropColumn(['form_type', 'extra']);
        });
        Schema::table('appointments', function (Blueprint $table) {
            $table->dropColumn(['date_of_birth', 'gender']);
        });
    }
};
