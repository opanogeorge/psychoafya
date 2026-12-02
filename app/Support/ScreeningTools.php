<?php

namespace App\Support;

/**
 * Validated, free-to-use self-report questionnaires.
 *  - WHO-5 Wellbeing Index (World Health Organization)
 *  - PHQ-9 (Patient Health Questionnaire – mood)
 *  - GAD-7 (Generalised Anxiety Disorder scale)
 * They give a summary of symptoms, not a diagnosis.
 */
class ScreeningTools
{
    public static function all(): array
    {
        $frequency = [0 => 'Not at all', 1 => 'Several days', 2 => 'More than half the days', 3 => 'Nearly every day'];

        return [
            'wellness' => [
                'name' => 'Wellness self-assessment',
                'short' => 'Wellness self-assessment',
                'kind' => 'assessment',
                'icon' => 'sparkles',
                'minutes' => 3,
                'about' => 'A gentle check-in on the main areas of your life – sleep, stress, energy, mood, relationships and coping – with a personal summary and practical ideas.',
                'stem' => 'Over the last two weeks, how would you rate your…',
                'options' => [4 => 'Very good', 3 => 'Good', 2 => 'Fair', 1 => 'Poor', 0 => 'Very poor'],
                'items' => [
                    'Sleep – falling asleep, staying asleep and waking rested',
                    'Energy levels during the day',
                    'Mood – feeling positive and hopeful',
                    'Ability to manage stress and worry',
                    'Concentration and focus at work, school or home',
                    'Relationships and feeling supported by people around you',
                    'Physical activity and looking after your body',
                    'Ability to cope with day-to-day challenges',
                ],
                'areas' => ['sleep', 'energy', 'mood', 'stress management', 'concentration', 'relationships and support', 'physical activity', 'coping'],
                'multiplier' => 3.125,   // raw 0–32 → 0–100
                'max' => 100,
                'higher_is_better' => true,
                'reflection' => true,
                'bands' => [
                    [0, 39, 'struggling', 'Finding things hard', 'rose', 'Your answers suggest several areas of your life have been hard recently. You don’t have to manage this alone – talking with a professional can really help.'],
                    [40, 64, 'mixed', 'Some areas need care', 'amber', 'Your answers suggest some areas are going reasonably well while others could use some attention.'],
                    [65, 100, 'thriving', 'Doing well overall', 'emerald', 'Your answers suggest you have been doing well in most areas of your life.'],
                ],
            ],

            'who5' => [
                'name' => 'Wellbeing check',
                'short' => 'WHO-5 Wellbeing',
                'kind' => 'wellness',
                'icon' => 'leaf',
                'minutes' => 1,
                'about' => 'Five quick questions about how positive, calm and energetic you have felt. A good place to start.',
                'stem' => 'Over the last two weeks…',
                'options' => [5 => 'All of the time', 4 => 'Most of the time', 3 => 'More than half of the time', 2 => 'Less than half of the time', 1 => 'Some of the time', 0 => 'At no time'],
                'items' => [
                    'I have felt cheerful and in good spirits',
                    'I have felt calm and relaxed',
                    'I have felt active and vigorous',
                    'I woke up feeling fresh and rested',
                    'My daily life has been filled with things that interest me',
                ],
                'multiplier' => 4,   // raw 0–25 → 0–100
                'max' => 100,
                'higher_is_better' => true,
                'bands' => [
                    [0, 28, 'low', 'Low wellbeing', 'rose', 'Your answers suggest your wellbeing has been low over the past two weeks. Many people feel this way at times, and it is worth talking it through with a professional.'],
                    [29, 50, 'reduced', 'Reduced wellbeing', 'amber', 'Your answers suggest your wellbeing has been lower than usual recently. Looking after sleep, activity and connection can help, and talking to someone may too.'],
                    [51, 100, 'good', 'Good wellbeing', 'emerald', 'Your answers suggest your wellbeing has generally been good over the past two weeks.'],
                ],
            ],

            'phq9' => [
                'name' => 'Mood check',
                'short' => 'PHQ-9 Mood',
                'kind' => 'screening',
                'icon' => 'heart',
                'minutes' => 2,
                'about' => 'Nine questions about low mood, sleep, energy and interest in things – widely used by doctors to understand mood.',
                'stem' => 'Over the last two weeks, how often have you been bothered by…',
                'options' => $frequency,
                'items' => [
                    'Little interest or pleasure in doing things',
                    'Feeling down, depressed or hopeless',
                    'Trouble falling or staying asleep, or sleeping too much',
                    'Feeling tired or having little energy',
                    'Poor appetite or overeating',
                    'Feeling bad about yourself – or that you are a failure or have let yourself or your family down',
                    'Trouble concentrating on things, such as reading or watching television',
                    'Moving or speaking so slowly that other people could have noticed – or being so fidgety or restless that you have been moving around a lot more than usual',
                    'Thoughts that you would be better off dead, or of hurting yourself in some way',
                ],
                'risk_item' => 8,   // index of the self-harm question
                'multiplier' => 1,
                'max' => 27,
                'higher_is_better' => false,
                'bands' => [
                    [0, 4, 'minimal', 'Minimal symptoms', 'emerald', 'Your answers suggest few or no symptoms of low mood over the past two weeks.'],
                    [5, 9, 'mild', 'Mild symptoms', 'amber', 'Your answers suggest some mild symptoms of low mood. Keeping an eye on how you feel, and talking to someone if it continues, can help.'],
                    [10, 14, 'moderate', 'Moderate symptoms', 'orange', 'Your answers suggest moderate symptoms of low mood. We recommend speaking with a clinician, who can help you understand what is going on and what might help.'],
                    [15, 19, 'moderately_severe', 'Moderately severe symptoms', 'rose', 'Your answers suggest your mood has been affecting you a lot. We recommend booking a consultation with a clinician soon.'],
                    [20, 27, 'severe', 'Severe symptoms', 'rose', 'Your answers suggest you have been struggling a great deal. Please book a consultation as soon as possible, and seek urgent help if you feel unsafe.'],
                ],
            ],

            'gad7' => [
                'name' => 'Anxiety check',
                'short' => 'GAD-7 Anxiety',
                'kind' => 'screening',
                'icon' => 'activity',
                'minutes' => 2,
                'about' => 'Seven questions about worry, nervousness and restlessness.',
                'stem' => 'Over the last two weeks, how often have you been bothered by…',
                'options' => $frequency,
                'items' => [
                    'Feeling nervous, anxious or on edge',
                    'Not being able to stop or control worrying',
                    'Worrying too much about different things',
                    'Trouble relaxing',
                    'Being so restless that it is hard to sit still',
                    'Becoming easily annoyed or irritable',
                    'Feeling afraid, as if something awful might happen',
                ],
                'multiplier' => 1,
                'max' => 21,
                'higher_is_better' => false,
                'bands' => [
                    [0, 4, 'minimal', 'Minimal symptoms', 'emerald', 'Your answers suggest few or no symptoms of anxiety over the past two weeks.'],
                    [5, 9, 'mild', 'Mild symptoms', 'amber', 'Your answers suggest some mild symptoms of anxiety. Relaxation, routine and talking things through can help; consider a consultation if it continues.'],
                    [10, 14, 'moderate', 'Moderate symptoms', 'orange', 'Your answers suggest moderate symptoms of anxiety. We recommend speaking with a clinician about what you have been experiencing.'],
                    [15, 21, 'severe', 'Severe symptoms', 'rose', 'Your answers suggest anxiety has been affecting you a great deal. Please book a consultation soon.'],
                ],
            ],
        ];
    }

    /** Full Tailwind class names per tone (written out so Tailwind includes them in the build). */
    public static function toneClasses(string $tone): array
    {
        return match ($tone) {
            'emerald' => ['pill' => 'bg-emerald-50 text-emerald-700', 'bar' => 'bg-emerald-500'],
            'amber' => ['pill' => 'bg-amber-50 text-amber-800', 'bar' => 'bg-amber-500'],
            'orange' => ['pill' => 'bg-orange-50 text-orange-700', 'bar' => 'bg-orange-500'],
            'rose' => ['pill' => 'bg-rose-50 text-rose-700', 'bar' => 'bg-rose-500'],
            default => ['pill' => 'bg-slate-100 text-slate-700', 'bar' => 'bg-slate-500'],
        };
    }

    /** Tools switched on in Settings → Self-assessment & AI. */
    public static function enabled(): array
    {
        return array_filter(self::all(), fn ($tool, $key) => (bool) config("psychoafia.screening.{$key}", true), ARRAY_FILTER_USE_BOTH);
    }

    /** Which portal tab a tool belongs to: "assessment" (Self-assessment) or "screening" (Screening). */
    public static function section(string $key): string
    {
        return (self::get($key)['kind'] ?? 'screening') === 'assessment' ? 'assessment' : 'screening';
    }

    /** Route name of the tab a tool belongs to. */
    public static function sectionRoute(string $key): string
    {
        return self::section($key) === 'assessment' ? 'patient.assessment.index' : 'patient.screening.index';
    }

    /** Enabled tools for one tab. */
    public static function enabledIn(string $section): array
    {
        return array_filter(self::enabled(), fn ($tool, $key) => self::section($key) === $section, ARRAY_FILTER_USE_BOTH);
    }

    public static function get(string $key): ?array
    {
        return self::all()[$key] ?? null;
    }

    /** @param array<int,int> $answers */
    public static function score(string $key, array $answers): int
    {
        $tool = self::get($key);

        return (int) round(array_sum(array_map('intval', $answers)) * ($tool['multiplier'] ?? 1));
    }

    public static function bandFor(string $key, int $score): ?array
    {
        foreach (self::get($key)['bands'] ?? [] as [$min, $max, $code, $label, $tone, $text]) {
            if ($score >= $min && $score <= $max) {
                return compact('code', 'label', 'tone', 'text');
            }
        }

        return null;
    }

    public static function hasRisk(string $key, array $answers): bool
    {
        $tool = self::get($key);

        return isset($tool['risk_item']) && (int) ($answers[$tool['risk_item']] ?? 0) > 0;
    }

    /** Plain-language, non-diagnostic summary. */
    public static function summary(string $key, array $answers, int $score): string
    {
        $tool = self::get($key);
        $band = self::bandFor($key, $score);
        $lines = [$band['text'] ?? ''];

        // Mention the areas that bothered the person most (for symptom scales).
        if (! ($tool['higher_is_better'] ?? false)) {
            $top = collect($answers)->map(fn ($v, $i) => ['i' => $i, 'v' => (int) $v])
                ->filter(fn ($a) => $a['v'] >= 2 && $a['i'] !== ($tool['risk_item'] ?? -1))
                ->sortByDesc('v')->take(3)
                ->map(fn ($a) => mb_strtolower(rtrim($tool['items'][$a['i']], '.')))
                ->values();

            if ($top->isNotEmpty()) {
                $lines[] = 'The areas that seem to have bothered you most are: '.$top->implode('; ').'.';
            }
        }

        // Wellness: strengths and areas to work on, with simple ideas.
        if (isset($tool['areas'])) {
            $tips = [
                'sleep' => 'keep regular sleep and wake times, and put screens away an hour before bed',
                'energy' => 'eat regular meals, drink water and take short breaks outdoors',
                'mood' => 'plan one small enjoyable activity each day and notice what lifts you',
                'stress management' => 'try slow breathing for a few minutes, or set aside a short “worry time” each day',
                'concentration' => 'work in short focused blocks with breaks, and limit multitasking',
                'relationships and support' => 'reach out to one person you trust this week, even briefly',
                'physical activity' => 'add a 20–30 minute walk on most days',
                'coping' => 'break big tasks into small steps and be kind to yourself about what you can manage',
            ];
            $strong = collect($answers)->filter(fn ($v) => (int) $v >= 3)->keys()->map(fn ($i) => $tool['areas'][$i])->values();
            $weak = collect($answers)->filter(fn ($v) => (int) $v <= 1)->sortBy(fn ($v) => (int) $v)->keys()->take(3)->map(fn ($i) => $tool['areas'][$i])->values();

            if ($strong->isNotEmpty()) {
                $lines[] = 'Things that seem to be going well: '.$strong->implode(', ').'.';
            }
            if ($weak->isNotEmpty()) {
                $lines[] = 'Areas that could use some care: '.$weak->implode(', ').'. Some ideas: '.$weak->map(fn ($a) => $tips[$a] ?? null)->filter()->implode('; ').'.';
            }
            if ($weak->count() >= 3 || $score < 40) {
                $lines[] = 'Because several areas have been difficult, it may help to talk things through with one of our clinicians.';
            }
        }

        $lines[] = 'This is a summary of your answers, not a diagnosis. Only a qualified clinician can make a diagnosis after a full assessment.';

        return implode("\n\n", array_filter($lines));
    }
}
