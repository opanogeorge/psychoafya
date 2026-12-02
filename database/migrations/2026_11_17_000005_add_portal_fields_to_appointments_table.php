<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('appointments', function (Blueprint $table) {
            $table->foreignId('user_id')->nullable()->after('service_id')->constrained()->nullOnDelete();   // patient account
            $table->foreignId('doctor_id')->nullable()->after('user_id')->constrained('users')->nullOnDelete();
            $table->text('doctor_notes')->nullable()->after('admin_notes');      // clinician-only notes
            $table->timestamp('cancelled_at')->nullable()->after('doctor_notes');
            $table->string('cancellation_reason')->nullable()->after('cancelled_at');
        });
    }

    public function down(): void
    {
        Schema::table('appointments', function (Blueprint $table) {
            $table->dropConstrainedForeignId('user_id');
            $table->dropConstrainedForeignId('doctor_id');
            $table->dropColumn(['doctor_notes', 'cancelled_at', 'cancellation_reason']);
        });
    }
};
