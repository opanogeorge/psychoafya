@extends('layouts.app')

@section('content')
    {{-- HERO --}}
    <section class="relative overflow-hidden bg-gradient-to-br from-brand-50 via-sand-50 to-white">
        <div class="pointer-events-none absolute -right-40 -top-40 size-[36rem] rounded-full bg-brand-100/60 blur-3xl"></div>

        <div class="container-site relative grid items-center gap-10 py-16 lg:grid-cols-[1.05fr_1fr] lg:py-16">
            <div>
                @if (config('psychoafia.home.hero_eyebrow'))
                    <span class="eyebrow"><x-icon name="sparkles" class="size-4" /> {{ config('psychoafia.home.hero_eyebrow') }}</span>
                @endif

                <h1 class="mt-6 text-4xl leading-[1.08] font-medium tracking-tight sm:text-5xl lg:text-6xl">
                    {{ config('psychoafia.home.hero_title') }}
                    @if (config('psychoafia.home.hero_highlight'))
                        <span class="italic text-brand-600">{{ config('psychoafia.home.hero_highlight') }}</span>
                    @endif
                </h1>

                @if (config('psychoafia.home.hero_text'))
                    <p class="mt-6 max-w-xl text-lg leading-relaxed text-slate-600">{{ config('psychoafia.home.hero_text') }}</p>
                @endif

                <div class="mt-9 flex flex-wrap gap-3">
                    <a href="{{ route('appointments.create') }}" class="btn-primary px-6 py-3.5 text-base">
                        Book an appointment <x-icon name="arrow-right" class="size-4" />
                    </a>
                    <a href="{{ route('services.index') }}" class="btn-secondary px-6 py-3.5 text-base">Explore services</a>
                </div>

                <ul class="mt-10 flex flex-wrap gap-x-6 gap-y-3 text-sm text-slate-600">
                    <li class="flex items-center gap-2"><x-icon name="shield-check" class="size-4 text-brand-600" /> Strictly confidential</li>
                    <li class="flex items-center gap-2"><x-icon name="video" class="size-4 text-brand-600" /> Video consultations</li>
                    <li class="flex items-center gap-2"><x-icon name="users" class="size-4 text-brand-600" /> Psychiatrists &amp; psychologists</li>
                </ul>
            </div>

            {{-- Hero visual: uses public/images/hero.jpg if present, otherwise an illustrated panel --}}
            <div class="relative">
                @php
                    $heroImage = config('psychoafia.home.hero_image')
                        ? \Illuminate\Support\Facades\Storage::disk('public')->url(config('psychoafia.home.hero_image'))
                        : (file_exists(public_path('images/hero.jpg')) ? asset('images/hero.jpg') : null);
                @endphp
                @if ($heroImage)
                    <img src="{{ $heroImage }}" alt="A clinician in a calm consultation with a client"
                         class="aspect-[5/4] w-full rounded-[2rem] object-cover shadow-2xl shadow-brand-900/15" fetchpriority="high">
                @else
                    <div class="relative aspect-[5/4] w-full overflow-hidden rounded-[2rem] bg-gradient-to-br from-brand-700 via-brand-600 to-brand-800 shadow-2xl shadow-brand-900/20">
                        <svg class="absolute inset-0 size-full opacity-30" viewBox="0 0 400 320" preserveAspectRatio="xMidYMid slice" aria-hidden="true">
                            <circle cx="320" cy="60" r="120" fill="#afd4cb" opacity=".25"/>
                            <circle cx="60" cy="300" r="150" fill="#80b7aa" opacity=".25"/>
                            <path d="M0 220 C 100 170, 180 270, 400 190 L400 320 L0 320Z" fill="#0b1d1b" opacity=".25"/>
                        </svg>

                        {{-- Mock video-session card --}}
                        <div class="absolute inset-x-8 top-10 rounded-2xl bg-white/95 p-5 shadow-xl sm:inset-x-12">
                            <div class="flex items-center justify-between">
                                <div class="flex items-center gap-3">
                                    <span class="grid size-10 place-items-center rounded-full bg-brand-100 font-serif text-brand-800">Dr</span>
                                    <div>
                                        <p class="text-sm font-semibold text-slate-900">Telepsychiatry session</p>
                                        <p class="text-xs text-slate-500">Secure · Private · From home</p>
                                    </div>
                                </div>
                                <span class="flex items-center gap-1.5 rounded-full bg-emerald-50 px-2.5 py-1 text-xs font-medium text-emerald-700">
                                    <span class="size-1.5 rounded-full bg-emerald-500"></span> Live
                                </span>
                            </div>
                            <div class="mt-4 grid grid-cols-3 gap-2">
                                <div class="col-span-2 aspect-video rounded-xl bg-gradient-to-br from-brand-100 to-brand-200"></div>
                                <div class="aspect-square rounded-xl bg-gradient-to-br from-sand-100 to-sand-200"></div>
                            </div>
                        </div>
                    </div>
                @endif

                <div class="absolute -bottom-6 -left-4 flex items-center gap-3 rounded-2xl bg-white p-4 shadow-xl shadow-brand-900/10 sm:-left-8">
                    <span class="grid size-11 place-items-center rounded-xl bg-brand-50 text-brand-700"><x-icon name="heart" /></span>
                    <div>
                        <p class="text-sm font-semibold text-slate-900">Holistic care</p>
                        <p class="text-xs text-slate-500">Mind &amp; body wellbeing</p>
                    </div>
                </div>
            </div>
        </div>
    </section>

    {{-- FREE SCREENING --}}
    @if (config('psychoafia.screening.enabled') && config('psychoafia.screening.public', true) && ($screeningTools = \App\Support\ScreeningTools::enabled()))
        <section class="bg-white py-12 lg:py-14" id="screening">
            <div class="container-site">
                <div class="flex flex-col justify-between gap-4 md:flex-row md:items-end">
                    <div class="max-w-2xl">
                        <p class="text-sm font-semibold uppercase tracking-wider text-brand-600">Free screening</p>
                        <h2 class="mt-2 text-3xl font-medium sm:text-4xl">How are you really doing? Check in – free</h2>
                        <p class="mt-2 text-slate-600">Quick, confidential questionnaires used by clinicians. No account needed, and your answers aren’t saved.</p>
                    </div>
                    <a href="{{ route('screening.public') }}" class="btn-ghost -ml-5 md:ml-0">All screenings <x-icon name="arrow-right" class="size-4" /></a>
                </div>
                <div class="mt-8">@include('screening.cards', ['tools' => $screeningTools])</div>
            </div>
        </section>
    @endif

    {{-- SERVICES --}}
    <section class="py-14 lg:py-16" id="services">
        <div class="container-site">
            <div class="flex flex-col justify-between gap-6 md:flex-row md:items-end">
                <div class="max-w-2xl">
                    <p class="text-sm font-semibold uppercase tracking-wider text-brand-600">Our services</p>
                    <h2 class="mt-3 text-3xl font-medium sm:text-4xl">Care for every stage of your mental health journey</h2>
                </div>
                <a href="{{ route('services.index') }}" class="btn-ghost -ml-5 md:ml-0">All services <x-icon name="arrow-right" class="size-4" /></a>
            </div>

            <div class="mt-8 grid gap-5 sm:grid-cols-2 lg:grid-cols-3">
                @foreach ($services as $service)
                    <a href="{{ route('services.show', $service) }}"
                       class="group card relative flex flex-col overflow-hidden p-7 transition hover:-translate-y-1 hover:border-brand-200 hover:shadow-xl hover:shadow-brand-900/5">
                        @if ($service->image_url)
                            <img src="{{ $service->image_url }}" alt="" loading="lazy" class="-mx-7 -mt-7 mb-6 aspect-[16/9] w-[calc(100%+3.5rem)] max-w-none object-cover transition duration-500 group-hover:scale-[1.03]">
                        @endif
                        <span class="grid size-12 place-items-center rounded-xl bg-brand-50 text-brand-700 transition group-hover:bg-brand-700 group-hover:text-white">
                            <x-icon :name="$service->icon" class="size-6" />
                        </span>
                        <h3 class="mt-6 text-xl font-medium">{{ $service->name }}</h3>
                        <p class="mt-2 flex-1 leading-relaxed text-slate-600">{{ $service->summary }}</p>
                        <span class="mt-6 inline-flex items-center gap-1.5 text-sm font-semibold text-brand-700">
                            Learn more <x-icon name="arrow-right" class="size-4 transition group-hover:translate-x-1" />
                        </span>
                    </a>
                @endforeach

                <div class="flex flex-col justify-between rounded-2xl bg-brand-700 p-7 text-white">
                    <div>
                        <h3 class="text-xl font-medium text-white">Not sure where to start?</h3>
                        <p class="mt-2 leading-relaxed text-brand-100">Book a first assessment and we will guide you to the right care.</p>
                    </div>
                    <a href="{{ route('appointments.create') }}" class="btn mt-6 self-start bg-white text-brand-800 hover:bg-brand-50">
                        Book now <x-icon name="arrow-right" class="size-4" />
                    </a>
                </div>
            </div>
        </div>
    </section>

    {{-- HOW IT WORKS --}}
    <section class="bg-white py-14 lg:py-16">
        <div class="container-site">
            <div class="mx-auto max-w-2xl text-center">
                <p class="text-sm font-semibold uppercase tracking-wider text-brand-600">How it works</p>
                <h2 class="mt-3 text-3xl font-medium sm:text-4xl">Getting help is simple</h2>
            </div>

            <ol class="mt-9 grid gap-8 md:grid-cols-3">
                @foreach ([
                    ['calendar', 'Request an appointment', 'Choose a service, a preferred day and whether you’d like to come in or meet by video.'],
                    ['phone', 'We confirm with you', 'Our team calls or messages you to confirm the time and answer any questions.'],
                    ['heart', 'Meet your clinician', 'Your psychiatrist or psychologist listens, assesses and agrees a care plan with you.'],
                ] as $i => [$icon, $title, $text])
                    <li class="relative rounded-2xl bg-sand-50 p-8">
                        <span class="font-serif text-5xl text-brand-200">0{{ $i + 1 }}</span>
                        <span class="absolute right-8 top-8 text-brand-600"><x-icon :name="$icon" class="size-6" /></span>
                        <h3 class="mt-4 text-xl font-medium">{{ $title }}</h3>
                        <p class="mt-2 leading-relaxed text-slate-600">{{ $text }}</p>
                    </li>
                @endforeach
            </ol>
        </div>
    </section>

    {{-- TELEPSYCHIATRY --}}
    <section class="py-14 lg:py-16">
        <div class="container-site grid items-center gap-10 lg:grid-cols-2">
            <div class="order-2 lg:order-1">
                <div class="grid grid-cols-2 gap-4">
                    @foreach ([
                        ['lock', 'Private & secure', 'Encrypted video, no recordings without consent.'],
                        ['video', 'Any device', 'Join from a phone, tablet or computer.'],
                        ['clock', 'Less travel', 'Save hours of travel and time off work.'],
                        ['clipboard-check', 'Full care', 'Assessment, follow-up and prescriptions.'],
                    ] as [$icon, $title, $text])
                        <div class="card p-6">
                            <x-icon :name="$icon" class="size-6 text-brand-600" />
                            <h3 class="mt-4 font-sans text-base font-semibold text-slate-900">{{ $title }}</h3>
                            <p class="mt-1 text-sm leading-relaxed text-slate-600">{{ $text }}</p>
                        </div>
                    @endforeach
                </div>
            </div>
            <div class="order-1 lg:order-2">
                <p class="text-sm font-semibold uppercase tracking-wider text-brand-600">Telepsychiatry</p>
                <h2 class="mt-3 text-3xl font-medium sm:text-4xl">Expert care, wherever you are</h2>
                <p class="mt-5 text-lg leading-relaxed text-slate-600">
                    Can’t make it to the clinic? Meet your psychiatrist or psychologist by secure video. It’s ideal for follow-up
                    reviews, ongoing therapy and anyone who lives far away or values extra privacy.
                </p>
                <div class="mt-8 flex flex-wrap gap-3">
                    <a href="{{ route('appointments.create', ['mode' => 'telepsychiatry']) }}" class="btn-primary">
                        Request a video consultation <x-icon name="arrow-right" class="size-4" />
                    </a>
                    @if (config('psychoafia.telepsychiatry.show_page'))
                        <a href="{{ route('telepsychiatry') }}" class="btn-secondary">How it works</a>
                    @endif
                </div>
            </div>
        </div>
    </section>

    {{-- TEAM --}}
    @if ($doctors->isNotEmpty())
        <section class="py-14 lg:py-16">
            <div class="container-site">
                <div class="flex flex-col justify-between gap-6 md:flex-row md:items-end">
                    <div class="max-w-2xl">
                        <p class="text-sm font-semibold uppercase tracking-wider text-brand-600">Our team</p>
                        <h2 class="mt-3 text-3xl font-medium sm:text-4xl">Meet our clinicians</h2>
                    </div>
                    <a href="{{ route('team.index') }}" class="btn-ghost -ml-5 md:ml-0">Full team <x-icon name="arrow-right" class="size-4" /></a>
                </div>
                <div class="mt-8 grid gap-5 sm:grid-cols-2 lg:grid-cols-4">
                    @foreach ($doctors as $doctor)
                        @include('team.partials.card', ['doctor' => $doctor])
                    @endforeach
                </div>
            </div>
        </section>
    @endif

    {{-- FAQ --}}
    <section class="bg-white py-14 lg:py-16">
        <div class="container-site grid gap-12 lg:grid-cols-[1fr_1.6fr]">
            <div>
                <p class="text-sm font-semibold uppercase tracking-wider text-brand-600">Questions</p>
                <h2 class="mt-3 text-3xl font-medium sm:text-4xl">Frequently asked</h2>
                <p class="mt-4 text-slate-600">Can’t find your answer? <a href="{{ route('contact') }}" class="font-semibold text-brand-700 underline underline-offset-4">Get in touch</a>.</p>
            </div>
            <div class="divide-y divide-slate-200 border-y border-slate-200">
                @foreach ([
                    ['Is everything I share confidential?', 'Yes. Your information is shared only with the clinicians involved in your care, unless you give written consent or the law requires us to act to keep you or someone else safe. We will always explain this to you.'],
                    ['Do I need a referral?', 'No. You can book directly. If you have a referral letter from a doctor, please bring it or send it to us before your appointment.'],
                    ['What happens at the first appointment?', 'Your clinician will talk with you about what you are experiencing, your history and your goals, then agree a plan with you. A first assessment usually takes about an hour.'],
                    ['What do I need for a telepsychiatry session?', 'A smartphone or computer with a camera, a stable internet connection and a private, quiet space. We send you a secure link before your appointment.'],
                    ['Is this service for emergencies?', 'No. If you or someone else is in immediate danger, call 999 or 112, or Kenya Red Cross on 1199 (toll-free, 24/7), or go to the nearest hospital emergency department.'],
                ] as [$q, $a])
                    <details class="group py-5">
                        <summary class="flex cursor-pointer list-none items-center justify-between gap-4 text-lg font-medium text-slate-900">
                            {{ $q }}
                            <x-icon name="plus" class="size-5 shrink-0 text-brand-600 transition group-open:rotate-45" />
                        </summary>
                        <p class="mt-3 leading-relaxed text-slate-600">{{ $a }}</p>
                    </details>
                @endforeach
            </div>
        </div>
    </section>

    @include('partials.cta')
@endsection
