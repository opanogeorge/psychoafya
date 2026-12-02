<?php

namespace Database\Seeders;

use App\Models\Service;
use Illuminate\Database\Seeder;

class ServiceSeeder extends Seeder
{
    public function run(): void
    {
        $services = [
            [
                'name' => 'Psychiatric Assessment',
                'slug' => 'psychiatric-assessment',
                'icon' => 'clipboard-check',
                'duration_minutes' => 60,
                'summary' => 'A thorough consultation with a psychiatrist to understand your symptoms, reach a diagnosis and agree a treatment plan.',
                'description' => "Your first appointment is an unhurried conversation about what you are experiencing, your history and what you hope to change.\n\nThe psychiatrist may recommend medication, therapy, further tests or a combination, and will explain each option so you can decide together. You leave with a clear, written plan and a follow-up date.",
            ],
            [
                'name' => 'Psychotherapy',
                'slug' => 'psychotherapy',
                'icon' => 'message-circle',
                'duration_minutes' => 50,
                'summary' => 'Evidence-based talking therapy with a clinical psychologist for anxiety, depression, trauma, grief and relationship difficulties.',
                'description' => "Sessions are tailored to you and may draw on approaches such as cognitive behavioural therapy (CBT), trauma-focused therapy and interpersonal therapy.\n\nWe agree goals at the start and review progress regularly, so you always know how therapy is helping.",
            ],
            [
                'name' => 'Addiction Care',
                'slug' => 'addiction-care',
                'icon' => 'heart',
                'duration_minutes' => 60,
                'summary' => 'Confidential, non-judgemental support for alcohol, drug and behavioural addictions, including medically supervised treatment.',
                'description' => "We assess your situation, manage withdrawal safely where needed and build a recovery plan that combines medical care, therapy and relapse prevention.\n\nFamily members can be involved in care when you would like them to be.",
            ],
            [
                'name' => 'Specialist Assessment & Reports',
                'slug' => 'specialist-assessment',
                'icon' => 'file-search',
                'duration_minutes' => 90,
                'summary' => 'Detailed assessments and written reports for employers, schools, insurers and legal or medical referrals.',
                'description' => "Includes fitness-to-work, educational and capacity assessments, as well as second opinions on an existing diagnosis.\n\nReports are written by a qualified specialist and shared only with your consent.",
            ],
            [
                'name' => 'Telepsychiatry',
                'slug' => 'telepsychiatry',
                'icon' => 'video',
                'duration_minutes' => 45,
                'summary' => 'Consult a psychiatrist or psychologist by secure video from home – ideal for follow-ups or if you live far from the clinic.',
                'description' => "All you need is a smartphone or computer with a camera and a private, quiet space.\n\nWe send you a secure link before your appointment. Prescriptions and follow-up plans are shared electronically.",
            ],
        ];

        foreach ($services as $i => $data) {
            // firstOrCreate: never overwrites services you've edited in the admin panel.
            Service::firstOrCreate(
                ['slug' => $data['slug']],
                $data + ['sort_order' => $i + 1, 'is_active' => true, 'offers_telehealth' => true],
            );
        }
    }
}
