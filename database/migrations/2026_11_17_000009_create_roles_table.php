<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('roles', function (Blueprint $table) {
            $table->id();
            $table->string('name', 80);
            $table->string('slug', 80)->unique();
            $table->string('description')->nullable();
            $table->json('permissions');
            $table->timestamps();
        });

        Schema::table('users', function (Blueprint $table) {
            $table->foreignId('role_id')->nullable()->after('role')->constrained('roles')->nullOnDelete();
        });

        // Starter roles – edit or delete them in Admin → Roles & permissions.
        $now = now();
        DB::table('roles')->insert([
            [
                'name' => 'Clinic Manager',
                'slug' => 'clinic-manager',
                'description' => 'Runs the clinic day to day. Everything except managing staff accounts.',
                'permissions' => json_encode([
                    'dashboard.view', 'appointments.view', 'appointments.manage', 'appointments.delete',
                    'doctors.view', 'doctors.manage', 'doctors.approve', 'patients.view', 'patients.manage',
                    'messages.view', 'messages.delete', 'services.manage', 'content.manage',
                    'settings.manage', 'settings.messaging',
                ]),
                'created_at' => $now, 'updated_at' => $now,
            ],
            [
                'name' => 'Receptionist',
                'slug' => 'receptionist',
                'description' => 'Handles booking requests, calls patients and answers messages.',
                'permissions' => json_encode([
                    'dashboard.view', 'appointments.view', 'appointments.manage',
                    'doctors.view', 'patients.view', 'messages.view',
                ]),
                'created_at' => $now, 'updated_at' => $now,
            ],
            [
                'name' => 'Content Editor',
                'slug' => 'content-editor',
                'description' => 'Keeps the website text, services and images up to date.',
                'permissions' => json_encode(['dashboard.view', 'services.manage', 'content.manage']),
                'created_at' => $now, 'updated_at' => $now,
            ],
        ]);
    }

    public function down(): void
    {
        Schema::table('users', function (Blueprint $table) {
            $table->dropConstrainedForeignId('role_id');
        });
        Schema::dropIfExists('roles');
    }
};
