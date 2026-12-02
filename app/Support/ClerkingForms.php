<?php

namespace App\Support;

use Illuminate\Support\Carbon;

/**
 * Clerking form definitions. The adult form is the original fixed layout; other forms are described
 * here as data and rendered generically (clerking screen, validation and print view).
 *
 * Field types: text, textarea, date, number, radio, checks, grid, milestones, info
 * A field with 'col' is stored in that clinical_records column; otherwise in clinical_records.extra[key].
 * Section 'component' => diagnosis | plan inserts the shared ICD-11 / prescribing blocks.
 */
class ClerkingForms
{
    /** Built-in forms (defined in code; cannot be deleted). */
    public const SYSTEM_TYPES = [
        'general' => 'General psychiatry clerkship (Part 4A)',
        'adult' => 'Adult psychiatric clerking',
        'child' => 'Child & adolescent psychiatric clerking',
        'forensic' => 'Forensic psychiatry clerking & assessment',
        'mat' => 'Medically Assisted Therapy (MAT) clinic',
    ];

    /** Short names and badge colours (classes written out in full for Tailwind). */
    public const SYSTEM_STYLE = [
        'general' => ['General psychiatry', 'bg-sky-50 text-sky-800 ring-sky-600/20', 'bg-sky-50 text-sky-700'],
        'adult' => ['Adult (short)', 'bg-brand-50 text-brand-800 ring-brand-600/20', 'bg-brand-50 text-brand-700'],
        'child' => ['Child & adolescent', 'bg-violet-50 text-violet-800 ring-violet-600/20', 'bg-violet-50 text-violet-700'],
        'forensic' => ['Forensic', 'bg-amber-50 text-amber-900 ring-amber-600/20', 'bg-amber-50 text-amber-800'],
        'mat' => ['MAT clinic', 'bg-emerald-50 text-emerald-800 ring-emerald-600/20', 'bg-emerald-50 text-emerald-700'],
    ];


    /** The form an appointment should start with: the service's form, or by age. */
    public static function typeFor(\App\Models\Appointment $a): string
    {
        $chosen = $a->service?->clerking_form;
        if ($chosen && $chosen !== 'auto' && array_key_exists($chosen, self::types())) {
            return $chosen;
        }

        return self::typeForAge($a->ageYears());
    }

    /** Colours for custom forms: name => [pill classes, chip classes] (written out in full for Tailwind). */
    public const PALETTE = [
        'brand' => ['bg-brand-50 text-brand-800 ring-brand-600/20', 'bg-brand-50 text-brand-700'],
        'sky' => ['bg-sky-50 text-sky-800 ring-sky-600/20', 'bg-sky-50 text-sky-700'],
        'violet' => ['bg-violet-50 text-violet-800 ring-violet-600/20', 'bg-violet-50 text-violet-700'],
        'amber' => ['bg-amber-50 text-amber-900 ring-amber-600/20', 'bg-amber-50 text-amber-800'],
        'emerald' => ['bg-emerald-50 text-emerald-800 ring-emerald-600/20', 'bg-emerald-50 text-emerald-700'],
        'rose' => ['bg-rose-50 text-rose-800 ring-rose-600/20', 'bg-rose-50 text-rose-700'],
        'slate' => ['bg-slate-100 text-slate-700 ring-slate-500/20', 'bg-slate-100 text-slate-700'],
    ];

    /** Standard record fields a custom form field can be linked to (keeps summaries, history and printouts working). */
    public const COLUMNS = [
        'presenting_complaint' => 'Presenting complaint',
        'history_presenting' => 'History of presenting complaint',
        'informant' => 'Informant',
        'past_psychiatric' => 'Past psychiatric history',
        'past_medical' => 'Past medical history',
        'medications' => 'Current medications',
        'allergies' => 'Allergies',
        'family_history' => 'Family history',
        'personal_social' => 'Personal & social history',
        'substance_use' => 'Substance use',
        'forensic_history' => 'Forensic / legal history',
        'premorbid_personality' => 'Premorbid personality',
        'mse.appearance' => 'MSE – appearance & behaviour',
        'mse.speech' => 'MSE – speech',
        'mse.mood' => 'MSE – mood & affect',
        'mse.thought' => 'MSE – thought',
        'mse.perception' => 'MSE – perception',
        'mse.cognition' => 'MSE – cognition',
        'mse.insight' => 'MSE – insight & judgement',
        'physical_exam' => 'Physical examination',
        'investigations' => 'Investigations',
        'formulation' => 'Formulation',
        'plan_psychological' => 'Psychological interventions',
        'risk_level' => 'Overall risk (Low / Moderate / High)',
    ];

    /** Standard blocks a custom form can include. */
    public const BLOCKS = [
        'demographics' => 'Patient details (name, date of birth, age, sex)',
        'vitals' => 'Note: vitals pre-filled from triage',
        'safeguarding' => 'Safeguarding guidance note',
        'forensic_note' => 'Forensic confidentiality note',
        'fitness_note' => 'Fitness-to-plead guidance note',
        'screening' => 'Screening tools guidance note',
        'certification' => 'Psychiatrist’s certification (name, registration no., e-signature)',
    ];

    private static ?\Illuminate\Support\Collection $rowsCache = null;

    /** Rows of the clerking_forms table (empty before the migration has run). */
    public static function rows(): \Illuminate\Support\Collection
    {
        if (self::$rowsCache === null) {
            try {
                self::$rowsCache = \App\Models\ClerkingForm::orderBy('sort_order')->orderBy('name')->get()->keyBy('key');
            } catch (\Throwable) {
                self::$rowsCache = collect();
            }
        }

        return self::$rowsCache;
    }

    public static function flush(): void
    {
        self::$rowsCache = null;
    }

    public static function isSystem(string $type): bool
    {
        return array_key_exists($type, self::SYSTEM_TYPES);
    }

    /** All forms: key => full name. $activeOnly hides forms that were switched off. */
    public static function types(bool $activeOnly = false): array
    {
        $rows = self::rows();
        $out = [];
        foreach (self::SYSTEM_TYPES as $key => $name) {
            if (! $activeOnly || ($rows[$key]->is_active ?? true)) {
                $out[$key] = $name;
            }
        }
        foreach ($rows as $key => $row) {
            if (! $row->is_system && (! $activeOnly || $row->is_active)) {
                $out[$key] = $row->name;
            }
        }

        return $out;
    }

    /** [short name, pill classes, chip classes] */
    public static function style(string $type): array
    {
        if (isset(self::SYSTEM_STYLE[$type])) {
            return self::SYSTEM_STYLE[$type];
        }
        $row = self::rows()[$type] ?? null;
        [$pill, $chip] = self::PALETTE[$row?->color ?? 'slate'] ?? self::PALETTE['slate'];

        return [$row?->short_name ?: ($row?->name ?? $type), $pill, $chip];
    }

    /** Service setting choices: auto + every active form. */
    public static function serviceChoices(): array
    {
        return ['auto' => 'Automatic – by age (child & adolescent / adult)'] + self::types(true);
    }

    /** Section definitions for a form rendered generically (everything except the fixed adult layout). */
    public static function definitions(string $type): array
    {
        return match ($type) {
            'general' => self::general(),
            'child' => self::child(),
            'forensic' => self::forensic(),
            'mat' => self::mat(),
            'adult' => [],
            default => self::customSections($type),
        };
    }

    /** A custom form's stored definition in section format: ['A' => [title, [fields], 'component' => …], …] */
    public static function customSections(string $type): array
    {
        $def = self::rows()[$type]->definition ?? null;
        if (! is_array($def) || empty($def['sections'])) {
            return [];
        }
        $out = [];
        foreach (array_values($def['sections']) as $i => $sec) {
            $letter = $i < 26 ? chr(65 + $i) : 'S'.($i + 1);
            $entry = [$sec['title'] ?? 'Section', $sec['fields'] ?? []];
            if (! empty($sec['component'])) {
                $entry['component'] = $sec['component'];
            }
            $out[$letter] = $entry;
        }

        return $out;
    }

    public static function hasComponent(string $type, string $component): bool
    {
        if ($type === 'adult') {
            return true;
        }

        return collect(self::definitions($type))->contains(fn ($s) => ($s['component'] ?? null) === $component);
    }

    public static function mapsColumn(string $type, string $col): bool
    {
        if ($type === 'adult') {
            return true;
        }

        return collect(self::fields($type))->contains(fn ($f) => ($f['col'] ?? null) === $col);
    }

    /** Convert a form (any) into the storable custom-definition format – used for "Duplicate". */
    public static function toStorable(string $type): array
    {
        return ['sections' => collect(self::outline($type))->map(fn ($sec) => array_filter([
            'title' => $sec[0],
            'component' => $sec['component'] ?? null,
            'fields' => collect($sec[1])->map(function ($raw) {
                $f = self::field($raw);
                // The short adult outline has no links yet: link fields whose key is a standard field.
                if (empty($f['col']) && array_key_exists((string) $f['key'], self::COLUMNS)) {
                    $f['col'] = $f['key'];
                }
                if (! empty($f['col']) && ! array_key_exists($f['col'], self::COLUMNS)) {
                    unset($f['col']);
                }
                if (str_contains((string) $f['key'], '.')) {
                    $f['key'] = str_replace('.', '_', $f['key']);
                }

                return array_filter($f, fn ($v) => $v !== null && $v !== false && $v !== []);
            })->values()->all(),
        ], fn ($v) => $v !== null))->values()->all()];
    }

    /** Which form a patient of this age gets (null age = adult, with a prompt to record the DOB). */
    public static function typeForAge(?int $years): string
    {
        return $years !== null && $years <= self::childMaxAge() ? 'child' : self::adultDefault();
    }

    /** Form for adults when the service is set to Automatic (Settings → Clinical forms). */
    public static function adultDefault(): string
    {
        $t = (string) config('psychoafia.clinical.adult_form', 'general');

        return in_array($t, ['general', 'adult'], true) ? $t : 'general';
    }

    public static function childMaxAge(): int
    {
        return (int) config('psychoafia.clinical.child_max_age', 16);
    }

    public static function ageLabel(?Carbon $dob, ?Carbon $on = null): ?string
    {
        if (! $dob) {
            return null;
        }
        $on ??= today();
        if ($dob->gt($on)) {
            return null;
        }
        $months = (int) $dob->diffInMonths($on);
        if ($months < 1) {
            return (int) $dob->diffInDays($on).' days';
        }
        if ($months < 24) {
            return $months.' mo';
        }
        $years = intdiv($months, 12);
        $rest = $months % 12;

        return $years.' yrs'.($years < 5 && $rest ? ' '.$rest.' mo' : '');
    }

    public const PRESENT = ['present' => 'Present', 'absent' => 'Absent', 'uncertain' => 'Uncertain'];
    public const YES_NO = ['yes' => 'Yes', 'no' => 'No', 'uncertain' => 'Uncertain'];
    public const RISK = ['low' => 'Low', 'moderate' => 'Moderate', 'high' => 'High', 'unknown' => 'Unknown'];

    /** Medically Assisted Therapy (MAT) clinic – MOH tools 1E, 1A/3E, 3A, 3J, 2A, 3C and 3Fb in one clerking. */
    public static function mat(): array
    {
        $yn = ['yes' => 'Yes', 'no' => 'No'];
        $cows = [];
        foreach (self::COWS as $k => [$label, $opts]) {
            $cows[] = ['radio', 'cows_'.$k, $label, $opts, 'wide'];
        }
        $drugs = ['heroin' => 'Heroin', 'cannabis' => 'Cannabis sativa', 'tobacco' => 'Tobacco', 'benzo' => 'Benzodiazepines', 'alcohol' => 'Alcohol', 'amphetamine' => 'Amphetamine', 'cocaine' => 'Cocaine', 'miraa' => 'Miraa (khat)', 'glue' => 'Glue', 'barbiturates' => 'Barbiturates', 'pcp' => 'Phencyclidine', 'other' => 'Other'];
        $pn = ['negative' => 'Negative', 'positive' => 'Positive', 'not_done' => 'Not done'];

        return [
            'A' => ['Client profile and registration (Form 1E)', [
                ['info', 'demographics'],
                ['radio', 'encounter', 'Encounter', ['induction' => 'Induction (new client)', 'reinduction' => 'Re-induction', 'follow_up' => 'Follow-up visit', 'transfer_in' => 'Transfer in / transit'], 'wide', 'required' => true],
                ['text', 'mat_id', 'MAT / unique ID number', 'MAT/<MFL code>/00001'],
                ['text', 'nickname', 'Nickname'],
                ['text', 'national_id', 'National ID / passport number'],
                ['text', 'residence', 'Sub-county of residence'],
                ['text', 'address', 'Physical address / landmark'],
                ['radio', 'referral_type', 'Type of referral', ['self' => 'Self', 'gok' => 'GoK facility', 'private' => 'Private clinic', 'cso' => 'CSO', 'transfer' => 'Transfer from MAT clinic', 'justice' => 'Criminal justice system', 'other' => 'Other'], 'wide'],
                ['text', 'referring_facility', 'Referring facility'],
                ['text', 'referring_reg_no', 'Referring facility’s client registration no.'],
                ['radio', 'previous_mat', 'Received MAT services elsewhere before', $yn],
                ['text', 'previous_mat_id', 'Previous MAT ID'],
                ['radio', 'accompanied_by', 'Accompanied by', ['parent' => 'Parent', 'partner' => 'Partner', 'friend' => 'Friend', 'outreach' => 'Outreach worker', 'none' => 'Came alone', 'other' => 'Other'], 'wide'],
                ['text', 'dic', 'Drop-in centre (DIC) / CSO'],
                ['text', 'peer_educator', 'Peer educator / ORW – name and phone'],
                ['text', 'supporter', 'Treatment supporter – name and phone'],
            ]],
            'B' => ['Consent (Forms 1A and 3E)', [
                ['note', "MAT rules explained to the client (Form 3E):\n".collect(self::MAT_RULES)->map(fn ($r, $i) => ($i + 1).'. '.$r)->implode("\n")],
                ['checks', 'consent', 'The client confirms that', [
                    'informed' => 'They were given information about the MAT programme and its rules',
                    'voluntary' => 'Participation is voluntary and they may withdraw from treatment',
                    'risks' => 'They were told the risks and benefits, including the danger of mixing with alcohol / benzodiazepines',
                    'rules' => 'They agree to the MAT clinic rules above',
                ], 'wide'],
                ['radio', 'consent_signed', 'Consent signed by', ['signature' => 'Signature', 'thumbprint' => 'Thumb print', 'not_yet' => 'Not yet signed']],
                ['text', 'guardian', 'Guardian name and ID (if under 18)'],
                ['date', 'consent_review', 'Consent to be reviewed on', 'Three months after induction'],
            ]],
            'C' => ['Presenting complaints and history (Forms 3A / 3J)', [
                ['textarea', 'presenting_complaint', 'Presenting complaints (chronological)', null, 'wide', 'col' => 'presenting_complaint', 'required' => true],
                ['textarea', 'history_presenting', 'History of presenting illness', null, 'wide', 'col' => 'history_presenting', 'rows' => 4],
                ['textarea', 'corroborative', 'Corroborative history', null, 'wide'],
            ]],
            'D' => ['Drug use history', [
                ['grid', 'drug_history', 'Drug – frequency in the last 30 days', $drugs, 'wide', 'options' => ['never' => 'Never', 'once' => 'Once / twice', 'weekly' => 'Weekly', 'almost_daily' => 'Almost daily', 'daily' => 'Daily'], 'detail' => 'Age first use · years used · quantity · route · last used'],
                ['radio', 'ever_injected', 'History of injecting drug use', $yn],
                ['checks', 'inject_reasons', 'Reasons for shifting to injecting', ['peer' => 'Peer pressure', 'high' => 'Feel high', 'financial' => 'Financial', 'other' => 'Other']],
                ['radio', 'flash_blood', 'Ever injected the blood of someone who just injected (“flash blood”)', $yn],
                ['radio', 'shared_needles', 'Ever shared needles, syringes or other equipment', $yn],
                ['radio', 'inject_complications', 'Complications of injecting (abscess, ulcer, blocked veins, gangrene)', $yn],
                ['radio', 'overdose_history', 'Ever had a drug overdose', $yn],
                ['textarea', 'substance_use', 'Substance use summary', null, 'wide', 'col' => 'substance_use', 'rows' => 2],
            ]],
            'E' => ['Medical, reproductive and family history', [
                ['grid', 'medical_history', 'Ever diagnosed with', ['asthma' => 'Asthma', 'heart' => 'Heart disease', 'tb' => 'Tuberculosis', 'liver' => 'Liver disease', 'std' => 'STDs', 'surgery' => 'Accidents or surgery', 'hiv' => 'HIV', 'hypertension' => 'Hypertension', 'hbv' => 'Hepatitis B', 'hcv' => 'Hepatitis C', 'diabetes' => 'Diabetes'], 'wide', 'options' => $yn, 'detail' => 'Current medication & dose'],
                ['text', 'hiv_facility', 'HIV: date of diagnosis and facility of care'],
                ['text', 'allergies', 'Allergies', 'None / sulphur / penicillin / other', 'col' => 'allergies'],
                ['textarea', 'past_medical', 'Other medical problems or medications', null, 'wide', 'col' => 'past_medical', 'rows' => 2],
                ['radio', 'contraception', 'Using contraception', $yn],
                ['text', 'fp_method', 'Contraceptive method(s)'],
                ['date', 'lmp', 'Last menstrual period (if female)'],
                ['radio', 'pregnant', 'Pregnant', ['yes' => 'Yes', 'no' => 'No', 'na' => 'N/A']],
                ['grid', 'family_illness', 'Anyone in the family with', ['mental' => 'Mental illness', 'drugs' => 'Drug dependence', 'tb' => 'TB', 'other' => 'Other'], 'wide', 'options' => $yn, 'detail' => 'Which family member and illness'],
                ['grid', 'mental_history', 'Mental and psychological history', ['depression' => 'Depression', 'anxiety' => 'Anxiety', 'sleep' => 'Sleep disorder', 'psychosis' => 'Psychosis', 'ptsd' => 'PTSD', 'other' => 'Other'], 'wide', 'options' => $yn, 'detail' => 'Details / treatment'],
                ['textarea', 'past_psychiatric', 'Past psychiatric history', null, 'wide', 'col' => 'past_psychiatric', 'rows' => 2],
            ]],
            'F' => ['Psychosocial assessment (Form 2A)', [
                ['radio', 'marital', 'Marital status', ['married' => 'Married', 'remarried' => 'Remarried', 'widowed' => 'Widowed', 'separated' => 'Separated', 'divorced' => 'Divorced', 'never' => 'Never married', 'other' => 'Other'], 'wide'],
                ['radio', 'living', 'Living arrangement (past 3 months)', ['stable' => 'Stable', 'unstable' => 'No stable arrangement', 'streets' => 'Streets / public areas', 'injecting_site' => 'Injecting site']],
                ['radio', 'education', 'Highest level of education', ['none' => 'None', 'primary' => 'Primary', 'secondary' => 'Secondary', 'post_secondary' => 'Post-secondary']],
                ['radio', 'employment', 'Employment (past 12 months)', ['employed' => 'Employed', 'self' => 'Self-employed', 'unemployed' => 'Unemployed', 'student' => 'Student']],
                ['radio', 'family_relationship', 'Relationship with family', ['good' => 'Good', 'fair' => 'Fair', 'poor' => 'Poor']],
                ['radio', 'sexually_active', 'Sexually active in the last 3 months', ['single' => 'Yes – single partner', 'multiple' => 'Yes – multiple partners', 'no' => 'No']],
                ['radio', 'unprotected', 'Unprotected sex in the last 3 months', $yn],
                ['checks', 'gbv', 'Gender-based violence (use national GBV tools)', ['none' => 'None', 'sexual' => 'Sexual', 'physical' => 'Physical', 'emotional' => 'Emotional', 'economic' => 'Economic']],
                ['grid', 'crimes', 'Committed or arrested for (drug related, last 30 days)', ['shoplifting' => 'Shoplifting / vandalism', 'drunk' => 'Drunk and disorderly', 'possession' => 'Drug possession', 'peddling' => 'Drug peddling', 'weapons' => 'Weapons offence', 'burglary' => 'Burglary / larceny', 'robbery' => 'Robbery', 'assault' => 'Assault', 'sex_work' => 'Sex work', 'other' => 'Other'], 'wide', 'options' => ['none' => 'No', 'committed' => 'Committed', 'arrested' => 'Arrested'], 'detail' => 'Notes'],
                ['radio', 'ongoing_case', 'Has an ongoing court case', $yn],
                ['textarea', 'personal_social', 'Social circumstances, support and stressors', null, 'wide', 'col' => 'personal_social', 'rows' => 2],
            ]],
            'G' => ['Vital signs and Clinical Opiate Withdrawal Scale (COWS)', array_merge([
                ['info', 'vitals'],
                ['number', 'pulse', 'Pulse (bpm)'],
                ['number', 'spo2', 'Oxygen saturation (%)'],
                ['text', 'bp', 'Blood pressure', 'e.g. 120/80'],
                ['number', 'temperature', 'Temperature (°C)', null, 'step' => '0.1'],
                ['number', 'resp_rate', 'Respiratory rate'],
                ['number', 'breathalyzer', 'Alcohol breathalyzer', 'Below 0.02 full dose · 0.02–0.04 half · above 0.04 withhold', 'step' => '0.001'],
                ['number', 'height', 'Height (cm)', null, 'step' => '0.1'],
                ['number', 'weight', 'Weight (kg)', null, 'step' => '0.1'],
                ['number', 'bmi', 'BMI (calculated)', null, 'step' => '0.1', 'readonly' => true],
                ['heading', 'COWS'],
                ['text', 'cows_time', 'Time of COWS assessment', 'e.g. 08:30'],
            ], $cows, [
                ['number', 'cows_total', 'COWS total (calculated when you save)', '5–12 mild · 13–24 moderate · 25–36 moderately severe · >36 severe', 'readonly' => true],
            ])],
            'H' => ['Physical and systemic examination', [
                ['grid', 'general_exam', 'General examination', ['intoxication' => 'Signs of intoxication / overdose', 'pallor' => 'Pallor', 'jaundice' => 'Jaundice', 'cyanosis' => 'Cyanosis', 'dehydration' => 'Dehydration', 'nutrition' => 'Nutritional concerns', 'lymph' => 'Lymphadenopathy', 'oedema' => 'Oedema'], 'wide', 'options' => $yn, 'detail' => 'Findings'],
                ['grid', 'systemic_exam', 'Systemic examination', ['cvs' => 'Cardiovascular', 'resp' => 'Respiratory', 'gi' => 'Gastrointestinal', 'gu' => 'Genitourinary', 'cns' => 'Central & peripheral nervous system', 'skin' => 'Skin & musculoskeletal'], 'wide', 'options' => ['normal' => 'Normal', 'abnormal' => 'Abnormal'], 'detail' => 'Findings'],
                ['checks', 'injection_signs', 'Evidence of injecting drugs', ['marks' => 'Injection marks', 'inflammation' => 'Inflammation', 'cellulitis' => 'Cellulitis', 'abscess' => 'Abscess']],
                ['textarea', 'physical_exam', 'Other notable physical findings', null, 'wide', 'col' => 'physical_exam', 'rows' => 2],
            ]],
            'I' => ['Mental status examination', [
                ['radio', 'mse_appearance', 'Appearance', ['normal' => 'Normal grooming, well kempt', 'unkempt' => 'Unkempt, dirty', 'other' => 'Other']],
                ['checks', 'mse_behaviour', 'Attitude & behaviour', ['calm' => 'Calm & cooperative', 'restless' => 'Restless', 'uncooperative' => 'Uncooperative', 'mannerisms' => 'Mannerisms', 'violent' => 'Violent'], 'wide'],
                ['checks', 'mse_speech', 'Speech', ['coherent' => 'Coherent', 'incoherent' => 'Incoherent', 'pressured' => 'Pressured', 'poverty' => 'Poverty of speech'], 'wide'],
                ['radio', 'mse_mood', 'Mood', ['euthymic' => 'Euthymic', 'irritable' => 'Irritable', 'depressed' => 'Depressed', 'elevated' => 'Elevated']],
                ['radio', 'mse_affect', 'Affect', ['appropriate' => 'Appropriate', 'tearful' => 'Tearful, sad', 'elated' => 'Elated', 'labile' => 'Labile', 'flat' => 'Flat / blunted']],
                ['radio', 'mse_process', 'Thought process', ['logical' => 'Logical', 'illogical' => 'Illogical', 'pressured' => 'Pressured', 'disorganized' => 'Disorganised']],
                ['checks', 'mse_content', 'Thought content', ['normal' => 'Normal', 'delusions' => 'Delusions', 'suicidal' => 'Suicidal', 'homicidal' => 'Homicidal', 'phobias' => 'Phobias', 'obsessions' => 'Obsessions'], 'wide'],
                ['checks', 'mse_hallucinations', 'Hallucinations', ['absent' => 'Absent', 'auditory' => 'Auditory', 'visual' => 'Visual', 'olfactory' => 'Olfactory', 'tactile' => 'Tactile', 'gustatory' => 'Gustatory'], 'wide'],
                ['radio', 'mse_attention', 'Attention & concentration', ['good' => 'Good', 'fair' => 'Fair', 'poor' => 'Poor']],
                ['checks', 'mse_orientation', 'Oriented to', ['time' => 'Time', 'place' => 'Place', 'person' => 'Person']],
                ['grid', 'mse_memory', 'Memory', ['immediate' => 'Immediate recall', 'recent' => 'Recent', 'remote' => 'Remote'], 'wide', 'options' => ['intact' => 'Intact', 'impaired' => 'Impaired'], 'detail' => 'Comment'],
                ['radio', 'mse_judgement', 'Judgement', ['good' => 'Good', 'fair' => 'Fair', 'poor' => 'Poor']],
                ['radio', 'mse_insight', 'Insight', ['present' => 'Present', 'partial' => 'Partial', 'absent' => 'Absent']],
            ]],
            'J' => ['Laboratory (Form 3Fb)', [
                ['grid', 'urine_tox', 'Urine toxicology', ['coc' => 'Cocaine (COC)', 'amp' => 'Amphetamine (AMP)', 'met' => 'Methamphetamine (MET)', 'thc' => 'Marijuana (THC)', 'mtd' => 'Methadone (MTD)', 'bup' => 'Buprenorphine (BUP)', 'mop' => 'Morphine (MOP)', 'opi' => 'Opiates (OPI)', 'pcp' => 'Phencyclidine (PCP)', 'bar' => 'Barbiturates (BAR)', 'bzo' => 'Benzodiazepine (BZO)', 'other' => 'Other drugs'], 'wide', 'options' => $pn, 'detail' => 'Notes'],
                ['grid', 'other_tests', 'Other tests', ['hiv' => 'HIV', 'hbv' => 'Hepatitis B', 'hcv' => 'Hepatitis C', 'vdrl' => 'VDRL', 'pregnancy' => 'Pregnancy'], 'wide', 'options' => $pn, 'detail' => 'Notes'],
                ['text', 'viral_load', 'Viral load (copies/ml) and date'],
                ['text', 'ecg', 'ECG'],
                ['textarea', 'investigations', 'Other investigations / tests requested', null, 'wide', 'col' => 'investigations', 'rows' => 2],
            ]],
            'K' => ['HIV care and co-morbidities (Form 3C)', [
                ['radio', 'on_art', 'HIV positive – on ART', ['yes' => 'Yes', 'no' => 'No', 'na' => 'Not HIV positive']],
                ['text', 'art_regimen', 'ART regimen and line'],
                ['radio', 'prep_pep', 'PrEP / PEP', ['none' => 'None', 'prep' => 'On PrEP', 'pep' => 'PEP given (within 72 hrs)']],
                ['grid', 'comorbid', 'Screening and treatment', ['tb' => 'TB', 'hbv' => 'Hepatitis B', 'hcv' => 'Hepatitis C', 'sti' => 'STI', 'mental' => 'Mental health'], 'wide', 'options' => ['negative' => 'Screened – negative', 'diagnosed' => 'Diagnosed', 'on_treatment' => 'On treatment', 'not_screened' => 'Not screened'], 'detail' => 'Regimen / notes'],
            ]],
            'L' => ['Diagnosis', [
                ['radio', 'oud', 'Opioid use disorder', ['injecting' => 'Injecting', 'non_injecting' => 'Non-injecting', 'none' => 'Not diagnosed'], 'required' => true],
                ['text', 'other_sud', 'Other substance use disorder'],
                ['text', 'mh_disorder', 'Mental health disorder'],
                ['textarea', 'formulation', 'Clinical summary / formulation', null, 'wide', 'col' => 'formulation', 'rows' => 3],
            ], 'component' => 'diagnosis'],
            'M' => ['Risk assessment', [
                ['grid', 'risk', 'Risk domain', ['overdose' => 'Overdose', 'suicide' => 'Suicide and self-harm', 'violence' => 'Violence to others', 'infection' => 'HIV / hepatitis transmission (injecting, sex)', 'diversion' => 'Diversion of medication', 'self_neglect' => 'Self-neglect'], 'wide', 'options' => self::RISK, 'detail' => 'Evidence / plan'],
            ]],
            'N' => ['MAT treatment plan', [
                ['checks', 'eligibility', 'Eligibility for methadone / buprenorphine', ['no_contraindication' => 'No contraindication', 'consent' => 'Consent signed', 'daily_visits' => 'Able to make daily visits'], 'wide'],
                ['radio', 'mat_decision', 'Treatment decision', ['induct_methadone' => 'Induct on methadone', 'induct_buprenorphine' => 'Induct on buprenorphine', 'naltrexone' => 'Naltrexone', 'continue' => 'Continue current dose', 'increase' => 'Increase dose', 'decrease' => 'Decrease dose / taper', 'withhold' => 'Withhold – review', 'not_eligible' => 'Not eligible now'], 'wide', 'required' => true],
                ['number', 'current_dose', 'Current dose (mg)', null, 'step' => '0.5'],
                ['number', 'new_dose', 'Starting / new dose (mg)', null, 'step' => '0.5'],
                ['text', 'dose_reason', 'Reason for dose / plan (e.g. COWS, missed doses, side effects)', null, 'wide'],
                ['number', 'missed_doses', 'Doses missed since last visit'],
                ['textarea', 'symptomatic', 'Symptomatic treatment (nausea, headache, disturbed sleep, sweating) and side-effect management', null, 'wide', 'rows' => 2],
                ['textarea', 'comorbidity_plan', 'Management of co-morbidities (mental disorders, HIV, hepatitis, TB, STI…)', null, 'wide', 'rows' => 2],
                ['checks', 'psychosocial', 'Psychosocial support', ['individual' => 'Individual counselling', 'group' => 'Group counselling', 'family' => 'Family therapy', 'recovery' => 'Recovery support group', 'relapse' => 'Relapse prevention'], 'wide'],
                ['checks', 'referrals', 'Referrals and linkages', ['hiv' => 'HIV care and treatment', 'psychiatry' => 'Psychiatric care', 'physician' => 'Consultant physician', 'srh' => 'Sexual & reproductive health', 'tb' => 'TB treatment (DOTS)', 'dic' => 'Drop-in centre / rehabilitation', 'nutrition' => 'Nutritional support', 'legal' => 'Legal aid / paralegal', 'welfare' => 'Welfare / social protection', 'other' => 'Other'], 'wide'],
                ['textarea', 'plan_psychological', 'Psychosocial plan and counsellor’s notes', null, 'wide', 'col' => 'plan_psychological', 'rows' => 2],
            ], 'component' => 'plan'],
        ];
    }

    public const COWS = [
        'pulse' => ['Resting pulse rate', ['0' => '0 – 80 or below', '1' => '1 – 81–100', '2' => '2 – 101–120', '4' => '4 – above 120']],
        'sweating' => ['Sweating (past ½ hour, not due to room temperature or activity)', ['0' => '0 – no chills or flushing', '1' => '1 – subjective chills or flushing', '2' => '2 – flushed or moist face', '3' => '3 – beads of sweat on brow or face', '4' => '4 – sweat streaming off face']],
        'restlessness' => ['Restlessness (observed)', ['0' => '0 – able to sit still', '1' => '1 – difficulty sitting still, but able to', '3' => '3 – frequent shifting / extraneous movements', '5' => '5 – unable to sit still for more than a few seconds']],
        'pupils' => ['Pupil size', ['0' => '0 – pinned or normal for room light', '1' => '1 – possibly larger than normal', '2' => '2 – moderately dilated', '5' => '5 – only the rim of the iris visible']],
        'aches' => ['Bone or joint aches (only the part due to withdrawal)', ['0' => '0 – not present', '1' => '1 – mild diffuse discomfort', '2' => '2 – severe diffuse aching', '4' => '4 – rubbing joints / muscles, unable to sit still']],
        'nose' => ['Runny nose or tearing (not due to cold or allergy)', ['0' => '0 – not present', '1' => '1 – nasal stuffiness or moist eyes', '2' => '2 – nose running or tearing', '4' => '4 – constantly running / tears streaming']],
        'gi' => ['GI upset (last ½ hour)', ['0' => '0 – none', '1' => '1 – stomach cramps', '2' => '2 – nausea or loose stool', '3' => '3 – vomiting or diarrhoea', '5' => '5 – multiple episodes of vomiting / diarrhoea']],
        'tremor' => ['Tremor (outstretched hands)', ['0' => '0 – none', '1' => '1 – felt, not observed', '2' => '2 – slight tremor observable', '4' => '4 – gross tremor or muscle twitching']],
        'yawning' => ['Yawning (during assessment)', ['0' => '0 – none', '1' => '1 – once or twice', '2' => '2 – three or more times', '4' => '4 – several times a minute']],
        'anxiety' => ['Anxiety or irritability', ['0' => '0 – none', '1' => '1 – reports increasing irritability / anxiety', '2' => '2 – obviously irritable / anxious', '4' => '4 – so irritable / anxious it is hard to take part']],
        'gooseflesh' => ['Gooseflesh skin', ['0' => '0 – skin is smooth', '3' => '3 – piloerection felt or hairs standing up', '5' => '5 – prominent piloerection']],
    ];

    public const MAT_RULES = [
        'Keep, and be on time for, all scheduled appointments.',
        'Staff confirm identity every time before issuing medication.',
        'No violence, verbal abuse, assault or destructive behaviour.',
        'Do not arrive intoxicated – you may not be seen or dosed until the next appointment.',
        'Never sell, share or give away medication – treatment ends without appeal.',
        'No dealing, stealing, drug possession, weapons or property damage at the clinic.',
        'Collect medication personally every day and swallow the whole dose under observation.',
        'A missed dose is not replaced with an extra dose the next day.',
        'After 3 or more consecutive missed doses the prescription is cancelled until a full medical check-up.',
        'Spilled or dropped medication is not replaced.',
        'Do not obtain similar medicines elsewhere without telling the treatment team.',
        'Mixing methadone / buprenorphine with alcohol, benzodiazepines or other drugs can cause death.',
        'Take medication only as instructed; don’t change it without consulting the doctor.',
        'Take part in patient education and relapse prevention.',
        'Consent is reviewed after 3 months of induction and when needed.',
        'The rules also apply at the mobile van.',
    ];

    /** Child & adolescent form – JOOTRH Department of Mental Health, Child and Adolescent Psychiatry Clinic. */
    public static function child(): array
    {
        return [
            'A' => ['Patient registration & identification', [
                ['info', 'demographics'],
                ['text', 'hospital_number', 'Hospital number'],
                ['text', 'national_id', 'National ID / birth notification no.', 'If available'],
                ['text', 'residence', 'County and place of residence'],
                ['text', 'language', 'Primary language'],
                ['date', 'assessment_date', 'Date of assessment'],
                ['radio', 'visit_type', 'Clinic visit type', ['new' => 'New assessment', 'follow_up' => 'Follow-up', 'emergency' => 'Emergency assessment', 'mdt' => 'Multidisciplinary review']],
                ['heading', 'Parent / guardian'],
                ['text', 'guardian_name', 'Parent / guardian’s full name'],
                ['text', 'guardian_relationship', 'Relationship to child'],
                ['text', 'guardian_phone', 'Telephone number'],
                ['text', 'guardian_alt_phone', 'Alternative contact'],
                ['text', 'guardian_occupation', 'Occupation'],
                ['textarea', 'caregiving', 'Other relevant family or caregiving arrangements', null, 'wide'],
            ]],
            'B' => ['Consent and assent', [
                ['checks', 'consent', 'Consent and assent', [
                    'explained' => 'Parent / legal guardian received an explanation of assessment and proposed care',
                    'consent' => 'Consent for assessment and treatment documented',
                    'child_explained' => 'Age-appropriate explanation provided to child / adolescent',
                    'assent' => 'Assent obtained where appropriate',
                    'confidentiality' => 'Confidentiality and safeguarding limitations explained',
                ], 'wide'],
                ['text', 'consenting_guardian', 'Name of consenting parent / guardian'],
                ['text', 'child_assent', 'Name / documented assent of child / adolescent'],
                ['textarea', 'consent_notes', 'If consent or assent was not obtained, document circumstances and legal / clinical basis', null, 'wide'],
            ]],
            'C' => ['Reason for referral and presenting complaints', [
                ['text', 'referring_clinician', 'Referring clinician / institution'],
                ['date', 'referral_date', 'Referral date'],
                ['radio', 'referral_source', 'Referral source', ['parent' => 'Parent / caregiver', 'paediatric' => 'Paediatric clinic', 'gopc' => 'General outpatient', 'school' => 'School', 'hospital' => 'Other hospital', 'social' => 'Social services', 'court' => 'Court / police', 'other' => 'Other'], 'wide'],
                ['textarea', 'referral_reason', 'Reason for referral and specific concerns', null, 'wide'],
                ['textarea', 'presenting_complaint', 'Presenting complaints: onset, duration, progression and associated symptoms', null, 'wide', 'col' => 'presenting_complaint', 'required' => true, 'rows' => 5],
                ['text', 'onset_age', 'Age at onset of symptoms'],
                ['text', 'course', 'Course of symptoms', 'e.g. gradual, episodic, worsening'],
                ['textarea', 'history_presenting', 'Associated factors and functional impact', null, 'wide', 'col' => 'history_presenting'],
                ['checks', 'informants', 'Informants', ['child' => 'Child / adolescent', 'mother' => 'Mother', 'father' => 'Father', 'guardian' => 'Guardian / caregiver', 'teacher' => 'Teacher', 'records' => 'Medical records', 'other' => 'Other collateral source'], 'wide'],
                ['textarea', 'reliability', 'Reliability of information and discrepancies between informants', null, 'wide'],
            ]],
            'D' => ['Pregnancy, birth and developmental history', [
                ['radio', 'pregnancy', 'Pregnancy history', ['uncomplicated' => 'Uncomplicated', 'complicated' => 'Complicated', 'unknown' => 'Unknown']],
                ['radio', 'delivery', 'Mode of delivery', ['svd' => 'Spontaneous vaginal delivery', 'assisted' => 'Assisted vaginal delivery', 'cs' => 'Caesarean section', 'unknown' => 'Unknown']],
                ['textarea', 'antenatal', 'Maternal illnesses, medication, substance exposure, antenatal complications and antenatal care', null, 'wide'],
                ['text', 'gestation', 'Gestational age at birth', 'weeks'],
                ['text', 'birth_weight', 'Birth weight', 'kg'],
                ['textarea', 'neonatal', 'Birth complications, prematurity, resuscitation, NICU admission and neonatal illness', null, 'wide'],
                ['milestones', 'milestones', 'Developmental milestones – age achieved / comments', ['head_control' => 'Head control', 'sitting' => 'Sitting', 'crawling' => 'Crawling', 'walking' => 'Walking', 'first_words' => 'First words', 'two_words' => 'Two-word sentences', 'toilet' => 'Toilet training'], 'wide'],
                ['textarea', 'gross_motor', 'Gross motor development'],
                ['textarea', 'fine_motor', 'Fine motor and adaptive skills'],
                ['textarea', 'speech_language', 'Speech and language development'],
                ['textarea', 'social_communication', 'Social communication, interaction and play skills'],
                ['textarea', 'regression', 'Regression or loss of previously acquired skills', null, 'wide'],
            ]],
            'E' => ['Educational and social functioning', [
                ['text', 'school', 'Name of school'],
                ['text', 'school_class', 'Current class / grade'],
                ['radio', 'education_level', 'Current education level', ['pre_primary' => 'Pre-primary', 'primary' => 'Primary', 'junior' => 'Junior secondary', 'senior' => 'Senior secondary', 'not_attending' => 'Not attending school', 'special' => 'Special education'], 'wide'],
                ['radio', 'academic', 'Academic performance', ['above' => 'Above average', 'average' => 'Average', 'below' => 'Below average', 'variable' => 'Variable', 'not_assessed' => 'Not assessed'], 'wide'],
                ['textarea', 'learning', 'Learning difficulties, school attendance, concentration, behaviour and disciplinary concerns', null, 'wide'],
                ['textarea', 'peers', 'Peer relationships, bullying, social integration and teacher feedback'],
                ['textarea', 'sen', 'Special educational needs, accommodations or previous school assessments'],
                ['radio', 'living', 'Living arrangement', ['both' => 'Both parents', 'single' => 'Single parent', 'extended' => 'Extended family', 'guardian' => 'Guardian', 'institution' => 'Institutional care', 'other' => 'Other'], 'wide'],
                ['textarea', 'personal_social', 'Family relationships, parental mental health, family conflict and psychosocial stressors', null, 'wide', 'col' => 'personal_social'],
                ['textarea', 'social_support', 'Social support, friendships, recreation and community environment'],
                ['textarea', 'adversity', 'Exposure to violence, neglect, abuse, trauma or adverse childhood experiences'],
            ]],
            'F' => ['Past psychiatric, medical and family history', [
                ['textarea', 'past_psychiatric', 'Previous psychiatric symptoms, diagnoses, assessments and hospital admissions', null, 'wide', 'col' => 'past_psychiatric'],
                ['textarea', 'past_therapy', 'Previous psychological therapies, counselling and response to treatment'],
                ['textarea', 'past_medication', 'Previous medication, dose, duration, adherence, benefits and adverse effects'],
                ['textarea', 'behaviour_history', 'History of self-harm, suicidal behaviour, aggression or behavioural problems', null, 'wide'],
                ['textarea', 'past_medical', 'Chronic medical illnesses, neurological disorders, epilepsy, head injury and surgeries', null, 'wide', 'col' => 'past_medical'],
                ['textarea', 'medications', 'Current medications', null, null, 'col' => 'medications'],
                ['text', 'allergies', 'Allergies', 'NKDA, or drug & reaction', 'col' => 'allergies'],
                ['textarea', 'health', 'Hearing, vision, sleep, nutrition and other relevant health concerns', null, 'wide'],
                ['checks', 'family_conditions', 'Family psychiatric / neurological history', ['depression' => 'Depression / anxiety', 'psychosis' => 'Psychotic disorders', 'bipolar' => 'Bipolar disorder', 'asd' => 'Autism spectrum disorder', 'adhd' => 'ADHD', 'id' => 'Intellectual disability', 'epilepsy' => 'Epilepsy / neurological disorders', 'substance' => 'Substance use disorders', 'suicide' => 'Suicide / attempted suicide'], 'wide'],
                ['textarea', 'family_history', 'Affected family member and relevant details', null, 'wide', 'col' => 'family_history'],
            ]],
            'G' => ['Comprehensive psychiatric symptom review', [
                ['grid', 'symptoms', 'Symptom domain', [
                    'depressive' => 'Depressive symptoms', 'anxiety' => 'Anxiety and excessive worry', 'separation' => 'Separation anxiety',
                    'social_anxiety' => 'Social anxiety', 'ocd' => 'Obsessive-compulsive symptoms', 'trauma' => 'Trauma-related symptoms',
                    'irritability' => 'Irritability and emotional dysregulation', 'oppositional' => 'Oppositional behaviour', 'conduct' => 'Conduct problems and aggression',
                    'hyperactivity' => 'Hyperactivity and impulsivity', 'inattention' => 'Inattention and distractibility', 'psychotic' => 'Psychotic symptoms',
                    'manic' => 'Manic or hypomanic symptoms', 'sleep' => 'Sleep disturbances', 'eating' => 'Eating and feeding difficulties',
                    'substance' => 'Substance use', 'tics' => 'Tics and repetitive behaviours',
                ], 'wide', 'options' => self::PRESENT, 'detail' => 'Details / duration / impact'],
                ['textarea', 'symptom_notes', 'Additional symptoms, frequency, severity, duration and functional impact', null, 'wide'],
            ]],
            'H' => ['Child protection and safeguarding', [
                ['info', 'safeguarding'],
                ['grid', 'safeguarding', 'Safeguarding concern', [
                    'physical' => 'Physical abuse', 'sexual' => 'Sexual abuse or exploitation', 'emotional' => 'Emotional abuse', 'neglect' => 'Neglect',
                    'domestic' => 'Domestic violence exposure', 'bullying' => 'Bullying or cyberbullying', 'trafficking' => 'Trafficking or exploitation',
                    'unsafe_home' => 'Unsafe home environment', 'online' => 'Online safety concerns', 'harm_other' => 'Risk of harm from another person',
                ], 'wide', 'options' => self::YES_NO, 'detail' => 'Details / evidence'],
                ['textarea', 'safeguarding_account', 'Child’s account, source of information, observations and safeguarding concerns', null, 'wide'],
                ['radio', 'safeguarding_action', 'Safeguarding action required', ['none' => 'No immediate action identified', 'further' => 'Further assessment required', 'safety' => 'Immediate safety intervention', 'referral' => 'Child protection referral', 'emergency' => 'Emergency response'], 'wide'],
                ['textarea', 'safeguarding_referral', 'Referral agency, person contacted, date, action taken and safety plan', null, 'wide'],
            ]],
            'I' => ['Mental status examination', [
                ['textarea', 'mse.appearance', 'Appearance, grooming, physical characteristics and developmental presentation', null, null, 'col' => 'mse.appearance'],
                ['textarea', 'mse.behaviour', 'Behaviour, rapport, eye contact and psychomotor activity', null, null, 'col' => 'mse.behaviour'],
                ['textarea', 'mse.speech', 'Speech: rate, volume, fluency and coherence', null, null, 'col' => 'mse.speech'],
                ['textarea', 'mse.mood', 'Mood and affect', null, null, 'col' => 'mse.mood'],
                ['textarea', 'mse.thought', 'Thought form and content', null, null, 'col' => 'mse.thought'],
                ['textarea', 'mse.perception', 'Perception, hallucinations and unusual experiences', null, null, 'col' => 'mse.perception'],
                ['textarea', 'mse.cognition', 'Attention, concentration, orientation and memory', null, null, 'col' => 'mse.cognition'],
                ['textarea', 'mse.insight', 'Insight, judgment and age-appropriate understanding', null, null, 'col' => 'mse.insight'],
                ['textarea', 'mse.play', 'Play behaviour and interaction with caregiver, where relevant', null, 'wide', 'col' => 'mse.play'],
            ]],
            'J' => ['Physical and developmental examination', [
                ['info', 'vitals'],
                ['number', 'weight', 'Weight (kg)', null, 'step' => '0.1'],
                ['number', 'height', 'Height (cm)', null, 'step' => '0.1'],
                ['text', 'bmi', 'BMI', 'Calculated', 'readonly' => true],
                ['number', 'temperature', 'Temperature (°C)', null, 'step' => '0.1'],
                ['text', 'bp', 'Blood pressure', 'e.g. 100/60'],
                ['number', 'pulse', 'Pulse rate', null],
                ['textarea', 'physical_exam', 'General physical examination', null, null, 'col' => 'physical_exam'],
                ['textarea', 'neuro_exam', 'Neurological examination'],
                ['textarea', 'dysmorphic', 'Dysmorphic features, growth concerns and developmental observations', null, 'wide'],
                ['textarea', 'investigations', 'Investigations ordered and results', null, 'wide', 'col' => 'investigations'],
            ]],
            'K' => ['Clinical formulation and diagnosis', [
                ['textarea', 'formulation', 'Biological, psychological, developmental, family, school and social formulation', null, 'wide', 'col' => 'formulation', 'rows' => 5],
            ], 'component' => 'diagnosis'],
            'L' => ['Risk assessment', [
                ['grid', 'risk', 'Risk domain', [
                    'suicide' => 'Suicide and self-harm', 'aggression' => 'Aggression towards others', 'abuse' => 'Risk of abuse or exploitation',
                    'self_neglect' => 'Severe self-neglect', 'absconding' => 'Absconding or wandering', 'substance' => 'Substance-related harm',
                    'vulnerability' => 'Vulnerability and safeguarding risk',
                ], 'wide', 'options' => self::RISK, 'detail' => 'Evidence / management', 'required' => true],
                ['textarea', 'protective', 'Protective factors and risk management plan', null, 'wide'],
            ]],
            'M' => ['Management plan', [
                ['checks', 'interventions', 'Interventions', [
                    'psychoeducation' => 'Psychoeducation for child and family', 'parenting' => 'Parenting support / behavioural interventions',
                    'individual' => 'Individual psychotherapy', 'family' => 'Family therapy', 'play' => 'Play therapy', 'medication' => 'Medication',
                    'salt' => 'Speech and language assessment', 'ot' => 'Occupational therapy', 'sen' => 'Special education assessment',
                    'paeds' => 'Paediatric / neurological referral', 'cp' => 'Child protection referral', 'school' => 'School liaison', 'admission' => 'Inpatient admission',
                ], 'wide'],
                ['textarea', 'goals', 'Follow-up goals and expected outcomes', null, 'wide'],
            ], 'component' => 'plan'],
            'N' => ['Follow-up and multidisciplinary review', [
                ['date', 'review_date', 'Review date'],
                ['number', 'visit_number', 'Visit number'],
                ['textarea', 'changes', 'Changes in symptoms since previous visit'],
                ['textarea', 'adherence', 'Medication adherence, effectiveness and side effects'],
                ['textarea', 'functioning', 'School, family and social functioning'],
                ['textarea', 'updated_mse_risk', 'Updated mental state and risk assessment'],
                ['textarea', 'progress', 'Progress towards treatment goals', null, 'wide'],
                ['checks', 'mdt', 'MDT members present', ['psychiatrist' => 'Psychiatrist', 'psychologist' => 'Clinical psychologist', 'nurse' => 'Psychiatric nurse', 'paediatrician' => 'Paediatrician', 'ot' => 'Occupational therapist', 'salt' => 'Speech and language therapist', 'social_worker' => 'Social worker', 'school' => 'School representative, with appropriate consent'], 'wide'],
                ['textarea', 'mdt_plan', 'MDT discussion, assigned responsibilities and care plan', null, 'wide'],
            ]],
            'O' => ['Screening tools', [
                ['info', 'screening'],
                ['checks', 'tools', 'Tools administered', ['sdq' => 'SDQ', 'mchat' => 'M-CHAT-R/F (eligible toddlers)', 'vanderbilt' => 'Vanderbilt / SNAP-IV', 'phqa' => 'PHQ-A', 'scared' => 'SCARED', 'ptsd' => 'Child PTSD screening tool', 'crafft' => 'CRAFFT 2.1', 'developmental' => 'Age-appropriate developmental screening', 'suicide' => 'Age-appropriate suicide risk assessment'], 'wide'],
                ['textarea', 'tool_results', 'Tool administered, version, score, interpretation and action', null, 'wide'],
            ]],
            'P' => ['Documents', [
                ['checks', 'documents', 'Documents reviewed / attached', ['referral' => 'Referral letter', 'records' => 'Previous medical / psychiatric records', 'school' => 'School report', 'developmental' => 'Developmental assessment', 'lab' => 'Laboratory / imaging reports', 'safeguarding' => 'Safeguarding referral documentation', 'other' => 'Other supporting documents'], 'wide'],
                ['textarea', 'attachments', 'Attachment references / document descriptions', null, 'wide'],
            ]],
        ];
    }

    /** General psychiatry clerkship form (Psychiatrist forms – General Psychiatry, Part 4A). */
    public static function general(): array
    {
        $yn = ['no' => 'No', 'yes' => 'Yes'];
        $nir = ['normal' => 'Normal', 'increased' => 'Increased', 'reduced' => 'Reduced'];

        return [
            'A' => ['Patient identification', [
                ['info', 'demographics'],
                ['date', 'assessment_date', 'Date of assessment'],
                ['text', 'ward_clinic', 'Ward / clinic'],
                ['text', 'marital_status', 'Marital status'],
                ['text', 'occupation', 'Occupation'],
                ['text', 'residence', 'Residence'],
                ['text', 'religion', 'Religion'],
                ['text', 'informant', 'Informant', null, 'col' => 'informant'],
                ['text', 'informant_relationship', 'Relationship to patient'],
            ]],
            'B' => ['Presenting complaint', [
                ['textarea', 'presenting_complaint', 'Presenting complaint', null, 'wide', 'col' => 'presenting_complaint', 'required' => true, 'rows' => 3],
                ['textarea', 'history_presenting', 'History of presenting complaint', null, 'wide', 'col' => 'history_presenting', 'rows' => 7],
            ]],
            'C' => ['Past psychiatric history', [
                ['textarea', 'past_psychiatric', 'Previous psychiatric illness', null, 'wide', 'col' => 'past_psychiatric'],
                ['radio', 'previous_admissions', 'Previous admissions', $yn],
                ['number', 'admissions_count', 'Number of admissions, if yes'],
                ['textarea', 'previous_treatment', 'Previous treatment'],
                ['textarea', 'treatment_response', 'Response to treatment'],
                ['radio', 'previous_psychotherapy', 'Previous psychotherapy', $yn],
                ['number', 'psychotherapy_sessions', 'Number of sessions, if yes'],
                ['radio', 'ect', 'History of ECT', $yn],
                ['radio', 'previous_self_harm', 'Previous suicide attempts / self-harm', $yn],
            ]],
            'D' => ['Medical and surgical history', [
                ['textarea', 'past_medical', 'Known chronic medical conditions', null, null, 'col' => 'past_medical'],
                ['textarea', 'previous_hospital_admissions', 'Previous hospital admissions'],
                ['textarea', 'previous_surgeries', 'Previous surgeries'],
                ['radio', 'head_injury', 'History of head injury', $yn],
                ['radio', 'seizures', 'History of seizures', $yn],
                ['radio', 'chronic_illness', 'Chronic illness', $yn],
                ['textarea', 'medications', 'Current medications', null, null, 'col' => 'medications'],
                ['text', 'allergies', 'Allergies', 'NKDA, or drug & reaction', 'col' => 'allergies'],
            ]],
            'E' => ['Substance use history', [
                ['radio', 'substance_any', 'Substance use', $yn, 'wide'],
                ['textarea', 'substance_use', 'If yes, name them', null, null, 'col' => 'substance_use'],
                ['textarea', 'substance_frequency', 'Frequency for each'],
                ['textarea', 'substance_quantity', 'Quantity for each'],
                ['textarea', 'substance_duration', 'Duration for each'],
                ['text', 'substance_first', 'First used (each)'],
                ['text', 'substance_last', 'Last used (each)'],
                ['radio', 'withdrawal', 'Withdrawal symptoms', $yn],
                ['radio', 'intoxication', 'Intoxication symptoms', $yn],
                ['textarea', 'substance_symptoms', 'If yes, list them', null, 'wide'],
            ]],
            'F' => ['Family history', [
                ['textarea', 'family_structure', 'Family structure'],
                ['textarea', 'family_relationship', 'Relationship with family'],
                ['radio', 'family_psychiatric', 'Family psychiatric history', $yn],
                ['textarea', 'family_history', 'If yes, who and what were the presentations', null, null, 'col' => 'family_history'],
                ['radio', 'family_suicide', 'Family history of suicide', $yn],
                ['radio', 'family_substance', 'Family history of substance use', $yn],
            ]],
            'G' => ['Personal and developmental history', [
                ['heading', 'Birth and early development'],
                ['textarea', 'birth_complications', 'Pregnancy / birth complications'],
                ['textarea', 'milestones', 'Developmental milestones'],
                ['textarea', 'childhood_illnesses', 'Childhood illnesses', null, 'wide'],
                ['heading', 'Education'],
                ['text', 'education_level', 'Highest level attained'],
                ['text', 'academic_performance', 'Academic performance'],
                ['heading', 'Occupational history'],
                ['text', 'current_occupation', 'Current occupation'],
                ['text', 'previous_occupations', 'Previous occupations'],
                ['textarea', 'work_difficulties', 'Work-related difficulties', null, 'wide'],
                ['heading', 'Relationship and sexual history'],
                ['text', 'relationship_status', 'Marital / relationship status'],
                ['text', 'children', 'Children'],
                ['textarea', 'personal_social', 'Relationship difficulties', null, 'wide', 'col' => 'personal_social'],
                ['heading', 'Legal history'],
                ['radio', 'previous_arrests', 'Previous arrests / convictions', $yn],
                ['radio', 'current_legal', 'Current legal problems', $yn],
                ['textarea', 'forensic_history', 'Details', null, 'wide', 'col' => 'forensic_history'],
            ]],
            'H' => ['Premorbid personality', [
                ['textarea', 'premorbid_personality', 'Usual personality before the illness', null, null, 'col' => 'premorbid_personality'],
                ['textarea', 'social_relationships', 'Social relationships'],
                ['textarea', 'coping_style', 'Coping style'],
                ['textarea', 'interests', 'Interests and hobbies'],
            ]],
            'I' => ['Mental state examination', [
                ['heading', 'Appearance and behaviour'],
                ['textarea', 'mse.appearance', 'General appearance', null, null, 'col' => 'mse.appearance'],
                ['textarea', 'mse.behaviour', 'Behaviour', null, null, 'col' => 'mse.behaviour'],
                ['radio', 'grooming', 'Grooming', ['good' => 'Good', 'fair' => 'Fair', 'poor' => 'Poor']],
                ['radio', 'eye_contact', 'Eye contact', ['good' => 'Good', 'reduced' => 'Reduced', 'avoidant' => 'Avoidant']],
                ['radio', 'psychomotor', 'Psychomotor activity', ['normal' => 'Normal', 'increased' => 'Increased', 'reduced' => 'Reduced', 'retarded' => 'Retarded']],
                ['checks', 'attitude', 'Attitude', ['cooperative' => 'Cooperative', 'guarded' => 'Guarded', 'hostile' => 'Hostile', 'suspicious' => 'Suspicious', 'withdrawn' => 'Withdrawn', 'disinhibited' => 'Disinhibited']],
                ['heading', 'Speech'],
                ['radio', 'speech_rate', 'Rate', $nir],
                ['radio', 'speech_volume', 'Volume', $nir],
                ['radio', 'speech_quantity', 'Quantity', $nir],
                ['radio', 'speech_fluency', 'Fluency', ['normal' => 'Normal', 'impaired' => 'Impaired']],
                ['textarea', 'mse.speech', 'Other abnormalities of speech', null, 'wide', 'col' => 'mse.speech'],
                ['heading', 'Mood and affect'],
                ['radio', 'mood', 'Mood (choose one)', ['euthymic' => 'Euthymic', 'depressed' => 'Depressed', 'anxious' => 'Anxious', 'angry' => 'Angry', 'euphoric' => 'Euphoric', 'dysphoric' => 'Dysphoric', 'empty' => 'Empty / numb', 'hopeless' => 'Hopeless', 'fearful' => 'Fearful', 'other' => 'Other'], 'wide'],
                ['text', 'mood_other', 'Other mood'],
                ['text', 'mse.mood', 'Patient’s own words', null, 'col' => 'mse.mood'],
                ['checks', 'affect', 'Affect', ['euthymic' => 'Euthymic', 'depressed' => 'Depressed', 'anxious' => 'Anxious', 'irritable' => 'Irritable', 'angry' => 'Angry', 'elevated' => 'Elevated', 'blunted' => 'Blunted', 'flat' => 'Flat', 'restricted' => 'Restricted', 'labile' => 'Labile', 'incongruent' => 'Incongruent', 'reactive' => 'Reactive', 'other' => 'Other'], 'wide'],
                ['text', 'affect_other', 'Other affect'],
                ['radio', 'congruence', 'Congruence', ['congruent' => 'Congruent', 'incongruent' => 'Incongruent']],
                ['heading', 'Thought'],
                ['checks', 'thought_form', 'Thought form / process', ['circumstantial' => 'Circumstantial', 'tangential' => 'Tangential', 'flight' => 'Flight of ideas', 'loose' => 'Loose associations', 'derailment' => 'Derailment', 'blocking' => 'Thought blocking', 'perseveration' => 'Perseveration', 'neologisms' => 'Neologisms', 'clang' => 'Clang associations', 'incoherent' => 'Incoherent', 'poverty' => 'Poverty of thought', 'other' => 'Other']],
                ['checks', 'thought_content', 'Thought content', ['persecutory' => 'Persecutory delusions', 'grandiose' => 'Grandiose delusions', 'referential' => 'Referential delusions', 'jealous' => 'Jealous delusions', 'somatic' => 'Somatic delusions', 'nihilistic' => 'Nihilistic delusions', 'religious' => 'Religious delusions', 'guilt' => 'Guilt / worthlessness', 'obsessions' => 'Obsessions', 'overvalued' => 'Overvalued ideas', 'phobias' => 'Phobias', 'suicidal' => 'Suicidal thoughts', 'homicidal' => 'Homicidal thoughts', 'self_harm' => 'Self-harm thoughts', 'ideas_reference' => 'Ideas of reference', 'preoccupations' => 'Preoccupations', 'other' => 'Other']],
                ['text', 'thought_form_other', 'Other (thought form)'],
                ['text', 'thought_content_other', 'Other (thought content)'],
                ['textarea', 'mse.thought', 'Thought – further description', null, 'wide', 'col' => 'mse.thought'],
                ['heading', 'Perception'],
                ['grid', 'perception', 'Perceptual disturbance', ['auditory' => 'Auditory hallucinations', 'visual' => 'Visual hallucinations', 'tactile' => 'Tactile hallucinations', 'olfactory' => 'Olfactory hallucinations', 'gustatory' => 'Gustatory hallucinations', 'somatic' => 'Somatic hallucinations', 'illusions' => 'Illusions', 'depersonalisation' => 'Depersonalisation', 'derealisation' => 'Derealisation', 'other' => 'Other perceptual disturbance'], 'wide', 'options' => ['present' => 'Present', 'absent' => 'Absent'], 'detail' => 'Details'],
                ['heading', 'Cognition'],
                ['grid', 'cognition', 'Domain', ['consciousness' => 'Level of consciousness', 'person' => 'Orientation to person', 'place' => 'Orientation to place', 'time' => 'Orientation to time', 'attention' => 'Attention', 'concentration' => 'Concentration', 'immediate' => 'Immediate memory', 'recent' => 'Recent memory', 'remote' => 'Remote memory', 'registration' => 'Registration', 'recall' => 'Recall', 'language' => 'Language', 'executive' => 'Executive function', 'abstract' => 'Abstract thinking', 'visuospatial' => 'Visuospatial function', 'knowledge' => 'General knowledge'], 'wide', 'options' => ['normal' => 'Normal', 'impaired' => 'Impaired'], 'detail' => 'Comments / score'],
                ['radio', 'cognitive_impression', 'Overall cognitive impression', ['intact' => 'Intact', 'mild' => 'Mild impairment', 'moderate' => 'Moderate impairment', 'severe' => 'Severe impairment'], 'wide'],
                ['heading', 'Insight'],
                ['radio', 'insight', 'Insight', [
                    'full' => 'Full – recognises the illness, symptoms, need for treatment and consequences',
                    'partial' => 'Partial – recognises a problem but limited understanding of the illness or need for treatment',
                    'poor' => 'Poor – minimal recognition of illness, limited acceptance of treatment',
                    'absent' => 'Absent – completely denies illness, does not recognise symptoms as pathological',
                ], 'wide'],
            ]],
            'J' => ['Physical examination', [
                ['info', 'vitals'],
                ['textarea', 'physical_exam', 'General examination', null, 'wide', 'col' => 'physical_exam'],
                ['text', 'bp', 'BP (mmHg)', 'e.g. 120/80'],
                ['number', 'pulse', 'Pulse (bpm)'],
                ['number', 'temperature', 'Temperature (°C)', null, 'step' => '0.1'],
                ['number', 'resp_rate', 'Respiratory rate (/min)'],
                ['number', 'spo2', 'SpO₂ (%)'],
                ['textarea', 'systemic_exam', 'Systemic examination', null, 'wide'],
                ['textarea', 'neuro_exam', 'Neurological examination', null, 'wide'],
            ]],
            'K' => ['Investigations', [
                ['textarea', 'investigations', 'Investigations and results', null, 'wide', 'col' => 'investigations', 'rows' => 4],
            ]],
            'L' => ['Formulation', [
                ['textarea', 'predisposing', 'Predisposing factors'],
                ['textarea', 'precipitating', 'Precipitating factors'],
                ['textarea', 'perpetuating', 'Perpetuating factors'],
                ['textarea', 'protective', 'Protective factors'],
                ['textarea', 'formulation', 'Summary formulation (optional)', null, 'wide', 'col' => 'formulation'],
            ], 'component' => 'diagnosis'],
            'M' => ['Management plan', [
                ['textarea', 'plan_investigations', 'Investigations', null, 'wide'],
                ['textarea', 'plan_psychological', 'Treatment – psychological', null, null, 'col' => 'plan_psychological'],
                ['textarea', 'social_treatment', 'Treatment – social'],
                ['textarea', 'risk_management', 'Risk management', null, 'wide'],
                ['radio', 'risk_level', 'Overall risk', ['low' => 'Low', 'moderate' => 'Moderate', 'high' => 'High'], 'wide', 'col' => 'risk_level'],
                ['textarea', 'further_investigations', 'Further investigations', null, 'wide'],
            ], 'component' => 'plan'],
        ];
    }

    /** Forensic psychiatry clerking and assessment – JOOTRH Department of Mental Health form, sections A–P. */
    public static function forensic(): array
    {
        return [
            'A' => ['Patient identification', [
                ['info', 'demographics'],
                ['text', 'hospital_number', 'Hospital number'],
                ['text', 'national_id', 'National ID / passport number'],
                ['text', 'residence', 'County and place of residence'],
                ['text', 'occupation', 'Occupation'],
                ['text', 'marital_status', 'Marital status'],
                ['text', 'next_of_kin', 'Next of kin and relationship'],
                ['text', 'next_of_kin_contact', 'Next of kin contact'],
            ]],
            'B' => ['Legal and referral information', [
                ['info', 'forensic_note'],
                ['text', 'court', 'Name of court'],
                ['text', 'court_station', 'Court station'],
                ['text', 'case_number', 'Case number'],
                ['text', 'judicial_officer', 'Judicial officer'],
                ['date', 'order_date', 'Date of court order / referral'],
                ['text', 'assessed_at', 'Date and time of assessment', 'e.g. 2 Dec 2026, 10:30'],
                ['text', 'referring_officer', 'Referring officer / institution'],
                ['text', 'custody_station', 'Prison / police station, if applicable'],
                ['checks', 'referral_reasons', 'Reason for forensic referral', [
                    'fitness' => 'Fitness to plead', 'mso' => 'Mental state at time of alleged offence', 'court_assessment' => 'Psychiatric assessment for court',
                    'risk' => 'Risk assessment', 'sentencing' => 'Sentencing-related assessment', 'custody_treatment' => 'Treatment in custody', 'other' => 'Other',
                ], 'wide'],
                ['textarea', 'court_questions', 'Specific questions or instructions from the court', null, 'wide', 'rows' => 4],
            ]],
            'C' => ['Alleged offence and legal history', [
                ['text', 'charge', 'Alleged offence / charge'],
                ['date', 'offence_date', 'Date of alleged offence'],
                ['text', 'offence_place', 'Place of alleged offence'],
                ['radio', 'legal_status', 'Current legal status', ['police' => 'Police custody', 'remand' => 'Remand', 'bail' => 'Bail', 'prison' => 'Prison', 'other' => 'Other'], 'wide'],
                ['textarea', 'circumstances', 'Summary of alleged circumstances (identify the source of information)', null, 'wide', 'rows' => 5],
                ['textarea', 'forensic_history', 'Previous arrests, charges, convictions and relevant legal history', null, 'wide', 'col' => 'forensic_history'],
                ['textarea', 'documents_reviewed', 'Legal documents and collateral sources reviewed', null, 'wide'],
            ]],
            'D' => ['History of presenting psychiatric complaints', [
                ['textarea', 'presenting_complaint', 'Presenting complaints: onset, duration, progression and associated symptoms', null, 'wide', 'col' => 'presenting_complaint', 'required' => true, 'rows' => 5],
                ['textarea', 'history_presenting', 'Behaviour before, during and after the alleged offence – separate reported information from verified evidence', null, 'wide', 'col' => 'history_presenting', 'rows' => 6],
                ['textarea', 'previous_episodes', 'Previous episodes of abnormal behaviour, psychosis, mood disturbance, cognitive changes or other psychiatric symptoms', null, 'wide'],
            ]],
            'E' => ['Past psychiatric and medical history', [
                ['textarea', 'past_psychiatric', 'Previous psychiatric diagnoses, admissions, treatment and response', null, 'wide', 'col' => 'past_psychiatric'],
                ['textarea', 'violence_history', 'History of self-harm, suicide attempts, violence or aggression', null, 'wide'],
                ['textarea', 'past_medical', 'Medical, neurological and surgical history, including head injury, seizures and loss of consciousness', null, 'wide', 'col' => 'past_medical'],
                ['textarea', 'medications', 'Current and previous medications, adherence and side effects', null, null, 'col' => 'medications'],
                ['text', 'allergies', 'Allergies', 'NKDA, or drug & reaction', 'col' => 'allergies'],
                ['textarea', 'substance_use', 'Alcohol and substance use: type, frequency, quantity and last use', null, 'wide', 'col' => 'substance_use'],
            ]],
            'F' => ['Personal, developmental and social history', [
                ['textarea', 'developmental', 'Birth, developmental and childhood history'],
                ['textarea', 'education_work', 'Education, employment and occupational functioning'],
                ['textarea', 'family_history', 'Family structure, relationships and family psychiatric history', null, null, 'col' => 'family_history'],
                ['textarea', 'personal_social', 'Social circumstances, housing, support system and psychosocial stressors', null, null, 'col' => 'personal_social'],
            ]],
            'G' => ['Mental status examination', [
                ['textarea', 'mse.appearance', 'General appearance and behaviour', 'Grooming, dress, posture, eye contact, cooperation and psychomotor activity', null, 'col' => 'mse.appearance'],
                ['textarea', 'mse.speech', 'Speech', 'Rate, volume, tone, fluency and coherence', null, 'col' => 'mse.speech'],
                ['textarea', 'mse.mood', 'Mood and affect', 'Subjective mood, observed affect, range and reactivity', null, 'col' => 'mse.mood'],
                ['textarea', 'mse.thought_form', 'Thought form', 'Coherence, organisation, flight of ideas and loosening of associations', null, 'col' => 'mse.thought_form'],
                ['textarea', 'mse.thought_content', 'Thought content', 'Delusions, preoccupations, suicidal or homicidal thoughts', null, 'col' => 'mse.thought_content'],
                ['textarea', 'mse.perception', 'Perception', 'Hallucinations and other perceptual disturbances', null, 'col' => 'mse.perception'],
                ['textarea', 'mse.cognition', 'Cognition', 'Consciousness, orientation, attention, concentration and memory', null, 'col' => 'mse.cognition'],
                ['textarea', 'mse.insight', 'Insight and judgment', 'Awareness of illness, need for treatment and decision-making', null, 'col' => 'mse.insight'],
            ]],
            'H' => ['Cognitive assessment', [
                ['text', 'cognitive_tool', 'Cognitive screening tool used', 'e.g. MoCA / MMSE'],
                ['text', 'cognitive_score', 'Score and interpretation'],
                ['textarea', 'cognitive_findings', 'Orientation, attention, memory, language, executive function and other findings', null, 'wide'],
                ['textarea', 'assessment_limits', 'Limitations affecting assessment: language, education, cooperation, intoxication or other factors', null, 'wide'],
            ]],
            'I' => ['Forensic assessment: fitness to plead', [
                ['info', 'fitness_note'],
                ['grid', 'fitness', 'Ability assessed', [
                    'nature' => 'Understands the nature and purpose of the court proceedings',
                    'charges' => 'Understands the charge or charges faced',
                    'consequences' => 'Understands the possible consequences of the proceedings',
                    'follow' => 'Can follow and understand court proceedings',
                    'communicate' => 'Can communicate relevant information to their advocate',
                    'instruct' => 'Can instruct and participate meaningfully in their defence',
                    'evidence' => 'Can understand and respond to evidence presented',
                ], 'wide', 'options' => ['intact' => 'Intact', 'impaired' => 'Impaired', 'uncertain' => 'Uncertain'], 'detail' => 'Clinical observations / evidence'],
                ['radio', 'fitness_opinion', 'Overall clinical opinion on fitness to plead', ['fit' => 'Fit to plead', 'unfit' => 'Unfit to plead at present', 'further' => 'Requires further assessment', 'undetermined' => 'Unable to determine'], 'wide'],
                ['textarea', 'fitness_reasoning', 'Clinical reasoning and recommendations', null, 'wide', 'rows' => 4],
            ]],
            'J' => ['Mental state at the time of the alleged offence', [
                ['textarea', 'mso_information', 'Available information about mental state around the time of the alleged offence', null, 'wide'],
                ['textarea', 'mso_evidence', 'Evidence of psychosis, mood disturbance, cognitive impairment, intoxication or other relevant mental state', null, 'wide'],
                ['textarea', 'mso_collateral', 'Evidence from witness accounts, police records, medical records and collateral history', null, 'wide'],
                ['radio', 'mso_opinion', 'Clinical opinion on mental state at the time', ['significant' => 'Evidence suggests significant mental disturbance', 'none' => 'No significant mental disturbance established', 'insufficient' => 'Insufficient information', 'further' => 'Further assessment required'], 'wide'],
                ['textarea', 'mso_limitations', 'Clinical formulation and limitations of opinion', null, 'wide'],
            ]],
            'K' => ['Risk assessment', [
                ['grid', 'risk', 'Risk domain', [
                    'suicide' => 'Suicide and self-harm', 'violence' => 'Violence or aggression towards others', 'vulnerable' => 'Risk to vulnerable persons',
                    'absconding' => 'Absconding or escape risk', 'substance' => 'Substance-related risk', 'self_neglect' => 'Self-neglect and vulnerability',
                    'deterioration' => 'Risk of deterioration in mental state',
                ], 'wide', 'options' => self::RISK, 'detail' => 'Evidence / risk factors'],
                ['textarea', 'protective', 'Protective factors and risk management plan', null, 'wide'],
            ]],
            'L' => ['Physical examination and investigations', [
                ['info', 'vitals'],
                ['text', 'vital_signs', 'Vital signs', 'BP, pulse, temp, RR, SpO₂'],
                ['textarea', 'physical_exam', 'Relevant physical findings', null, null, 'col' => 'physical_exam'],
                ['textarea', 'neuro_exam', 'Neurological examination'],
                ['textarea', 'investigations', 'Laboratory investigations and results', null, null, 'col' => 'investigations'],
                ['textarea', 'imaging', 'Neuroimaging, EEG or other investigations and results'],
                ['textarea', 'further_investigations', 'Further investigations recommended', null, 'wide'],
            ]],
            'M' => ['Clinical formulation and diagnosis', [
                ['textarea', 'formulation', 'Biopsychosocial formulation and relevant forensic considerations', null, 'wide', 'col' => 'formulation', 'rows' => 6],
            ], 'component' => 'diagnosis'],
            'N' => ['Management and recommendations', [
                ['checks', 'recommendations', 'Recommendations', [
                    'treatment' => 'Psychiatric treatment initiated / continued', 'diagnostic' => 'Further diagnostic evaluation required',
                    'admission' => 'Inpatient admission recommended', 'outpatient' => 'Outpatient follow-up recommended',
                    'psychology' => 'Psychological assessment / therapy', 'substance' => 'Substance use treatment',
                    'forensic' => 'Further forensic assessment', 'other' => 'Other',
                ], 'wide'],
                ['textarea', 'court_recommendations', 'Detailed treatment plan, referrals, follow-up and recommendations to court', null, 'wide', 'rows' => 5],
            ], 'component' => 'plan'],
            'O' => ['Documents and attachments', [
                ['checks', 'documents', 'Documents reviewed / attached', [
                    'court_order' => 'Court order / referral letter', 'charge_sheet' => 'Charge sheet', 'police' => 'Police abstract / investigation records',
                    'records' => 'Previous medical / psychiatric records', 'collateral' => 'Collateral history / witness information',
                    'lab' => 'Laboratory / imaging reports', 'other' => 'Other supporting documents',
                ], 'wide'],
                ['textarea', 'attachments', 'Attachment references / document descriptions', null, 'wide'],
            ]],
            'P' => ['Psychiatrist’s certification', [
                ['info', 'certification'],
                ['text', 'designation', 'Designation', 'e.g. Consultant Psychiatrist'],
                ['radio', 'assessment_status', 'Assessment status', ['draft' => 'Draft', 'completed' => 'Completed', 'further' => 'Requires further assessment', 'finalized' => 'Report finalized'], 'wide'],
                ['textarea', 'certification_comments', 'Additional comments', null, 'wide'],
                ['checks', 'certify', 'Certification', [
                    'yes' => 'I certify that I conducted the assessment documented above and that this record accurately reflects the information available to me, my clinical observations and my professional opinion. I have identified relevant limitations and sources of information where applicable.',
                ], 'wide'],
            ]],
        ];
    }

    /** The fixed adult form described in the same format – used for the blank printable copy. */
    public static function adultOutline(): array
    {
        $history = collect(Clinical::HISTORY)->map(fn ($v, $k) => ['textarea', $k, $v[0], $v[1], in_array($k, ['presenting_complaint', 'history_presenting'], true) ? 'wide' : null])->values()->all();
        array_unshift($history, ['text', 'informant', 'Informant(s) & reliability', null, 'wide']);
        $history[] = ['text', 'allergies', 'Allergies'];

        return [
            'A' => ['History', $history],
            'B' => ['Mental state examination', collect(Clinical::MSE)->map(fn ($v, $k) => ['textarea', 'mse.'.$k, $v[0], $v[1]])->values()->all()],
            'C' => ['Risk assessment', array_merge(
                collect(Clinical::RISK)->map(fn ($l, $k) => ['textarea', 'risk.'.$k, $l])->values()->all(),
                [['textarea', 'risk.notes', 'Safety plan / risk management', null, 'wide'], ['radio', 'risk_level', 'Overall risk level', ['low' => 'Low', 'moderate' => 'Moderate', 'high' => 'High'], 'wide']]
            )],
            'D' => ['Physical examination & investigations', [['textarea', 'physical_exam', 'Physical examination'], ['textarea', 'investigations', 'Investigations']]],
            'E' => ['Formulation', [['textarea', 'formulation', 'Formulation', null, 'wide']], 'component' => 'diagnosis'],
            'F' => ['Management plan', [['textarea', 'plan_psychological', 'Psychological & social interventions'], ['textarea', 'plan_referrals', 'Referrals'], ['textarea', 'patient_advice', 'Advice for the patient', null, 'wide']], 'component' => 'plan'],
        ];
    }

    /** Any form in the generic section format (for previews / blank prints). */
    public static function outline(string $type): array
    {
        return self::definitions($type) ?: self::adultOutline();
    }

    /** Normalise a field definition array into named keys. */
    public static function field(array $f): array
    {
        if (isset($f['type'])) { // stored (custom) format
            return [
                'type' => $f['type'],
                'key' => $f['key'] ?? null,
                'label' => $f['label'] ?? null,
                'hint' => $f['hint'] ?? null,
                'wide' => ! empty($f['wide']),
                'choices' => $f['choices'] ?? [],
            ] + array_intersect_key($f, array_flip(['col', 'required', 'rows', 'options', 'detail', 'step', 'readonly']));
        }

        $type = $f[0];
        if ($type === 'heading' || $type === 'note') {
            return ['type' => $type, 'key' => null, 'label' => $f[1] ?? '', 'hint' => null, 'wide' => true, 'choices' => []];
        }
        $out = ['type' => $type, 'key' => $f[1] ?? null, 'label' => $f[2] ?? null];

        if (in_array($type, ['radio', 'checks', 'grid', 'milestones'], true)) {
            $out['choices'] = $f[3] ?? [];
            $out['wide'] = ($f[4] ?? null) === 'wide';
        } else {
            $out['hint'] = $f[3] ?? null;
            $out['wide'] = ($f[4] ?? null) === 'wide';
        }

        foreach (['col', 'required', 'rows', 'options', 'detail', 'step', 'readonly'] as $k) {
            if (array_key_exists($k, $f)) {
                $out[$k] = $f[$k];
            }
        }

        return $out;
    }

    /** All fields of a form, flattened. */
    public static function fields(string $type): array
    {
        $defs = self::definitions($type);
        if (! $defs) {
            return [];
        }

        return collect($defs)->flatMap(fn ($s) => $s[1])->map(fn ($f) => self::field($f))
            ->filter(fn ($f) => ! in_array($f['type'], ['info', 'heading', 'note'], true))->values()->all();
    }

    /**
     * Turn the submitted form into [columns, extra] for a generic (non-adult) form.
     * Only known keys and allowed options are kept.
     */
    public static function clean(string $type, array $input): array
    {
        $cols = [];
        $extra = [];
        $str = fn ($v, $max = 5000) => is_scalar($v) ? mb_substr(trim((string) $v), 0, $max) : '';

        foreach (self::fields($type) as $f) {
            $key = $f['key'];

            if (! empty($f['col'])) {
                $value = $str(data_get($input, $f['col']));
                if ($f['type'] === 'radio' && ! array_key_exists($value, $f['choices'] ?? [])) {
                    $value = null;
                }
                if (str_starts_with($f['col'], 'mse.')) {
                    $cols['mse'][substr($f['col'], 4)] = $value;
                } else {
                    $cols[$f['col']] = $value;
                }

                continue;
            }

            $raw = $input['extra'][$key] ?? null;

            $extra[$key] = match ($f['type']) {
                'radio' => array_key_exists((string) $raw, $f['choices']) ? (string) $raw : null,
                'checks' => array_values(array_intersect(array_keys($f['choices']), (array) $raw)),
                'grid' => collect($f['choices'])->mapWithKeys(function ($label, $row) use ($raw, $f, $str) {
                    $v = $raw[$row]['v'] ?? null;

                    return [$row => [
                        'v' => array_key_exists((string) $v, $f['options']) ? (string) $v : null,
                        'd' => $str($raw[$row]['d'] ?? '', 1000),
                    ]];
                })->all(),
                'milestones' => collect($f['choices'])->mapWithKeys(fn ($label, $row) => [$row => $str($raw[$row] ?? '', 255)])->all(),
                'date' => ($raw && strtotime((string) $raw)) ? Carbon::parse($raw)->toDateString() : null,
                'number' => is_numeric($raw) ? (string) (float) $raw : null,
                default => $str($raw),
            };
        }

        // Overall risk = the highest rated domain.
        if (array_key_exists('risk', $extra)) {
            $levels = collect($extra['risk'] ?? [])->pluck('v')->filter();
            $cols['risk_level'] = $levels->contains('high') ? 'high' : ($levels->contains('moderate') ? 'moderate' : ($levels->contains('low') ? 'low' : null));
        }
        if ($type === 'mat') {
            $h = (float) ($extra['height'] ?? 0) / 100;
            $extra['bmi'] = ($h > 0 && ($extra['weight'] ?? null)) ? (string) round((float) $extra['weight'] / ($h * $h), 1) : null;
            $scores = collect(array_keys(self::COWS))->map(fn ($k) => $extra['cows_'.$k] ?? null)->filter(fn ($v) => $v !== null && $v !== '');
            $extra['cows_total'] = $scores->isNotEmpty() ? (string) $scores->sum() : null;
        }
        if ($type === 'child') {
            if ($extra['weight'] ?? null) {
                $h = (float) ($extra['height'] ?? 0) / 100;
                $extra['bmi'] = $h > 0 ? (string) round((float) $extra['weight'] / ($h * $h), 1) : null;
            }
        }

        $cols['mse'] = array_filter($cols['mse'] ?? [], fn ($v) => $v !== '');

        return [$cols, $extra];
    }

    /** Extra checks before a non-adult form can be signed. Returns field => message. */
    public static function signingErrors(string $type, array $cols, array $extra): array
    {
        $errors = [];

        if (! self::isSystem($type)) {
            foreach (self::fields($type) as $f) {
                if (empty($f['required']) || ($f['col'] ?? null) === 'presenting_complaint') {
                    continue;
                }
                if (! empty($f['col'])) {
                    $v = str_starts_with($f['col'], 'mse.') ? ($cols['mse'][substr($f['col'], 4)] ?? null) : ($cols[$f['col']] ?? null);
                    $errKey = $f['col'];
                } else {
                    $v = $extra[$f['key']] ?? null;
                    $errKey = 'extra.'.$f['key'];
                    if ($f['type'] === 'grid') {
                        $v = collect($v ?? [])->pluck('v')->filter()->all();
                    } elseif ($f['type'] === 'milestones') {
                        $v = array_filter((array) $v);
                    }
                }
                if (blank($v)) {
                    $errors[$errKey] = '“'.$f['label'].'” is required before signing.';
                }
            }

            return $errors;
        }

        if ($type === 'general') {
            if (blank($cols['risk_level'] ?? null)) {
                $errors['risk_level'] = 'Choose the overall risk (section M · Management plan) before signing.';
            }
            if (blank($extra['insight'] ?? null)) {
                $errors['extra.insight'] = 'Record insight (section I · Mental state examination) before signing.';
            }

            return $errors;
        }

        if ($type === 'forensic') {
            $reasons = $extra['referral_reasons'] ?? [];
            if (! $reasons) {
                $errors['extra.referral_reasons'] = 'Tick the reason for forensic referral (section B).';
            }
            if (in_array('fitness', $reasons, true) && blank($extra['fitness_opinion'] ?? null)) {
                $errors['extra.fitness_opinion'] = 'Fitness to plead was asked – give the overall clinical opinion (section I).';
            }
            if (in_array('mso', $reasons, true) && blank($extra['mso_opinion'] ?? null)) {
                $errors['extra.mso_opinion'] = 'Mental state at the time of the alleged offence was asked – give the clinical opinion (section J).';
            }
            if (! collect($extra['risk'] ?? [])->pluck('v')->filter()->count()) {
                $errors['extra.risk'] = 'Rate at least one risk domain (section K) before signing.';
            }
            if (! in_array('yes', $extra['certify'] ?? [], true)) {
                $errors['extra.certify'] = 'Tick the psychiatrist’s certification (section P) before signing.';
            }

            return $errors;
        }

        if ($type === 'mat') {
            if (blank($extra['encounter'] ?? null)) {
                $errors['extra.encounter'] = 'Choose the encounter type (section A) before signing.';
            }
            if (blank($extra['oud'] ?? null)) {
                $errors['extra.oud'] = 'Record the opioid use disorder diagnosis (section L) before signing.';
            }
            if (blank($extra['mat_decision'] ?? null)) {
                $errors['extra.mat_decision'] = 'Choose the treatment decision (section N) before signing.';
            }
            if (in_array($extra['mat_decision'] ?? null, ['induct_methadone', 'induct_buprenorphine', 'increase', 'decrease'], true) && blank($extra['new_dose'] ?? null)) {
                $errors['extra.new_dose'] = 'Give the starting / new dose in mg (section N).';
            }
            if (in_array($extra['encounter'] ?? null, ['induction', 'reinduction'], true) && count($extra['consent'] ?? []) < 4) {
                $errors['extra.consent'] = 'At induction every consent statement must be confirmed (section B).';
            }

            return $errors;
        }

        if ($type !== 'child') {
            return $errors;
        }

        if (! collect($extra['risk'] ?? [])->pluck('v')->filter()->count()) {
            $errors['extra.risk'] = 'Rate at least one risk domain (section L) before signing.';
        }
        if (! array_intersect(['consent', 'assent'], $extra['consent'] ?? []) && blank($extra['consent_notes'] ?? null)) {
            $errors['extra.consent'] = 'Record consent / assent, or explain why it wasn’t obtained (section B).';
        }
        $concerns = collect($extra['safeguarding'] ?? [])->filter(fn ($r) => ($r['v'] ?? null) === 'yes');
        if ($concerns->isNotEmpty() && blank($extra['safeguarding_action'] ?? null)) {
            $errors['extra.safeguarding_action'] = 'A safeguarding concern is marked “Yes” – choose the safeguarding action required (section H).';
        }

        return $errors;
    }

    /** Text value of a field in a record, for print views. */
    public static function display(array $f, $record): mixed
    {
        if (! empty($f['col'])) {
            return str_starts_with($f['col'], 'mse.') ? ($record->mse[substr($f['col'], 4)] ?? null) : $record->{$f['col']};
        }

        return $record->x($f['key']);
    }
}
