<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('notification_logs', function (Blueprint $table) {
            $table->id();
            $table->string('channel', 10);                 // email | sms
            $table->string('event', 40)->nullable();       // received, confirmed, cancelled, test, staff_alert…
            $table->string('recipient');
            $table->string('subject')->nullable();
            $table->text('message');
            $table->string('status', 10);                  // sent | failed | logged
            $table->text('error')->nullable();
            $table->foreignId('appointment_id')->nullable()->constrained()->nullOnDelete();
            $table->timestamps();

            $table->index(['channel', 'created_at']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('notification_logs');
    }
};
