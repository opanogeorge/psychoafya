<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        // Virtual (and physical) outpatient queue + "not seen after 6 hours" referral offer.
        Schema::table('appointments', function (Blueprint $table) {
            $table->timestamp('checked_in_at')->nullable()->after('triaged_at');
            $table->timestamp('called_at')->nullable()->after('checked_in_at');
            $table->unsignedTinyInteger('call_count')->default(0)->after('called_at');
            $table->boolean('queue_boost')->default(false)->after('call_count'); // first in the queue (e.g. after a referral)
            $table->timestamp('referral_offer_sent_at')->nullable()->after('queue_boost');
            $table->string('referral_offer_response', 12)->nullable()->after('referral_offer_sent_at'); // accepted | declined
            $table->timestamp('referral_offer_responded_at')->nullable()->after('referral_offer_response');
        });

        // One-time prescriptions for outside pharmacies – cancelled by the pharmacist after dispensing.
        Schema::create('prescriptions', function (Blueprint $table) {
            $table->id();
            $table->string('code', 20)->unique();
            $table->foreignId('clinical_record_id')->constrained()->cascadeOnDelete();
            $table->foreignId('appointment_id')->constrained()->cascadeOnDelete();
            $table->foreignId('prescriber_id')->nullable()->constrained('users')->nullOnDelete();
            $table->json('items');
            $table->timestamp('issued_at');
            $table->timestamp('expires_at');
            $table->string('status', 12)->default('valid'); // valid | dispensed | cancelled
            $table->timestamp('dispensed_at')->nullable();
            $table->string('pharmacist_name')->nullable();
            $table->string('pharmacy_name')->nullable();
            $table->string('pharmacy_contact', 60)->nullable();
            $table->string('pharmacist_reg_no', 40)->nullable();
            $table->string('dispense_note')->nullable();
            $table->string('dispense_ip', 45)->nullable();
            $table->foreignId('cancelled_by')->nullable()->constrained('users')->nullOnDelete();
            $table->string('cancel_reason')->nullable();
            $table->unsignedInteger('views')->default(0);
            $table->timestamps();
            $table->index(['status', 'expires_at']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('prescriptions');
        Schema::table('appointments', function (Blueprint $table) {
            $table->dropColumn(['checked_in_at', 'called_at', 'call_count', 'queue_boost', 'referral_offer_sent_at', 'referral_offer_response', 'referral_offer_responded_at']);
        });
    }
};
