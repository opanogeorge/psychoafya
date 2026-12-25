<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/** Donate: gifts to the care fund that sponsors therapy for people who cannot afford it. */
return new class extends Migration
{
    public function up(): void
    {
        Schema::create('donations', function (Blueprint $table) {
            $table->id();
            $table->string('reference', 16)->unique();
            $table->decimal('amount', 10, 2);
            $table->string('frequency', 10)->default('once');   // once | monthly
            $table->string('method', 20)->default('mpesa');     // mpesa | cash | bank | other (recorded by staff)
            $table->string('phone', 20)->nullable();
            $table->string('name', 120)->nullable();
            $table->string('email', 150)->nullable();
            $table->text('message')->nullable();                // message of hope
            $table->boolean('anonymous')->default(false);
            $table->string('status', 20)->default('pending');   // pending | paid | failed | cancelled
            $table->string('merchant_request_id')->nullable();
            $table->string('checkout_request_id')->nullable()->unique();
            $table->string('mpesa_receipt', 30)->nullable()->index();
            $table->string('result_code', 10)->nullable();
            $table->string('result_desc')->nullable();
            $table->json('raw_callback')->nullable();
            $table->foreignId('user_id')->nullable()->constrained()->nullOnDelete();
            $table->foreignId('recorded_by')->nullable()->constrained('users')->nullOnDelete();
            $table->string('note')->nullable();
            $table->timestamp('paid_at')->nullable();
            $table->date('next_reminder_on')->nullable();       // monthly givers: when to remind them next
            $table->timestamps();

            $table->index(['status', 'paid_at']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('donations');
    }
};
