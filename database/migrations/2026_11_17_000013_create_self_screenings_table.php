<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('self_screenings', function (Blueprint $table) {
            $table->id();
            $table->foreignId('user_id')->constrained()->cascadeOnDelete();
            $table->string('tool', 20);                    // who5 | phq9 | gad7
            $table->json('answers');
            $table->unsignedSmallInteger('score');
            $table->string('band', 40);                    // e.g. "mild", "moderate"
            $table->text('reflection')->nullable();        // optional free text: "anything else you'd like to add?"
            $table->text('summary');                       // plain-language summary (rule-based)
            $table->text('ai_summary')->nullable();        // optional AI-written summary
            $table->boolean('risk_flag')->default(false);  // e.g. PHQ-9 item 9 answered above 0
            $table->timestamp('shared_at')->nullable();    // shared with the clinic
            $table->timestamp('help_requested_at')->nullable();
            $table->timestamps();

            $table->index(['user_id', 'tool', 'created_at']);
        });

        // Give the starter roles the new permissions.
        $add = [
            'clinic-manager' => ['payments.view', 'payments.manage', 'settings.payments'],
            'receptionist' => ['payments.view', 'payments.manage'],
        ];
        foreach ($add as $slug => $perms) {
            $role = DB::table('roles')->where('slug', $slug)->first();
            if ($role) {
                $current = json_decode($role->permissions, true) ?: [];
                DB::table('roles')->where('id', $role->id)->update([
                    'permissions' => json_encode(array_values(array_unique(array_merge($current, $perms)))),
                ]);
            }
        }
    }

    public function down(): void
    {
        Schema::dropIfExists('self_screenings');
    }
};
