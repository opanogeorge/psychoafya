<?php

namespace App\Support;

/**
 * Structure of the psychiatric clerking form and the triage scale.
 * Class strings are written out in full so Tailwind generates them.
 */
class Clinical
{
    /** History sections: field => [label, hint]. */
    public const HISTORY = [
        'presenting_complaint' => ['Presenting complaint', 'In the patient’s own words, with duration.'],
        'history_presenting' => ['History of presenting complaint', 'Onset, course, triggers, severity, impact on functioning, sleep, appetite, energy.'],
        'past_psychiatric' => ['Past psychiatric history', 'Previous diagnoses, admissions, treatment and response, self-harm, previous risk.'],
        'past_medical' => ['Past medical & surgical history', 'Chronic illness, head injury, epilepsy, HIV, thyroid, surgery.'],
        'medications' => ['Current medications', 'Name, dose, frequency, adherence, side effects. Include traditional/herbal remedies.'],
        'family_history' => ['Family history', 'Mental illness, suicide, substance use in the family; family structure and relationships.'],
        'personal_social' => ['Personal & social history', 'Birth and development, schooling, work, relationships, children, housing, finances, support.'],
        'substance_use' => ['Substance use', 'Alcohol, tobacco, khat (miraa), cannabis, others — amount, frequency, last use, dependence features.'],
        'forensic_history' => ['Forensic history', 'Arrests, charges, violence, pending court matters.'],
        'premorbid_personality' => ['Premorbid personality', 'How the patient was before the illness — character, interests, coping.'],
    ];

    /** Mental state examination domains: key => [label, placeholder]. */
    public const MSE = [
        'appearance' => ['Appearance & behaviour', 'Grooming, dress, eye contact, psychomotor activity, rapport, abnormal movements'],
        'speech' => ['Speech', 'Rate, volume, tone, quantity, coherence'],
        'mood' => ['Mood (subjective)', 'In the patient’s words'],
        'affect' => ['Affect (objective)', 'Range, reactivity, congruence — e.g. restricted, labile, euthymic'],
        'thought_form' => ['Thought form', 'Logical, circumstantial, tangential, flight of ideas, loosening of associations'],
        'thought_content' => ['Thought content', 'Preoccupations, delusions, obsessions, suicidal or homicidal ideas'],
        'perception' => ['Perception', 'Hallucinations (modality), illusions, depersonalisation'],
        'cognition' => ['Cognition', 'Orientation (time, place, person), attention, memory, MMSE if done'],
        'insight' => ['Insight', 'Awareness of illness and need for treatment'],
        'judgement' => ['Judgement', 'Ability to make sound decisions'],
    ];

    /** Risk assessment areas: key => label. */
    public const RISK = [
        'self' => 'Risk to self (suicide, self-harm, self-neglect)',
        'others' => 'Risk to others (violence, aggression)',
        'from_others' => 'Risk from others (abuse, exploitation, vulnerability)',
    ];

    public const RISK_LEVELS = [
        'low' => ['Low', 'bg-emerald-50 text-emerald-700 ring-emerald-600/20'],
        'moderate' => ['Moderate', 'bg-amber-50 text-amber-800 ring-amber-600/20'],
        'high' => ['High', 'bg-red-50 text-red-700 ring-red-600/20'],
    ];

    public const CERTAINTY = ['provisional' => 'Provisional', 'confirmed' => 'Confirmed', 'differential' => 'Differential'];

    /** Triage scale: level => [name, short description, pill classes, dot class]. */
    public const TRIAGE = [
        1 => ['Emergency', 'Immediate danger — imminent suicide/violence risk, severe agitation, overdose, delirium, unstable vitals.', 'bg-red-600 text-white ring-red-700', 'bg-red-600'],
        2 => ['Urgent', 'See within 30 minutes — active suicidal ideas, acute psychosis, severe distress, intoxication or withdrawal.', 'bg-orange-500 text-white ring-orange-600', 'bg-orange-500'],
        3 => ['Semi-urgent', 'See within 1–2 hours — moderate symptoms, distressed but safe, medication problems.', 'bg-yellow-300 text-yellow-950 ring-yellow-500', 'bg-yellow-400'],
        4 => ['Routine', 'Stable — review, follow-up or mild symptoms. See in turn.', 'bg-emerald-600 text-white ring-emerald-700', 'bg-emerald-600'],
    ];

    /** Quick risk flags at triage: key => label. */
    public const TRIAGE_FLAGS = [
        'suicidal' => 'Suicidal thoughts or recent self-harm',
        'aggressive' => 'Aggressive, threatening or violent',
        'agitated' => 'Severely agitated or restless',
        'psychotic' => 'Hearing voices / strange beliefs, acutely unwell',
        'intoxicated' => 'Intoxicated or withdrawing',
        'confused' => 'Confused or disoriented',
        'absconding' => 'At risk of leaving / absconding',
        'pregnant' => 'Pregnant or breastfeeding',
        'escorted' => 'Brought in by police or under restraint',
    ];

    /** Flags that make a lower category unsafe: flag => highest allowed level. */
    public const FLAG_MAX_LEVEL = [
        'suicidal' => 2, 'aggressive' => 2, 'agitated' => 2, 'psychotic' => 2, 'confused' => 2,
        'intoxicated' => 3, 'escorted' => 2,
    ];

    /** How often – value => [short, patient-friendly]. */
    public const FREQUENCIES = [
        'OD' => ['OD', 'Once a day'],
        'mane' => ['Mane', 'Every morning'],
        'nocte' => ['Nocte', 'Every night at bedtime'],
        'BD' => ['BD', 'Twice a day (morning and evening)'],
        'TDS' => ['TDS', 'Three times a day'],
        'QID' => ['QID', 'Four times a day'],
        'PRN' => ['PRN', 'Only when needed'],
        'weekly' => ['Weekly', 'Once a week'],
        '2weekly' => ['2-weekly', 'Every 2 weeks'],
        'monthly' => ['Monthly', 'Once a month'],
        'stat' => ['Stat', 'One dose now'],
    ];

    public const ROUTES = [
        'oral' => 'By mouth',
        'sublingual' => 'Under the tongue',
        'im' => 'Injection (IM)',
        'iv' => 'Drip / IV',
        'sc' => 'Under the skin (SC)',
        'topical' => 'On the skin',
        'inhaled' => 'Inhaled',
    ];

    /** Common medicines for the drug-name suggestions. */
    public const DRUGS = [
        'Fluoxetine', 'Sertraline', 'Escitalopram', 'Citalopram', 'Paroxetine', 'Fluvoxamine', 'Venlafaxine', 'Duloxetine',
        'Mirtazapine', 'Amitriptyline', 'Imipramine', 'Clomipramine', 'Bupropion', 'Trazodone',
        'Olanzapine', 'Risperidone', 'Quetiapine', 'Aripiprazole', 'Haloperidol', 'Chlorpromazine', 'Trifluoperazine',
        'Clozapine', 'Paliperidone', 'Ziprasidone', 'Fluphenazine decanoate', 'Haloperidol decanoate', 'Flupentixol decanoate', 'Zuclopenthixol',
        'Sodium valproate', 'Carbamazepine', 'Lamotrigine', 'Lithium carbonate', 'Topiramate',
        'Diazepam', 'Lorazepam', 'Clonazepam', 'Alprazolam', 'Promethazine', 'Hydroxyzine', 'Zolpidem',
        'Benzhexol (Trihexyphenidyl)', 'Biperiden', 'Propranolol', 'Procyclidine',
        'Methylphenidate', 'Atomoxetine', 'Donepezil', 'Memantine',
        'Thiamine', 'Folic acid', 'Vitamin B complex', 'Naltrexone', 'Disulfiram', 'Acamprosate', 'Nicotine patch', 'Methadone', 'Buprenorphine',
    ];

    public static function triageName(?int $level): ?string
    {
        return $level ? (self::TRIAGE[$level][0] ?? null) : null;
    }

    public static function triageClasses(?int $level): string
    {
        return $level ? (self::TRIAGE[$level][2] ?? '') : '';
    }

    /** Common ICD-11 mental, behavioural & neurodevelopmental codes: [code, name]. */
    public const ICD11 = [
        ['6A00', 'Disorders of intellectual development'],
        ['6A02', 'Autism spectrum disorder'],
        ['6A05', 'Attention deficit hyperactivity disorder'],
        ['6A20', 'Schizophrenia'],
        ['6A21', 'Schizoaffective disorder'],
        ['6A22', 'Schizotypal disorder'],
        ['6A23', 'Acute and transient psychotic disorder'],
        ['6A24', 'Delusional disorder'],
        ['6A60', 'Bipolar type I disorder'],
        ['6A61', 'Bipolar type II disorder'],
        ['6A62', 'Cyclothymic disorder'],
        ['6A70', 'Single episode depressive disorder'],
        ['6A71', 'Recurrent depressive disorder'],
        ['6A72', 'Dysthymic disorder'],
        ['6A73', 'Mixed depressive and anxiety disorder'],
        ['6B00', 'Generalised anxiety disorder'],
        ['6B01', 'Panic disorder'],
        ['6B02', 'Agoraphobia'],
        ['6B03', 'Specific phobia'],
        ['6B04', 'Social anxiety disorder'],
        ['6B05', 'Separation anxiety disorder'],
        ['6B20', 'Obsessive-compulsive disorder'],
        ['6B21', 'Body dysmorphic disorder'],
        ['6B40', 'Post traumatic stress disorder'],
        ['6B41', 'Complex post traumatic stress disorder'],
        ['6B42', 'Prolonged grief disorder'],
        ['6B43', 'Adjustment disorder'],
        ['6B60', 'Dissociative neurological symptom disorder'],
        ['6B80', 'Anorexia nervosa'],
        ['6B81', 'Bulimia nervosa'],
        ['6B82', 'Binge eating disorder'],
        ['6C40', 'Disorders due to use of alcohol'],
        ['6C41', 'Disorders due to use of cannabis'],
        ['6C46', 'Disorders due to use of stimulants (incl. amphetamines)'],
        ['6C47', 'Disorders due to use of synthetic cathinones (incl. khat)'],
        ['6C4A', 'Disorders due to use of nicotine'],
        ['6C43', 'Disorders due to use of opioids'],
        ['6C44', 'Disorders due to use of sedatives, hypnotics or anxiolytics'],
        ['6C50', 'Gambling disorder'],
        ['6C51', 'Gaming disorder'],
        ['6D10', 'Personality disorder'],
        ['6D11', 'Prominent personality traits or patterns'],
        ['6D70', 'Delirium'],
        ['6D71', 'Mild neurocognitive disorder'],
        ['6D72', 'Amnestic disorder'],
        ['6D80', 'Dementia due to Alzheimer disease'],
        ['6E20', 'Mental or behavioural disorders associated with pregnancy, childbirth or the puerperium, without psychotic symptoms'],
        ['6E21', 'Mental or behavioural disorders associated with pregnancy, childbirth or the puerperium, with psychotic symptoms'],
        ['6E60', 'Secondary psychotic syndrome'],
        ['6E62', 'Secondary mood syndrome'],
        ['7A00', 'Chronic insomnia'],
        ['8A60', 'Epilepsy due to structural or metabolic conditions'],
        ['MB26', 'Suicidal ideation (symptom)'],
        ['PB80-PD3Z', 'Intentional self-harm (external cause)'],
        ['QE84', 'Acute stress reaction'],
    ];

    /** Group names by ICD-11 code prefix (longest prefix wins). */
    public const ICD11_GROUPS = [
        '6A0' => 'Neurodevelopmental',
        '6A2' => 'Schizophrenia & psychotic',
        '6A6' => 'Mood – bipolar',
        '6A7' => 'Mood – depressive',
        '6B0' => 'Anxiety & fear-related',
        '6B2' => 'Obsessive-compulsive & related',
        '6B4' => 'Stress-related',
        '6B6' => 'Dissociative',
        '6B8' => 'Feeding & eating',
        '6C4' => 'Substance use',
        '6C5' => 'Addictive behaviours',
        '6D1' => 'Personality',
        '6D7' => 'Neurocognitive',
        '6D8' => 'Neurocognitive',
        '6E2' => 'Perinatal',
        '6E6' => 'Secondary (due to medical condition)',
        '7A' => 'Sleep–wake',
        '8A' => 'Neurological',
        'MB' => 'Symptoms',
        'PB' => 'External causes',
        'QE' => 'Other factors',
    ];

    /** Extra words people search with: code => keywords. */
    public const ICD11_KEYWORDS = [
        '6A00' => 'intellectual disability mental retardation',
        '6A02' => 'autism asd',
        '6A05' => 'adhd add hyperactive attention',
        '6A20' => 'psychosis psychotic',
        '6A23' => 'brief psychosis atpd',
        '6A24' => 'paranoia paranoid',
        '6A60' => 'bipolar mania manic bpad',
        '6A61' => 'bipolar hypomania',
        '6A70' => 'depression depressive mdd major',
        '6A71' => 'depression recurrent mdd major',
        '6A72' => 'dysthymia persistent depression',
        '6A73' => 'depression anxiety mixed',
        '6B00' => 'gad anxiety worry',
        '6B01' => 'panic attacks',
        '6B04' => 'social phobia',
        '6B20' => 'ocd obsessions compulsions',
        '6B40' => 'ptsd trauma',
        '6B41' => 'cptsd complex trauma',
        '6B42' => 'grief bereavement',
        '6B43' => 'adjustment stress',
        '6B60' => 'conversion functional',
        '6C40' => 'alcohol drinking alcoholism aud',
        '6C41' => 'cannabis marijuana weed bhang',
        '6C46' => 'stimulants amphetamine cocaine',
        '6C47' => 'khat miraa cathinone',
        '6C4A' => 'nicotine tobacco smoking cigarettes',
        '6C43' => 'opioids heroin',
        '6C44' => 'benzodiazepines sedatives sleeping pills',
        '6C50' => 'gambling betting',
        '6C51' => 'gaming video games',
        '6D10' => 'personality disorder borderline bpd',
        '6D70' => 'delirium confusion acute',
        '6D80' => 'dementia alzheimer memory',
        '6E20' => 'postpartum postnatal depression perinatal',
        '6E21' => 'postpartum puerperal psychosis',
        '7A00' => 'insomnia sleep',
        '8A60' => 'epilepsy seizures',
        'MB26' => 'suicidal ideation suicide',
        'PB80-PD3Z' => 'self harm overdose suicide attempt',
        'QE84' => 'acute stress',
    ];

    /** The ICD-11 list prepared for the search box: [{c, n, g, k}]. */
    public static function icd11ForSearch(): array
    {
        $groups = self::ICD11_GROUPS;
        uksort($groups, fn ($a, $b) => strlen($b) <=> strlen($a));

        return array_map(function ($row) use ($groups) {
            [$code, $name] = $row;
            $group = '';
            foreach ($groups as $prefix => $label) {
                if (str_starts_with($code, $prefix)) {
                    $group = $label;
                    break;
                }
            }

            return ['c' => $code, 'n' => $name, 'g' => $group, 'k' => self::ICD11_KEYWORDS[$code] ?? ''];
        }, self::ICD11);
    }
}
