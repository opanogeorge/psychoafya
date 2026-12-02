<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * Which services each clinic session offers.
     * A session with no services attached offers every service.
     */
    public function up(): void
    {
        Schema::create('clinic_session_service', function (Blueprint $table) {
            $table->foreignId('clinic_session_id')->constrained()->cascadeOnDelete();
            $table->foreignId('service_id')->constrained()->cascadeOnDelete();
            $table->primary(['clinic_session_id', 'service_id']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('clinic_session_service');
    }
};
