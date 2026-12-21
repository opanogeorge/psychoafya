<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/** Clinicians set their own fee and visit format for each service they offer, plus where they practise. */
return new class extends Migration
{
    public function up(): void
    {
        Schema::table('doctor_service', function (Blueprint $table) {
            $table->decimal('fee', 10, 2)->nullable();                       // null = the clinic's fee for the service
            $table->string('visit_format', 12)->default('both');            // both | online | in_person
        });
        Schema::table('doctor_profiles', function (Blueprint $table) {
            $table->string('practice_county', 40)->nullable()->after('languages');
            $table->string('practice_town', 80)->nullable()->after('practice_county');
            $table->string('practice_address')->nullable()->after('practice_town');
        });
    }

    public function down(): void
    {
        Schema::table('doctor_profiles', fn (Blueprint $t) => $t->dropColumn(['practice_county', 'practice_town', 'practice_address']));
        Schema::table('doctor_service', fn (Blueprint $t) => $t->dropColumn(['fee', 'visit_format']));
    }
};
