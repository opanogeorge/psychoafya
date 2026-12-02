<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('users', function (Blueprint $table) {
            $table->string('role', 20)->default('patient')->after('email')->index();   // admin | doctor | patient
            $table->string('status', 20)->default('active')->after('role');            // active | pending | suspended
            $table->string('phone', 30)->nullable()->after('status');
            $table->string('avatar_path')->nullable()->after('phone');
        });

        // Existing admins created by the first version keep admin access.
        if (Schema::hasColumn('users', 'is_admin')) {
            DB::table('users')->where('is_admin', true)->update(['role' => 'admin']);
        }
    }

    public function down(): void
    {
        Schema::table('users', function (Blueprint $table) {
            $table->dropColumn(['role', 'status', 'phone', 'avatar_path']);
        });
    }
};
