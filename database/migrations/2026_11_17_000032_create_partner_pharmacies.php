<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/** Partner pharmacies (apply online, approved by the clinic) and sending prescriptions to them. */
return new class extends Migration
{
    public function up(): void
    {
        Schema::create('partner_pharmacies', function (Blueprint $table) {
            $table->id();
            $table->foreignId('user_id')->nullable()->constrained()->nullOnDelete();   // the pharmacy's login
            $table->string('name', 150);
            $table->string('licence_no', 60);                 // PPB premises licence
            $table->date('licence_expires_on')->nullable();
            $table->string('licence_path')->nullable();       // private upload
            $table->string('pharmacist_name', 120);           // superintendent / pharmacist in charge
            $table->string('pharmacist_reg_no', 60)->nullable();
            $table->string('phone', 30);
            $table->string('email', 150)->nullable();
            $table->string('county', 40);
            $table->string('town', 80);
            $table->string('address')->nullable();            // street / building / landmark
            $table->string('opening_hours', 120)->nullable();
            $table->boolean('delivers')->default(false);
            $table->string('status', 20)->default('pending'); // pending | approved | rejected | suspended
            $table->string('review_note')->nullable();
            $table->foreignId('reviewed_by')->nullable()->constrained('users')->nullOnDelete();
            $table->timestamp('reviewed_at')->nullable();
            $table->timestamps();

            $table->index(['status', 'county']);
        });

        Schema::table('prescriptions', function (Blueprint $table) {
            $table->foreignId('partner_pharmacy_id')->nullable()->after('prescriber_id')->constrained()->nullOnDelete();
            $table->string('patient_county', 40)->nullable()->after('partner_pharmacy_id');
            $table->string('patient_town', 80)->nullable()->after('patient_county');
            $table->timestamp('sent_at')->nullable()->after('patient_town');
            $table->foreignId('sent_by')->nullable()->after('sent_at')->constrained('users')->nullOnDelete();
            $table->string('pharmacy_status', 20)->nullable()->after('sent_by'); // sent | accepted | ready | unavailable | dispensed
            $table->string('pharmacy_note')->nullable()->after('pharmacy_status');
            $table->timestamp('pharmacy_updated_at')->nullable()->after('pharmacy_note');
        });

        Schema::table('patient_profiles', function (Blueprint $table) {
            $table->string('county', 40)->nullable()->after('address');
            $table->string('town', 80)->nullable()->after('county');
        });
    }

    public function down(): void
    {
        Schema::table('patient_profiles', fn (Blueprint $t) => $t->dropColumn(['county', 'town']));
        Schema::table('prescriptions', function (Blueprint $table) {
            $table->dropConstrainedForeignId('partner_pharmacy_id');
            $table->dropConstrainedForeignId('sent_by');
            $table->dropColumn(['patient_county', 'patient_town', 'sent_at', 'pharmacy_status', 'pharmacy_note', 'pharmacy_updated_at']);
        });
        Schema::dropIfExists('partner_pharmacies');
    }
};
