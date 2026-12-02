<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('services', function (Blueprint $table) {
            $table->decimal('fee', 10, 2)->nullable()->after('duration_minutes');
            $table->string('fee_note')->nullable()->after('fee');      // e.g. "Insurance accepted"
            $table->string('image_path')->nullable()->after('icon');
        });
    }

    public function down(): void
    {
        Schema::table('services', function (Blueprint $table) {
            $table->dropColumn(['fee', 'fee_note', 'image_path']);
        });
    }
};
