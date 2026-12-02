<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('appointments', function (Blueprint $table) {
            $table->id();
            $table->string('reference', 20)->unique();
            $table->foreignId('service_id')->nullable()->constrained()->nullOnDelete();
            $table->string('full_name');
            $table->string('phone', 30);
            $table->string('email')->nullable();
            $table->string('mode', 20)->default('in_person');      // in_person | telepsychiatry
            $table->date('preferred_date');
            $table->string('preferred_time', 20);                  // morning | afternoon | evening
            $table->boolean('is_first_visit')->default(true);
            $table->text('notes')->nullable();
            $table->timestamp('consent_at');
            $table->string('status', 20)->default('pending');      // pending | confirmed | completed | cancelled
            $table->dateTime('confirmed_for')->nullable();
            $table->text('admin_notes')->nullable();
            $table->string('ip_address', 45)->nullable();
            $table->timestamps();

            $table->index(['status', 'preferred_date']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('appointments');
    }
};
