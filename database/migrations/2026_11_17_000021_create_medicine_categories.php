<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('medicine_categories', function (Blueprint $table) {
            $table->id();
            $table->string('name', 60)->unique();
            $table->string('description')->nullable();
            $table->boolean('is_active')->default(true);
            $table->timestamps();
        });

        // Starter list + any categories already typed on medicines.
        $names = collect([
            'Antidepressant', 'Antipsychotic', 'Depot antipsychotic', 'Mood stabiliser', 'Anxiolytic / hypnotic',
            'Anticholinergic', 'Stimulant / ADHD', 'Dementia', 'Substance use', 'Vitamin / supplement', 'Other',
        ])->merge(DB::table('medicines')->whereNotNull('category')->distinct()->pluck('category'))
            ->map(fn ($n) => trim($n))->filter()->unique(fn ($n) => mb_strtolower($n));

        foreach ($names as $name) {
            DB::table('medicine_categories')->insertOrIgnore(['name' => $name, 'is_active' => true, 'created_at' => now(), 'updated_at' => now()]);
        }
    }

    public function down(): void
    {
        Schema::dropIfExists('medicine_categories');
    }
};
