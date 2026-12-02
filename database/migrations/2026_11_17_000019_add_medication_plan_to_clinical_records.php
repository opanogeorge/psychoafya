<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('clinical_records', function (Blueprint $table) {
            $table->json('prescriptions')->nullable()->after('plan_medication');   // [{drug, dose, route, frequency, duration, instructions}]
            $table->text('patient_advice')->nullable()->after('plan_other');        // printed on the patient's plan
            $table->timestamp('plan_sent_at')->nullable()->after('follow_up_note'); // emailed / shared with the patient
            $table->timestamp('follow_up_notified_at')->nullable()->after('plan_sent_at');
            $table->timestamp('follow_up_reminded_at')->nullable()->after('follow_up_notified_at');
            $table->index('follow_up_on');
        });
    }

    public function down(): void
    {
        Schema::table('clinical_records', function (Blueprint $table) {
            $table->dropIndex(['follow_up_on']);
            $table->dropColumn(['prescriptions', 'patient_advice', 'plan_sent_at', 'follow_up_notified_at', 'follow_up_reminded_at']);
        });
    }
};
