<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        // Clerking forms. Built-in (system) forms are defined in code and only listed here (they can be hidden,
        // duplicated, never deleted). Custom forms keep their whole definition in `definition`.
        Schema::create('clerking_forms', function (Blueprint $table) {
            $table->id();
            $table->string('key', 40)->unique();
            $table->string('name', 120);
            $table->string('short_name', 40)->nullable();
            $table->string('description')->nullable();
            $table->string('color', 20)->default('slate');
            $table->json('definition')->nullable();
            $table->boolean('is_system')->default(false);
            $table->boolean('is_active')->default(true);
            $table->unsignedInteger('sort_order')->default(100);
            $table->foreignId('created_by')->nullable()->constrained('users')->nullOnDelete();
            $table->foreignId('updated_by')->nullable()->constrained('users')->nullOnDelete();
            $table->timestamps();
        });

        $now = now();
        foreach ([
            ['general', 'General psychiatry clerkship (Part 4A)', 'General psychiatry', 'sky', 10],
            ['adult', 'Adult psychiatric clerking', 'Adult (short)', 'brand', 20],
            ['child', 'Child & adolescent psychiatric clerking', 'Child & adolescent', 'violet', 30],
            ['forensic', 'Forensic psychiatry clerking & assessment', 'Forensic', 'amber', 40],
        ] as [$key, $name, $short, $color, $order]) {
            DB::table('clerking_forms')->insert([
                'key' => $key, 'name' => $name, 'short_name' => $short, 'color' => $color, 'is_system' => true,
                'is_active' => true, 'sort_order' => $order, 'created_at' => $now, 'updated_at' => $now,
            ]);
        }

        // Permission to manage forms for roles that can manage services.
        if (Schema::hasTable('roles')) {
            foreach (DB::table('roles')->get() as $role) {
                $perms = json_decode($role->permissions ?: '[]', true) ?: [];
                if (in_array('services.manage', $perms, true) && ! in_array('forms.manage', $perms, true)) {
                    $perms[] = 'forms.manage';
                    DB::table('roles')->where('id', $role->id)->update(['permissions' => json_encode(array_values($perms))]);
                }
            }
        }
    }

    public function down(): void
    {
        Schema::dropIfExists('clerking_forms');
    }
};
