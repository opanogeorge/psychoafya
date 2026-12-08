<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

/**
 * Mental Health Department clerkship forms: screening (Part A), psychotherapy initial / session notes (Part 2),
 * counselling (Part 3) and child & adolescent Part 4B. Adds bookable "Mental health screening" and
 * "Counselling" services and links the Psychotherapy service to the psychotherapy form.
 */
return new class extends Migration
{
    private const FORMS = [
        ['child_4b', 'Child & adolescent psychiatry clerking (Part 4B)', 'Child & adolescent (4B)', 'violet', 35],
        ['screening', 'General mental health screening (Part A)', 'MH screening', 'emerald', 50],
        ['psychotherapy', 'Initial psychotherapy clerking (Part 2 – Form 1)', 'Psychotherapy – initial', 'rose', 60],
        ['therapy_followup', 'Psychotherapy session notes (Part 2 – Form 2)', 'Psychotherapy – session', 'rose', 61],
        ['counselling', 'Counselling session (Part 3)', 'Counselling', 'slate', 70],
    ];

    public function up(): void
    {
        $now = now();

        if (Schema::hasTable('clerking_forms')) {
            foreach (self::FORMS as [$key, $name, $short, $color, $order]) {
                if (! DB::table('clerking_forms')->where('key', $key)->exists()) {
                    DB::table('clerking_forms')->insert([
                        'key' => $key, 'name' => $name, 'short_name' => $short, 'color' => $color, 'is_system' => true,
                        'is_active' => true, 'sort_order' => $order, 'created_at' => $now, 'updated_at' => $now,
                    ]);
                }
            }
        }

        // Psychotherapy service → psychotherapy form (only if nobody chose a form for it yet).
        DB::table('services')->where(fn ($q) => $q->where('slug', 'like', 'psychotherapy%')->orWhere('name', 'like', '%psychotherapy%'))
            ->where('clerking_form', 'auto')
            ->update(['clerking_form' => 'psychotherapy', 'updated_at' => $now]);

        $order = (int) DB::table('services')->max('sort_order');
        $add = function (string $slug, array $data) use ($now, &$order) {
            if (DB::table('services')->where('slug', 'like', $slug.'%')->orWhere('clerking_form', $data['clerking_form'])->exists()) {
                return;
            }
            DB::table('services')->insert($data + [
                'slug' => $slug, 'icon' => 'heart', 'offers_telehealth' => false, 'is_active' => true,
                'sort_order' => ++$order, 'created_at' => $now, 'updated_at' => $now,
            ]);
        };

        $add('mental-health-screening', [
            'name' => 'Mental Health Screening (free)',
            'summary' => 'A short, free check of your wellbeing, mood, anxiety, trauma, alcohol use and safety, with advice on next steps.',
            'description' => "A free screening using internationally recognised questionnaires (WHO-5 wellbeing, PHQ-9 depression, GAD-7 anxiety, PC-PTSD-5 trauma and AUDIT-C alcohol), plus a check on your safety.\n\nIt takes about 20 minutes. If anything needs more attention, the clinician will explain the options and help you book the right appointment.",
            'duration_minutes' => 30,
            'fee' => 0,
            'fee_note' => 'Free',
            'payment_exempt' => true,
            'clerking_form' => 'screening',
        ]);

        $add('counselling', [
            'name' => 'Counselling',
            'summary' => 'Talk to a trained counsellor about stress, relationships, loss or other difficulties.',
            'description' => "One-to-one counselling sessions: supportive counselling, psychoeducation, problem-solving, stress management and relationship counselling.\n\nCounselling is free for patients already registered for other services at the clinic.",
            'duration_minutes' => 45,
            'fee' => 0,
            'fee_note' => 'Free for patients registered for other services',
            'payment_exempt' => false,
            'clerking_form' => 'counselling',
        ]);
    }

    public function down(): void
    {
        $keys = array_column(self::FORMS, 0);
        DB::table('clinical_records')->whereIn('form_type', $keys)->update(['form_type' => 'general']);
        DB::table('services')->whereIn('clerking_form', $keys)->update(['clerking_form' => 'auto']);
        DB::table('clerking_forms')->whereIn('key', $keys)->delete();
    }
};
