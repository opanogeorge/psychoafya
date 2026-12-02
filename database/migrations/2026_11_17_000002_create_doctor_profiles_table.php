<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('doctor_profiles', function (Blueprint $table) {
            $table->id();
            $table->foreignId('user_id')->unique()->constrained()->cascadeOnDelete();
            $table->string('title', 20)->default('Dr.');
            $table->string('specialty');                       // e.g. Consultant Psychiatrist
            $table->string('qualifications')->nullable();      // e.g. MBChB, MMed (Psychiatry)
            $table->string('registration_number', 60)->nullable();
            $table->unsignedTinyInteger('years_experience')->nullable();
            $table->text('bio')->nullable();
            $table->string('languages')->nullable();           // e.g. English, Kiswahili, Dholuo
            $table->boolean('offers_telehealth')->default(true);
            $table->boolean('is_public')->default(true);       // show on the Our Team page
            $table->unsignedSmallInteger('sort_order')->default(0);
            $table->timestamps();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('doctor_profiles');
    }
};
