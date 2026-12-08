<?php

namespace App\Support;

/**
 * Mental Health Department forms (Psychiatrist & Psychologist clerkship document):
 *   Part A  – General mental health screening (WHO-5, PC-PTSD-5, PHQ-9, GAD-7, AUDIT-C, suicide risk / SAD PERSONS)
 *   Part 2  – Psychologist: Form 1 initial psychotherapy clerking, Form 2 subsequent session notes
 *   Part 3  – Counselling session
 *   Part 4B – Child & adolescent psychiatry clerking
 * (Part 4A is ClerkingForms::general().)
 *
 * 'scale' fields are scored questionnaires: options are keyed by their score; the total and
 * interpretation are worked out on screen and saved with the record.
 */
class ClinicForms
{
    private const YN = ['no' => 'No', 'yes' => 'Yes'];
    private const GFP = ['good' => 'Good', 'fair' => 'Fair', 'poor' => 'Poor'];
    private const PROGRESS = ['improved' => 'Improved', 'no_change' => 'No change', 'worsened' => 'Worsened'];
    private const FREQ4 = ['0' => 'Not at all', '1' => 'Several days', '2' => 'More than half the days', '3' => 'Nearly every day'];
    private const NO_YES_01 = ['0' => 'No', '1' => 'Yes'];

    private const RISK_REVIEW = [
        'none' => 'No current risk identified',
        'suicide' => 'Suicidal thoughts / self-harm',
        'others' => 'Risk of harm to others',
        'other' => 'Other concerns',
    ];

    /** Part A – General population mental health screening (free service). */
    public static function screening(): array
    {
        return [
            'A' => ['Patient details', [
                ['info', 'demographics'],
                ['date', 'screening_date', 'Date'],
                ['text', 'location', 'Location'],
                ['text', 'occupation', 'Occupation'],
                ['text', 'screening_site', 'Screening site', 'e.g. Psychiatric Outpatient Department / community outreach'],
                ['text', 'screened_by', 'Screened by'],
            ]],
            'B' => ['General psychological wellbeing (WHO-5)', [
                ['note', 'Please indicate how you have been feeling over the LAST TWO WEEKS.'],
                ['scale', 'who5', 'Over the last two weeks…', [
                    'i1' => 'I have felt cheerful and in good spirits',
                    'i2' => 'I have felt calm and relaxed',
                    'i3' => 'I have felt active and vigorous',
                    'i4' => 'I woke up feeling fresh and rested',
                    'i5' => 'My daily life has been filled with things that interest me',
                ], 'wide',
                    'options' => ['5' => 'All of the time', '4' => 'Most of the time', '3' => 'More than half', '2' => 'Less than half', '1' => 'Some of the time', '0' => 'At no time'],
                    'max' => 25, 'percent' => 4, 'score_label' => 'WHO-5 raw score',
                    'bands' => [[0, 50, 'Poor wellbeing – requires further assessment', 'rose'], [51, 100, 'Normal wellbeing range', 'emerald']],
                ],
            ]],
            'C' => ['PTSD screening (PC-PTSD-5)', [
                ['radio', 'trauma_exposure', 'Have you ever experienced an event that was frightening, horrible or traumatic?', self::YN, 'wide'],
                ['note', "If NO, go to section D.\nIf YES, think about the worst event and answer about the PAST MONTH. Have you…"],
                ['scale', 'pcptsd5', 'In the past month, have you…', [
                    'i1' => 'Had nightmares about the event or thought about it when you did not want to?',
                    'i2' => 'Tried hard not to think about the event or went out of your way to avoid situations that reminded you of it?',
                    'i3' => 'Been constantly on guard, watchful or easily startled?',
                    'i4' => 'Felt numb or detached from people, activities or your surroundings?',
                    'i5' => 'Felt guilty or unable to stop blaming yourself or others for the event or problems it caused?',
                ], 'wide',
                    'options' => self::NO_YES_01, 'max' => 5, 'score_label' => 'PC-PTSD-5 score',
                    'bands' => [[0, 2, 'Screen negative', 'emerald'], [3, 5, 'Positive screen – requires further assessment', 'rose']],
                ],
                ['note', 'A score of 3 or more is a commonly used screening threshold. Clinical judgement should guide further assessment.'],
            ]],
            'D' => ['Depression screening (PHQ-9)', [
                ['note', 'Over the LAST TWO WEEKS, how often have you been bothered by the following problems?'],
                ['scale', 'phq9', 'Over the last two weeks…', [
                    'i1' => 'Little interest or pleasure in doing things',
                    'i2' => 'Feeling down, depressed or hopeless',
                    'i3' => 'Trouble falling or staying asleep, or sleeping too much',
                    'i4' => 'Feeling tired or having little energy',
                    'i5' => 'Poor appetite or overeating',
                    'i6' => 'Feeling bad about yourself, or that you are a failure or have let yourself or your family down',
                    'i7' => 'Trouble concentrating on things, such as reading or watching television',
                    'i8' => 'Moving or speaking so slowly that other people could have noticed, or being unusually restless',
                    'i9' => 'Thoughts that you would be better off dead or of hurting yourself in some way',
                ], 'wide',
                    'options' => self::FREQ4, 'max' => 27, 'score_label' => 'PHQ-9 score',
                    'bands' => [[0, 4, 'Minimal', 'emerald'], [5, 9, 'Mild', 'sky'], [10, 14, 'Moderate', 'amber'], [15, 19, 'Moderately severe', 'rose'], [20, 27, 'Severe', 'rose']],
                    'flag' => ['i9' => 'Item 9 is positive – complete the suicide risk screening (section G) now.'],
                ],
            ]],
            'E' => ['Anxiety screening (GAD-7)', [
                ['note', 'Over the LAST TWO WEEKS, how often have you been bothered by the following problems?'],
                ['scale', 'gad7', 'Over the last two weeks…', [
                    'i1' => 'Feeling nervous, anxious or on edge',
                    'i2' => 'Not being able to stop or control worrying',
                    'i3' => 'Worrying too much about different things',
                    'i4' => 'Trouble relaxing',
                    'i5' => 'Being so restless that it is hard to sit still',
                    'i6' => 'Becoming easily annoyed or irritable',
                    'i7' => 'Feeling afraid as if something awful might happen',
                ], 'wide',
                    'options' => self::FREQ4, 'max' => 21, 'score_label' => 'GAD-7 score',
                    'bands' => [[0, 4, 'Minimal', 'emerald'], [5, 9, 'Mild', 'sky'], [10, 14, 'Moderate', 'amber'], [15, 21, 'Severe', 'rose']],
                ],
            ]],
            'F' => ['Alcohol use screening (AUDIT-C)', [
                ['scale', 'auditc', 'Question', [
                    'i1' => ['How often do you have a drink containing alcohol?', ['0' => 'Never', '1' => 'Monthly or less', '2' => '2–4 times a month', '3' => '2–3 times a week', '4' => '4 or more times a week']],
                    'i2' => ['How many standard drinks containing alcohol do you have on a typical day when you are drinking?', ['0' => '1–2', '1' => '3–4', '2' => '5–6', '3' => '7–9', '4' => '10 or more']],
                    'i3' => ['How often do you have six or more drinks on one occasion?', ['0' => 'Never', '1' => 'Less than monthly', '2' => 'Monthly', '3' => 'Weekly', '4' => 'Daily or almost daily']],
                ], 'wide',
                    'max' => 12, 'score_label' => 'AUDIT-C score',
                    'cutoff_by_sex' => ['male' => 4, 'female' => 3, 'default' => 4],
                ],
                ['note', 'Men: 4 or more is a positive screen. Women: 3 or more is a positive screen.'],
            ]],
            'G' => ['Suicide risk screening', [
                ['radio', 'suicide_thoughts', 'Have you recently had thoughts of ending your life or harming yourself?', self::YN, 'wide'],
                ['radio', 'suicide_attempt_ever', 'Have you ever attempted suicide?', self::YN, 'wide'],
                ['radio', 'suicide_plan', 'Do you currently have a plan or intention to end your life?', self::YN, 'wide'],
                ['note', 'If YES to current suicidal thoughts, plan or intent, conduct an immediate comprehensive suicide risk assessment below.'],
                ['heading', 'Comprehensive suicide risk assessment (SAD PERSONS)'],
                ['scale', 'sadpersons', 'Risk factor', [
                    's1' => 'S – Sex: male',
                    'a' => 'A – Age: 19 years or younger, or 45 years and above',
                    'd' => 'D – Depression or hopelessness',
                    'p' => 'P – Previous suicide attempt or psychiatric care',
                    'e' => 'E – Excessive alcohol or substance use',
                    'r' => 'R – Rational thinking loss (psychosis, severe cognitive disturbance)',
                    's2' => 'S – Social support lacking',
                    'o' => 'O – Organised suicide plan',
                    'n' => 'N – No spouse or significant partner',
                    's3' => 'S – Sickness: serious physical illness or chronic medical condition',
                ], 'wide',
                    'options' => ['0' => 'No / absent', '1' => 'Yes / present'], 'max' => 10, 'score_label' => 'SAD PERSONS total',
                    'bands' => [[0, 2, 'Lower risk', 'emerald'], [3, 4, 'Moderate risk', 'amber'], [5, 6, 'High risk', 'rose'], [7, 10, 'Very high risk', 'rose']],
                ],
                ['heading', 'Clinical assessment and decision'],
                ['grid', 'clinical_decision', 'Current finding', [
                    'ideation' => 'Current suicidal ideation',
                    'intent' => 'Current suicidal intent',
                    'plan' => 'Specific suicide plan',
                    'means' => 'Access to intended means',
                    'recent_attempt' => 'Recent suicide attempt',
                    'preparatory' => 'Preparatory behaviour',
                ], 'wide', 'options' => self::YN, 'detail' => 'Details'],
                ['textarea', 'protective_factors', 'Protective factors', null, 'wide'],
                ['textarea', 'formulation', 'Clinical risk formulation', null, 'wide', 'col' => 'formulation'],
                ['checks', 'risk_management', 'Management', [
                    'routine' => 'Routine outpatient follow-up',
                    'monitoring' => 'Close clinical monitoring',
                    'urgent' => 'Urgent psychiatric review',
                    'emergency' => 'Emergency psychiatric intervention',
                    'admission' => 'Psychiatric admission',
                    'safety_plan' => 'Safety planning and means restriction',
                    'family' => 'Family / caregiver involvement where appropriate',
                ], 'wide'],
                ['radio', 'risk_level', 'Overall risk', ['low' => 'Low', 'moderate' => 'Moderate', 'high' => 'High'], null, 'col' => 'risk_level'],
                ['date', 'next_review', 'Next review date'],
                ['textarea', 'recommendations', 'Clinical comments / recommendations', null, 'wide', 'rows' => 4],
                ['text', 'screening_officer', 'Screening officer'],
            ]],
        ];
    }

    /** Part 2, Form 1 – Initial psychotherapy clerking (psychologist). */
    public static function psychotherapy(): array
    {
        return [
            'A' => ['Patient details', [
                ['info', 'demographics'],
                ['text', 'hospital_number', 'Hospital no.'],
                ['date', 'session_date', 'Date'],
                ['text', 'therapist', 'Therapist’s name'],
            ]],
            'B' => ['Presenting problem', [
                ['textarea', 'presenting_complaint', 'Main complaint / reason for psychotherapy', null, 'wide', 'col' => 'presenting_complaint', 'required' => true],
                ['text', 'duration', 'Duration'],
                ['textarea', 'history_presenting', 'Brief history of the problem', null, 'wide', 'col' => 'history_presenting', 'rows' => 5],
            ]],
            'C' => ['Psychosocial assessment', [
                ['textarea', 'personal_social', 'Relevant family, relationship, occupational or social issues', null, 'wide', 'col' => 'personal_social', 'rows' => 5],
            ]],
            'D' => ['Psychiatric assessment', [
                ['text', 'working_diagnosis', 'Working diagnosis'],
                ['textarea', 'medications', 'Current medication (if any)', null, null, 'col' => 'medications'],
                ['textarea', 'mental_state', 'Relevant mental state findings', null, 'wide', 'rows' => 4],
                ['checks', 'risk_review', 'Risk assessment', self::RISK_REVIEW, 'wide'],
                ['text', 'risk_other', 'Other concerns'],
            ]],
            'E' => ['Psychotherapy plan', [
                ['checks', 'therapy_type', 'Type of psychotherapy', [
                    'cbt' => 'CBT', 'supportive' => 'Supportive therapy', 'mi' => 'Motivational interviewing',
                    'ipt' => 'Interpersonal therapy', 'family' => 'Family / couples therapy', 'psychoeducation' => 'Psychoeducation', 'other' => 'Other',
                ], 'wide'],
                ['text', 'therapy_other', 'Other therapy'],
                ['textarea', 'plan_psychological', 'Treatment goals', '1. …  2. …', 'wide', 'col' => 'plan_psychological'],
                ['text', 'session_frequency', 'Proposed frequency of sessions', 'e.g. weekly for 8 sessions'],
            ]],
            'F' => ['Initial intervention', [
                ['textarea', 'intervention', 'Intervention provided', null, 'wide', 'rows' => 4],
                ['textarea', 'response', 'Patient’s response', null, 'wide'],
                ['date', 'next_appointment', 'Next appointment'],
            ]],
        ];
    }

    /** Part 2, Form 2 – Subsequent psychotherapy session notes. */
    public static function psychotherapyFollowup(): array
    {
        return [
            'A' => ['Patient details', [
                ['info', 'demographics'],
                ['text', 'hospital_number', 'Hospital no.'],
                ['date', 'session_date', 'Date'],
                ['number', 'session_number', 'Session number'],
                ['text', 'therapist', 'Therapist’s name'],
            ]],
            'B' => ['Progress since last session', [
                ['textarea', 'history_presenting', 'How has the patient been since the last session?', null, 'wide', 'col' => 'history_presenting', 'rows' => 4],
                ['radio', 'progress', 'Progress', self::PROGRESS],
                ['radio', 'homework', 'Previous homework', ['completed' => 'Completed', 'partial' => 'Partially completed', 'not' => 'Not completed']],
                ['textarea', 'progress_comments', 'Comments', null, 'wide'],
            ]],
            'C' => ['Session intervention', [
                ['textarea', 'presenting_complaint', 'Main issues discussed', null, 'wide', 'col' => 'presenting_complaint', 'required' => true],
                ['checks', 'intervention_used', 'Therapeutic intervention used', [
                    'cbt' => 'CBT', 'supportive' => 'Supportive therapy', 'mi' => 'Motivational interviewing', 'psychoeducation' => 'Psychoeducation',
                    'problem_solving' => 'Problem-solving', 'relaxation' => 'Relaxation techniques', 'activation' => 'Behavioural activation', 'other' => 'Other',
                ], 'wide'],
                ['text', 'intervention_other', 'Other intervention'],
                ['textarea', 'plan_psychological', 'Brief description of intervention', null, 'wide', 'col' => 'plan_psychological', 'rows' => 4],
            ]],
            'D' => ['Patient’s response', [
                ['radio', 'response', 'Response', self::GFP],
                ['textarea', 'response_comments', 'Comments', null, 'wide'],
            ]],
            'E' => ['Risk review', [
                ['checks', 'risk_review', 'Risk review', ['none' => 'No new risk identified'] + array_slice(self::RISK_REVIEW, 1, null, true), 'wide'],
                ['text', 'risk_other', 'Other concerns'],
                ['textarea', 'risk_action', 'Action taken, if indicated', null, 'wide'],
            ]],
            'F' => ['Plan', [
                ['textarea', 'homework_next', 'Homework / assignment before next session', null, 'wide'],
                ['textarea', 'next_focus', 'Focus of next session', null, 'wide'],
                ['date', 'next_appointment', 'Next appointment'],
            ]],
        ];
    }

    /** Part 3 – Counselling session form. */
    public static function counselling(): array
    {
        return [
            'A' => ['Patient details', [
                ['info', 'demographics'],
                ['text', 'hospital_number', 'Hospital number'],
                ['date', 'session_date', 'Date'],
                ['text', 'counsellor', 'Counsellor’s name'],
                ['number', 'session_number', 'Session number'],
            ]],
            'B' => ['Reason for counselling', [
                ['textarea', 'presenting_complaint', 'Reason for counselling', null, 'wide', 'col' => 'presenting_complaint', 'required' => true, 'rows' => 4],
            ]],
            'C' => ['Issues discussed', [
                ['textarea', 'history_presenting', 'Issues discussed', null, 'wide', 'col' => 'history_presenting', 'rows' => 4],
            ]],
            'D' => ['Counselling intervention provided', [
                ['checks', 'intervention', 'Intervention', [
                    'supportive' => 'Supportive counselling', 'psychoeducation' => 'Psychoeducation', 'problem_solving' => 'Problem-solving',
                    'stress' => 'Stress management', 'emotional' => 'Emotional support', 'relationship' => 'Relationship counselling', 'other' => 'Other',
                ], 'wide'],
                ['text', 'intervention_other', 'Other intervention'],
            ]],
            'E' => ['Patient’s response', [
                ['radio', 'response', 'Response', self::GFP],
                ['text', 'response_comments', 'Comments'],
            ]],
            'F' => ['Session outcome / progress', [
                ['radio', 'progress', 'Progress', self::PROGRESS],
                ['textarea', 'outcome', 'Details', null, 'wide'],
            ]],
            'G' => ['Plan / recommendations', [
                ['textarea', 'plan_psychological', 'Plan / recommendations', null, 'wide', 'col' => 'plan_psychological', 'rows' => 4],
                ['date', 'next_appointment', 'Next appointment'],
            ]],
        ];
    }

    /** Part 4B – Child and adolescent psychiatry clerking form. */
    public static function child4b(): array
    {
        $ap = ['absent' => 'Absent', 'present' => 'Present'];

        return [
            'A' => ['Patient identification', [
                ['info', 'demographics'],
                ['text', 'hospital_number', 'Hospital number'],
                ['date', 'assessment_date', 'Date of assessment'],
                ['text', 'school_class', 'School / class'],
                ['text', 'residence', 'Residence'],
                ['text', 'guardian_name', 'Name of parent / guardian'],
                ['text', 'guardian_relationship', 'Relationship to child'],
                ['text', 'guardian_phone', 'Contact number'],
                ['text', 'referral_source', 'Referral source'],
                ['checks', 'informants', 'Informant', ['mother' => 'Mother', 'father' => 'Father', 'guardian' => 'Guardian', 'child' => 'Child', 'teacher' => 'Teacher', 'other' => 'Other'], 'wide'],
                ['text', 'informant_other', 'Other informant', null, 'col' => 'informant'],
                ['radio', 'reliability', 'Informant’s reliability', ['good' => 'Good', 'fair' => 'Fair', 'limited' => 'Limited']],
            ]],
            'B' => ['Presenting complaints', [
                ['textarea', 'presenting_complaint', 'Main complaints and duration', '1. …  2. …', 'wide', 'col' => 'presenting_complaint', 'required' => true],
                ['textarea', 'history_presenting', 'History of presenting complaints', 'Onset, duration, progression, associated symptoms, precipitating factors and previous interventions', 'wide', 'col' => 'history_presenting', 'rows' => 6],
            ]],
            'C' => ['Developmental history', [
                ['heading', '1. Antenatal history'],
                ['radio', 'pregnancy_planned', 'Pregnancy planned', ['yes' => 'Yes', 'no' => 'No']],
                ['text', 'maternal_illness', 'Maternal illness / complications'],
                ['text', 'antenatal_exposure', 'Alcohol, smoking or substance exposure'],
                ['text', 'antenatal_other', 'Other relevant history'],
                ['heading', '2. Birth history'],
                ['radio', 'delivery', 'Mode of delivery', ['svd' => 'SVD', 'cs' => 'Caesarean section']],
                ['text', 'gestation', 'Gestational age'],
                ['text', 'birth_complications', 'Birth complications'],
                ['text', 'birth_weight', 'Birth weight (if known)'],
                ['text', 'neonatal', 'Neonatal admission / resuscitation'],
                ['heading', '3. Developmental milestones'],
                ['milestones', 'milestones', 'Milestone – age attained / findings', [
                    'head_control' => 'Head control', 'sitting' => 'Sitting', 'crawling' => 'Crawling', 'walking' => 'Walking',
                    'first_words' => 'First words', 'sentences' => 'Meaningful sentences', 'toilet' => 'Toilet training',
                ]],
                ['radio', 'regression', 'Any developmental regression?', ['yes' => 'Yes', 'no' => 'No']],
                ['textarea', 'regression_details', 'Details', null, 'wide'],
            ]],
            'D' => ['Medical and psychiatric history', [
                ['textarea', 'past_psychiatric', 'Previous psychiatric illness', null, null, 'col' => 'past_psychiatric'],
                ['textarea', 'past_treatment', 'Previous psychiatric treatment / admission'],
                ['textarea', 'past_medical', 'Medical conditions', null, null, 'col' => 'past_medical'],
                ['text', 'seizures_head_injury', 'History of seizures / head injury'],
                ['textarea', 'medications', 'Current medication', null, null, 'col' => 'medications'],
                ['text', 'allergies', 'Allergies', 'NKDA, or drug & reaction', 'col' => 'allergies'],
                ['textarea', 'past_therapy', 'Previous psychological assessment / therapy', null, 'wide'],
            ]],
            'E' => ['Family and social history', [
                ['text', 'parents_marital', 'Parents’ marital status'],
                ['text', 'primary_caregiver', 'Primary caregiver'],
                ['text', 'family_mental_illness', 'Family history of mental illness', null, 'col' => 'family_history'],
                ['text', 'family_substance', 'Family history of substance use'],
                ['textarea', 'personal_social', 'Relationship with parents / siblings', null, null, 'col' => 'personal_social'],
                ['textarea', 'family_events', 'Family conflicts, neglect or significant life events'],
                ['textarea', 'trauma', 'History of trauma, abuse or bullying'],
                ['textarea', 'social_support', 'Social support and protective factors'],
            ]],
            'F' => ['Educational and behavioural history', [
                ['radio', 'attendance', 'School attendance', ['regular' => 'Regular', 'irregular' => 'Irregular', 'not' => 'Not attending']],
                ['radio', 'academic', 'Academic performance', ['good' => 'Good', 'average' => 'Average', 'poor' => 'Poor']],
                ['radio', 'learning_difficulties', 'Learning difficulties', ['yes' => 'Yes', 'no' => 'No']],
                ['radio', 'attention_problems', 'Attention / concentration problems', ['yes' => 'Yes', 'no' => 'No']],
                ['radio', 'behaviour_problems', 'Behavioural problems at school / home', ['yes' => 'Yes', 'no' => 'No']],
                ['radio', 'peers', 'Peer relationships', ['good' => 'Good', 'poor' => 'Poor']],
                ['checks', 'concerns', 'Specific concerns (tick all that apply)', [
                    'hyperactivity' => 'Hyperactivity', 'inattention' => 'Inattention', 'aggression' => 'Aggression', 'tantrums' => 'Temper tantrums',
                    'withdrawal' => 'Social withdrawal', 'communication' => 'Poor communication', 'learning' => 'Learning difficulties',
                    'repetitive' => 'Repetitive behaviours', 'sleep' => 'Sleep difficulties', 'enuresis' => 'Enuresis / encopresis', 'other' => 'Other',
                ], 'wide'],
                ['textarea', 'concern_details', 'Details', null, 'wide'],
            ]],
            'G' => ['Mental state examination', [
                ['textarea', 'mse.appearance', 'General appearance and grooming', null, null, 'col' => 'mse.appearance'],
                ['textarea', 'mse.behaviour', 'Behaviour and interaction', null, null, 'col' => 'mse.behaviour'],
                ['text', 'eye_contact', 'Eye contact'],
                ['text', 'psychomotor', 'Psychomotor activity'],
                ['textarea', 'mse.speech', 'Speech and language', null, null, 'col' => 'mse.speech'],
                ['text', 'mood', 'Mood'],
                ['textarea', 'mse.mood', 'Affect', null, null, 'col' => 'mse.mood'],
                ['text', 'thought_form', 'Thought form'],
                ['textarea', 'mse.thought', 'Thought content', null, null, 'col' => 'mse.thought'],
                ['textarea', 'mse.perception', 'Perception', null, null, 'col' => 'mse.perception'],
                ['text', 'attention', 'Attention and concentration'],
                ['textarea', 'mse.cognition', 'Orientation and cognition', null, null, 'col' => 'mse.cognition'],
                ['textarea', 'mse.insight', 'Insight and judgement (age appropriate)', null, null, 'col' => 'mse.insight'],
                ['textarea', 'mse_other', 'Other observations', null, 'wide'],
            ]],
            'H' => ['Risk and safeguarding assessment', [
                ['info', 'safeguarding'],
                ['radio', 'risk_suicide', 'Suicidal thoughts / self-harm (where developmentally applicable)', ['absent' => 'Absent', 'present' => 'Present', 'not_assessed' => 'Not assessed'], 'wide'],
                ['radio', 'risk_aggression', 'Aggression / risk to others', $ap],
                ['radio', 'risk_abuse', 'History or suspicion of abuse', ['absent' => 'Absent', 'present' => 'Present', 'further' => 'Requires further assessment']],
                ['radio', 'risk_neglect', 'Neglect or exploitation', $ap],
                ['radio', 'risk_running', 'Risk of running away / wandering', $ap],
                ['textarea', 'safeguarding_other', 'Other safeguarding concerns'],
                ['textarea', 'protective', 'Protective factors'],
                ['textarea', 'safeguarding_action', 'Action taken / referral', null, 'wide'],
                ['radio', 'risk_level', 'Overall risk', ['low' => 'Low', 'moderate' => 'Moderate', 'high' => 'High'], null, 'col' => 'risk_level'],
            ]],
            'I' => ['Clinical formulation and diagnosis', [
                ['textarea', 'formulation', 'Summary of clinical findings', null, 'wide', 'col' => 'formulation', 'rows' => 4],
                ['textarea', 'predisposing', 'Predisposing factors'],
                ['textarea', 'precipitating', 'Precipitating factors'],
                ['textarea', 'perpetuating', 'Perpetuating factors'],
                ['textarea', 'protective_factors', 'Protective factors'],
                ['textarea', 'differentials', 'Differential diagnoses', '1. …  2. …', 'wide'],
            ], 'component' => 'diagnosis'],
            'J' => ['Management plan', [
                ['checks', 'interventions', 'Interventions / referrals', [
                    'psychoeducation' => 'Psychoeducation for parent / caregiver (psychologist)',
                    'child_counselling' => 'Child counselling (counsellor)',
                    'parent_counselling' => 'Parent counselling (counsellor)',
                    'behavioural' => 'Behavioural therapy (counsellor)',
                    'cbt' => 'Cognitive Behavioural Therapy – CBT (psychologist)',
                    'family' => 'Family therapy (psychologist)',
                    'speech' => 'Speech and language assessment (speech therapist)',
                    'ot' => 'Occupational therapy (occupational therapist)',
                    'educational' => 'Educational assessment (psychologist)',
                    'medication' => 'Medication',
                    'psych_assessment' => 'Further psychological assessment (psychologist)',
                    'paeds' => 'Paediatric review (paediatrician)',
                    'social_work' => 'Social work / safeguarding referral (social work)',
                    'other' => 'Other',
                ], 'wide'],
                ['textarea', 'plan_psychological', 'Specific management plan', null, 'wide', 'col' => 'plan_psychological', 'rows' => 4],
            ], 'component' => 'plan'],
            'K' => ['Follow-up', [
                ['date', 'next_appointment', 'Next appointment'],
                ['textarea', 'follow_up_plan', 'Follow-up plan', null, 'wide'],
            ]],
        ];
    }
}
