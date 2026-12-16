<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/**
 * "Our clinics": mental health facilities patients can find near them. Anyone can suggest one; it is listed only after verification.
 * Also: a consent form per clinic (service), and the exact consent text the patient agreed to when booking.
 */
return new class extends Migration
{
    public function up(): void
    {
        Schema::create('facilities', function (Blueprint $table) {
            $table->id();
            $table->string('name', 150);
            $table->string('type', 40);                         // see Facility::TYPES
            $table->boolean('is_ours')->default(false);         // the clinic's own branch / outreach site
            $table->string('county', 40);
            $table->string('town', 80);
            $table->string('address')->nullable();
            $table->decimal('latitude', 10, 7)->nullable();
            $table->decimal('longitude', 10, 7)->nullable();
            $table->string('phone', 30)->nullable();
            $table->string('email', 150)->nullable();
            $table->string('website', 190)->nullable();
            $table->text('services')->nullable();               // what is offered there
            $table->string('opening_hours', 120)->nullable();
            $table->string('status', 20)->default('pending');   // pending | approved | rejected
            $table->string('submitted_name', 120)->nullable();
            $table->string('submitted_phone', 30)->nullable();
            $table->string('submitted_email', 150)->nullable();
            $table->string('submitted_role', 120)->nullable();   // e.g. facility in-charge, patient, staff
            $table->foreignId('submitted_by')->nullable()->constrained('users')->nullOnDelete();
            $table->string('review_note')->nullable();
            $table->foreignId('reviewed_by')->nullable()->constrained('users')->nullOnDelete();
            $table->timestamp('reviewed_at')->nullable();
            $table->unsignedInteger('sort_order')->default(0);
            $table->timestamps();

            $table->index(['status', 'county']);
        });

        Schema::table('services', function (Blueprint $table) {
            $table->text('consent_text')->nullable()->after('clerking_forms');
        });
        Schema::table('appointments', function (Blueprint $table) {
            $table->text('treatment_consent_text')->nullable()->after('consent_verified_via');
        });
    }

    public function down(): void
    {
        Schema::table('appointments', fn (Blueprint $t) => $t->dropColumn('treatment_consent_text'));
        Schema::table('services', fn (Blueprint $t) => $t->dropColumn('consent_text'));
        Schema::dropIfExists('facilities');
    }
};
