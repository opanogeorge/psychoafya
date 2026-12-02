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
    public const TYPES = [
        'adult' => 'Adult psychiatric clerking',
        'child' => 'Child & adolescent psychiatric clerking',
    ];

    /** Which form a patient of this age gets (null age = adult, with a prompt to record the DOB). */
    public static function typeForAge(?int $years): string
    {
        return $years !== null && $years <= self::childMaxAge() ? 'child' : 'adult';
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

    /** Normalise a field definition array into named keys. */
    public static function field(array $f): array
    {
        $type = $f[0];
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
        if ($type !== 'child') {
            return [];
        }

        return collect(self::child())->flatMap(fn ($s) => $s[1])->map(fn ($f) => self::field($f))
            ->filter(fn ($f) => ! in_array($f['type'], ['info', 'heading'], true))->values()->all();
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
        if ($type === 'child') {
            $levels = collect($extra['risk'] ?? [])->pluck('v')->filter();
            $cols['risk_level'] = $levels->contains('high') ? 'high' : ($levels->contains('moderate') ? 'moderate' : ($levels->contains('low') ? 'low' : null));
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
