<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        // Psychiatric clerking: one record per appointment, written by the clinician.
        Schema::create('clinical_records', function (Blueprint $table) {
            $table->id();
            $table->foreignId('appointment_id')->unique()->constrained()->cascadeOnDelete();
            $table->foreignId('patient_id')->nullable()->constrained('users')->nullOnDelete();
            $table->string('patient_phone', 30)->nullable()->index();
            $table->foreignId('doctor_id')->nullable()->constrained('users')->nullOnDelete();

            $table->string('informant')->nullable();
            $table->text('presenting_complaint')->nullable();
            $table->text('history_presenting')->nullable();
            $table->text('past_psychiatric')->nullable();
            $table->text('past_medical')->nullable();
            $table->text('medications')->nullable();
            $table->string('allergies')->nullable();
            $table->text('family_history')->nullable();
            $table->text('personal_social')->nullable();
            $table->text('substance_use')->nullable();
            $table->text('forensic_history')->nullable();
            $table->text('premorbid_personality')->nullable();

            $table->json('mse')->nullable();          // mental state examination, keyed by domain
            $table->json('risk')->nullable();         // risk to self / others / from others + notes
            $table->string('risk_level', 12)->nullable(); // low | moderate | high

            $table->text('physical_exam')->nullable();
            $table->text('investigations')->nullable();
            $table->text('formulation')->nullable();

            $table->json('diagnoses')->nullable();    // [{code, name, type: primary|secondary, certainty}]

            $table->text('plan_medication')->nullable();
            $table->text('plan_psychological')->nullable();
            $table->text('plan_referrals')->nullable();
            $table->text('plan_other')->nullable();
            $table->date('follow_up_on')->nullable();
            $table->string('follow_up_note')->nullable();

            $table->timestamp('signed_at')->nullable();
            $table->foreignId('signed_by')->nullable()->constrained('users')->nullOnDelete();
            $table->timestamps();
        });

        // Triage: vitals and urgency, taken by a nurse or clinician.
        Schema::create('triages', function (Blueprint $table) {
            $table->id();
            $table->foreignId('appointment_id')->constrained()->cascadeOnDelete();
            $table->unsignedTinyInteger('level');     // 1 emergency … 4 routine
            $table->string('chief_complaint', 500)->nullable();
            $table->unsignedSmallInteger('bp_systolic')->nullable();
            $table->unsignedSmallInteger('bp_diastolic')->nullable();
            $table->unsignedSmallInteger('pulse')->nullable();
            $table->decimal('temperature', 4, 1)->nullable();
            $table->unsignedSmallInteger('resp_rate')->nullable();
            $table->unsignedTinyInteger('spo2')->nullable();
            $table->decimal('weight_kg', 5, 1)->nullable();
            $table->decimal('height_cm', 5, 1)->nullable();
            $table->decimal('blood_sugar', 4, 1)->nullable(); // random blood sugar, mmol/L
            $table->json('flags')->nullable();        // quick risk flags
            $table->text('notes')->nullable();
            $table->foreignId('triaged_by')->nullable()->constrained('users')->nullOnDelete();
            $table->timestamps();
        });

        Schema::table('appointments', function (Blueprint $table) {
            $table->unsignedTinyInteger('triage_level')->nullable()->after('is_express')->index();
            $table->timestamp('triaged_at')->nullable()->after('triage_level');
        });

        // Starter Triage Nurse role, and give the Clinic Manager the new permission.
        if (Schema::hasTable('roles')) {
            if (! DB::table('roles')->where('slug', 'triage-nurse')->exists()) {
                DB::table('roles')->insert([
                    'name' => 'Triage Nurse',
                    'slug' => 'triage-nurse',
                    'description' => 'Takes vital signs and triages patients on arrival.',
                    'permissions' => json_encode(['dashboard.view', 'appointments.view', 'appointments.triage', 'patients.view', 'screenings.view']),
                    'created_at' => now(), 'updated_at' => now(),
                ]);
            }
            $manager = DB::table('roles')->where('slug', 'clinic-manager')->first();
            if ($manager) {
                $perms = json_decode($manager->permissions ?: '[]', true) ?: [];
                if (! in_array('appointments.triage', $perms, true)) {
                    $perms[] = 'appointments.triage';
                    DB::table('roles')->where('id', $manager->id)->update(['permissions' => json_encode(array_values($perms))]);
                }
            }
        }
    }

    public function down(): void
    {
        Schema::table('appointments', function (Blueprint $table) {
            $table->dropColumn(['triage_level', 'triaged_at']);
        });
        Schema::dropIfExists('triages');
        Schema::dropIfExists('clinical_records');
    }
};
