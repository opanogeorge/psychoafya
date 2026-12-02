<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

/**
 * MAT (Medically Assisted Therapy) clinic: a built-in clerking form and a bookable service that uses it,
 * the same way the forensic clinic works.
 */
return new class extends Migration
{
    public function up(): void
    {
        $now = now();

        if (Schema::hasTable('clerking_forms') && ! DB::table('clerking_forms')->where('key', 'mat')->exists()) {
            DB::table('clerking_forms')->insert([
                'key' => 'mat', 'name' => 'Medically Assisted Therapy (MAT) clinic', 'short_name' => 'MAT clinic', 'color' => 'emerald',
                'is_system' => true, 'is_active' => true, 'sort_order' => 50, 'created_at' => $now, 'updated_at' => $now,
            ]);
        }

        // Existing services that are clearly MAT start on the MAT form.
        $matching = DB::table('services')->where(fn ($q) => $q
            ->where('name', 'like', 'MAT %')->orWhere('name', 'like', '%(MAT)%')->orWhere('name', 'like', '%methadone%')
            ->orWhere('name', 'like', '%medically assisted%')->orWhere('name', 'like', '%medication assisted%')
            ->orWhere('slug', 'like', '%mat-clinic%'));
        if ((clone $matching)->exists()) {
            $matching->update(['clerking_form' => 'mat', 'updated_at' => $now]);

            return;
        }

        $slug = 'mat-clinic';
        if (DB::table('services')->where('slug', $slug)->exists()) {
            $slug .= '-'.$now->format('His');
        }
        DB::table('services')->insert([
            'name' => 'MAT Clinic (Medically Assisted Therapy)',
            'slug' => $slug,
            'summary' => 'Methadone and buprenorphine treatment for opioid (heroin) dependence, with medical care, counselling and HIV / hepatitis services.',
            'description' => "The Medically Assisted Therapy clinic helps people who use heroin or other opioids to stop safely. After an assessment, consent and laboratory tests, eligible clients start methadone or buprenorphine and take a daily dose under observation.\n\nTreatment also includes counselling, testing and care for HIV, hepatitis, TB and STIs, mental health care and support from peer educators. Bring your national ID and, if you can, a treatment supporter to your first visit.",
            'icon' => 'heart',
            'duration_minutes' => 60,
            'offers_telehealth' => false,
            'clerking_form' => 'mat',
            'is_active' => true,
            'sort_order' => (int) DB::table('services')->max('sort_order') + 1,
            'created_at' => $now,
            'updated_at' => $now,
        ]);
    }

    public function down(): void
    {
        DB::table('services')->where('clerking_form', 'mat')->update(['clerking_form' => 'auto']);
        DB::table('clerking_forms')->where('key', 'mat')->delete();
    }
};
