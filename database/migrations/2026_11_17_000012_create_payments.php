<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('services', function (Blueprint $table) {
            // Exempt services never ask for payment, even if a fee is shown.
            $table->boolean('payment_exempt')->default(false)->after('fee_note');
        });

        Schema::table('appointments', function (Blueprint $table) {
            $table->decimal('amount_due', 10, 2)->nullable()->after('status');
            // not_required | pending | paid | cash_due | failed | waived
            $table->string('payment_status', 20)->default('not_required')->after('amount_due')->index();
            $table->string('payment_method', 20)->nullable()->after('payment_status');   // mpesa | cash
            $table->timestamp('paid_at')->nullable()->after('payment_method');
            // Set once the booking is complete (paid, cash chosen or nothing to pay) and notifications went out.
            $table->timestamp('finalized_at')->nullable()->after('paid_at');
        });

        // Bookings made before payments existed count as complete.
        \Illuminate\Support\Facades\DB::table('appointments')->update(['finalized_at' => \Illuminate\Support\Facades\DB::raw('created_at')]);

        Schema::create('payments', function (Blueprint $table) {
            $table->id();
            $table->foreignId('appointment_id')->constrained()->cascadeOnDelete();
            $table->foreignId('user_id')->nullable()->constrained()->nullOnDelete();
            $table->string('method', 20);                        // mpesa | cash
            $table->decimal('amount', 10, 2);
            $table->string('phone', 20)->nullable();
            $table->string('status', 20)->default('pending');    // pending | paid | failed | cancelled
            $table->string('merchant_request_id')->nullable();
            $table->string('checkout_request_id')->nullable()->unique();
            $table->string('mpesa_receipt', 30)->nullable()->index();
            $table->string('result_code', 10)->nullable();
            $table->string('result_desc')->nullable();
            $table->json('raw_callback')->nullable();
            $table->foreignId('recorded_by')->nullable()->constrained('users')->nullOnDelete();   // staff who recorded cash
            $table->timestamp('paid_at')->nullable();
            $table->timestamps();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('payments');
        Schema::table('appointments', function (Blueprint $table) {
            $table->dropColumn(['amount_due', 'payment_status', 'payment_method', 'paid_at', 'finalized_at']);
        });
        Schema::table('services', function (Blueprint $table) {
            $table->dropColumn('payment_exempt');
        });
    }
};
