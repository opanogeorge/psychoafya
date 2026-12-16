@extends('layouts.app')

@section('title', 'About us')

@section('content')
    @include('partials.page-header', [
        'eyebrow' => 'About us',
        'title' => 'Compassionate, specialist mental health care',
        'intro' => config('psychoafia.about.intro'),
    ])

    <section class="py-12 lg:py-14">
        <div class="container-site grid gap-10 lg:grid-cols-2">
            <div class="prose-site text-lg text-slate-700">
                {{-- Edit this text in Admin → Site settings → About page --}}
                <h2 class="mb-5 text-3xl font-medium">Our approach</h2>
                @foreach (preg_split("/\R{2,}/", (string) config('psychoafia.about.body')) as $paragraph)
                    @if (trim($paragraph) !== '')
                        <p>{!! nl2br(e(trim($paragraph))) !!}</p>
                    @endif
                @endforeach
            </div>

            <div class="grid gap-4 sm:grid-cols-2">
                @foreach ([
                    ['shield-check', 'Confidential', 'Your information is protected and shared only with your consent.'],
                    ['clipboard-check', 'Evidence-based', 'Treatments supported by clinical research and guidelines.'],
                    ['heart', 'Patient-centred', 'Care plans built around your goals and circumstances.'],
                    ['leaf', 'Holistic', 'We look at sleep, health, relationships and work, not just symptoms.'],
                ] as [$icon, $title, $text])
                    <div class="card p-6">
                        <span class="grid size-11 place-items-center rounded-xl bg-brand-50 text-brand-700"><x-icon :name="$icon" /></span>
                        <h3 class="mt-4 font-sans text-base font-semibold text-slate-900">{{ $title }}</h3>
                        <p class="mt-1.5 text-sm leading-relaxed text-slate-600">{{ $text }}</p>
                    </div>
                @endforeach
            </div>
        </div>
    </section>

    @if ($doctors->isNotEmpty())
        <section class="bg-white py-12 lg:py-14">
            <div class="container-site">
                <h2 class="text-3xl font-medium">Our team</h2>
                <p class="mt-3 max-w-2xl text-slate-600">Our clinicians are registered with the relevant Kenyan professional regulators.</p>
                <div class="mt-10 grid gap-5 sm:grid-cols-2 lg:grid-cols-4">
                    @foreach ($doctors as $doctor)
                        @include('team.partials.card', ['doctor' => $doctor])
                    @endforeach
                </div>
            </div>
        </section>
    @endif

    <section id="privacy" class="scroll-mt-28 py-12 lg:py-14">
        <div class="container-site max-w-3xl">
            <h2 class="text-3xl font-medium">Privacy &amp; confidentiality</h2>
            <div class="prose-site mt-6 text-slate-700">
                <p>We collect only the information needed to arrange and provide your care. Booking requests made on this website are stored securely and are accessible only to authorised clinic staff.</p>
                <p>Your health information is treated as sensitive personal data under the Kenya Data Protection Act, 2019. We do not sell or share it for marketing. We share information outside your care team only with your consent, or where the law requires it to protect you or others from serious harm.</p>
                <p>You can ask to see, correct or delete the information we hold about you by contacting us at <a href="mailto:{{ config('psychoafia.contact.email') }}" class="font-medium text-brand-700 underline">{{ config('psychoafia.contact.email') }}</a>.</p>
            </div>
        </div>
    </section>

    @include('partials.cta')
@endsection
