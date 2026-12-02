<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        // Bookable sessions within a clinic day, e.g. Morning 8:00–12:00 with 10 places.
        Schema::create('clinic_sessions', function (Blueprint $table) {
            $table->id();
            $table->string('key', 40)->unique();              // stored on appointments.preferred_time
            $table->string('name', 60);
            $table->time('start_time');
            $table->time('end_time');
            $table->unsignedSmallInteger('capacity')->nullable();   // null = no limit for this session
            $table->json('days');                              // ISO weekdays it runs on: 1 = Monday … 7 = Sunday
            $table->string('mode', 20)->default('all');        // all | in_person | telepsychiatry
            $table->boolean('is_active')->default(true);
            $table->unsignedSmallInteger('sort_order')->default(0);
            $table->timestamps();
        });

        // Dates the clinic is closed (public holidays, training days…).
        Schema::create('clinic_closures', function (Blueprint $table) {
            $table->id();
            $table->date('date')->unique();
            $table->string('reason', 120)->nullable();
            $table->timestamps();
        });

        Schema::table('appointments', function (Blueprint $table) {
            $table->boolean('overbooked')->default(false)->after('preferred_time');
        });

        // Starter sessions matching the old fixed time choices, so existing bookings keep their labels.
        $now = now();
        DB::table('clinic_sessions')->insert([
            ['key' => 'morning', 'name' => 'Morning', 'start_time' => '08:00', 'end_time' => '12:00', 'capacity' => 10, 'days' => json_encode([1, 2, 3, 4, 5, 6]), 'mode' => 'all', 'is_active' => true, 'sort_order' => 1, 'created_at' => $now, 'updated_at' => $now],
            ['key' => 'afternoon', 'name' => 'Afternoon', 'start_time' => '12:00', 'end_time' => '16:00', 'capacity' => 10, 'days' => json_encode([1, 2, 3, 4, 5]), 'mode' => 'all', 'is_active' => true, 'sort_order' => 2, 'created_at' => $now, 'updated_at' => $now],
            ['key' => 'evening', 'name' => 'Late afternoon', 'start_time' => '16:00', 'end_time' => '18:00', 'capacity' => 6, 'days' => json_encode([1, 2, 3, 4, 5]), 'mode' => 'all', 'is_active' => true, 'sort_order' => 3, 'created_at' => $now, 'updated_at' => $now],
        ]);

        // Clinic Manager gets the new permission.
        $role = DB::table('roles')->where('slug', 'clinic-manager')->first();
        if ($role) {
            $perms = json_decode($role->permissions, true) ?: [];
            $perms[] = 'schedule.manage';
            DB::table('roles')->where('id', $role->id)->update(['permissions' => json_encode(array_values(array_unique($perms)))]);
        }
    }

    public function down(): void
    {
        Schema::table('appointments', function (Blueprint $table) {
            $table->dropColumn('overbooked');
        });
        Schema::dropIfExists('clinic_closures');
        Schema::dropIfExists('clinic_sessions');
    }
};
