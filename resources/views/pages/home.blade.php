@extends('layouts.app')

@section('content')
    @php
        $heroImage = config('psychoafia.home.hero_image')
            ? \Illuminate\Support\Facades\Storage::disk('public')->url(config('psychoafia.home.hero_image'))
            : (file_exists(public_path('images/hero.jpg')) ? asset('images/hero.jpg') : null);
        $screeningOn = config('psychoafia.screening.enabled') && config('psychoafia.screening.public', true);
    @endphp

    {{-- HERO --}}
    <section class="pt-4 pb-10 lg:pb-14">
        <div class="container-site">
            <div class="grid overflow-hidden rounded-[2rem] bg-brand-50 lg:grid-cols-2">
                <div class="flex flex-col justify-center px-7 py-12 sm:px-12 lg:py-20 lg:pl-20 lg:pr-12">
                    @if (config('psychoafia.home.hero_eyebrow'))
                        <p class="text-sm font-bold uppercase tracking-[0.12em] text-brand-700">{{ config('psychoafia.home.hero_eyebrow') }}</p>
                    @endif
                    <h1 class="mt-5 text-[2.6rem] leading-[1.06] sm:text-6xl lg:text-[4.1rem]">
                        {{ config('psychoafia.home.hero_title') }}
                        @if (config('psychoafia.home.hero_highlight'))<span class="text-brand-600">{{ config('psychoafia.home.hero_highlight') }}</span>@endif
                    </h1>
                    @if (config('psychoafia.home.hero_text'))
                        <p class="mt-6 max-w-xl text-lg leading-relaxed text-slate-600 sm:text-xl">{{ config('psychoafia.home.hero_text') }}</p>
                    @endif
                    <div class="mt-9 flex flex-wrap gap-3">
                        @if ($screeningOn)
                            <a href="{{ route('screening.public') }}" class="btn-primary rounded-xl px-7 py-3.5 text-lg">Free screening</a>
                            <a href="{{ route('appointments.create') }}" class="btn rounded-xl border border-slate-200 bg-white px-7 py-3.5 text-lg text-brand-950 hover:bg-slate-50">Book a visit</a>
                        @else
                            <a href="{{ route('appointments.create') }}" class="btn-primary rounded-xl px-7 py-3.5 text-lg">Book a visit</a>
                            <a href="{{ route('team.index') }}" class="btn rounded-xl border border-slate-200 bg-white px-7 py-3.5 text-lg text-brand-950 hover:bg-slate-50">Find a clinician</a>
                        @endif
                    </div>
                </div>
                <div class="relative min-h-72 lg:min-h-[34rem]">
                    @if ($heroImage)
                        <div class="absolute inset-0 overflow-hidden">
                            <img src="{{ $heroImage }}" alt="A clinician listening to a client in a calm consultation room" class="hero-drift absolute inset-0 size-full object-cover" fetchpriority="high" data-hero-photo>
                        </div>
                        @if (config('psychoafia.home.hero_view', true))
                            <div class="absolute bottom-6 right-6 flex items-center rounded-full bg-brand-950/85 text-sm font-semibold text-white shadow-lg backdrop-blur">
                                <button type="button" class="flex items-center gap-2 rounded-l-full py-2.5 pl-5 pr-4 hover:bg-white/10" data-room-open>
                                    <x-icon name="expand" class="size-4" /> 4D view
                                </button>
                                <span class="h-5 w-px bg-white/25"></span>
                                <button type="button" class="rounded-r-full py-2.5 pl-3.5 pr-4 hover:bg-white/10" data-hero-pause aria-label="Pause the moving photo">
                                    <x-icon name="pause" class="size-4" data-icon-pause /><x-icon name="play" class="hidden size-4" data-icon-play />
                                </button>
                            </div>
                        @endif
                    @else
                        <div class="absolute inset-0 bg-gradient-to-br from-brand-200 via-brand-100 to-sand-100">
                            <svg class="absolute inset-0 size-full" viewBox="0 0 600 560" preserveAspectRatio="xMidYMid slice" aria-hidden="true">
                                <circle cx="460" cy="120" r="90" fill="#fff" opacity=".45"/>
                                <path d="M0 420 C 140 360, 260 470, 600 380 L600 560 L0 560Z" fill="#10664f" opacity=".18"/>
                                <g transform="translate(300 300)">
                                    <circle r="120" fill="#fff" opacity=".6"/>
                                    <path d="M-40 -10 C -40 -60, 40 -60, 40 -10 C 40 40, 0 60, 0 80 C 0 60, -40 40, -40 -10Z" fill="#16745b" opacity=".85"/>
                                </g>
                            </svg>
                            <p class="absolute bottom-6 left-6 rounded-xl bg-white/80 px-3 py-2 text-xs text-slate-600">Add a hero photo in Settings → Website content</p>
                        </div>
                    @endif
                </div>
            </div>
        </div>
    </section>

    {{-- FREE SERVICES --}}
    <section class="pb-12 lg:pb-16" id="free">
        <div class="container-site">
            <div class="flex items-end justify-between gap-4">
                <h2 class="text-3xl sm:text-[2.6rem]">Free Services</h2>
                @if ($screeningOn)<a href="{{ route('screening.public') }}" class="inline-flex shrink-0 items-center gap-1.5 font-semibold text-brand-700 hover:underline">All screening tools <x-icon name="arrow-right" class="size-4" /></a>@endif
            </div>
            <div class="mt-7 grid gap-5 md:grid-cols-3">
                @foreach (array_values(array_filter([
                    $screeningOn ? ['Mental health screening', 'Explore mood, anxiety and more', route('screening.public'), 'bg-[#e6f5ee]', 'screening'] : null,
                    ['One minute pause', 'A calming breathing timer', route('pause'), 'bg-[#efedfb]', 'pause'],
                    ['Message a clinician', 'Ask about services and availability', route('contact'), 'bg-[#fdf1e4]', 'message'],
                ])) as [$title, $sub, $href, $bg, $art])
                    <a href="{{ $href }}" class="group flex items-center gap-5 rounded-[1.4rem] {{ $bg }} p-6 transition hover:-translate-y-0.5 hover:shadow-lg hover:shadow-slate-900/5 sm:p-8">
                        <span class="shrink-0">@include('pages.partials.free-art', ['art' => $art])</span>
                        <span class="min-w-0 flex-1">
                            <span class="block text-xl font-bold tracking-tight text-brand-950">{{ $title }}</span>
                            <span class="mt-1 block text-slate-600">{{ $sub }}</span>
                        </span>
                        <x-icon name="chevron-right" class="size-5 shrink-0 text-brand-950 transition group-hover:translate-x-1" />
                    </a>
                @endforeach
            </div>
        </div>
    </section>

    {{-- HOW IT WORKS --}}
    <section class="scroll-mt-28 pb-12 lg:pb-16" id="how-it-works">
        <div class="container-site">
            <h2 class="text-3xl sm:text-[2.6rem]">How It Works</h2>
            <p class="mt-3 text-lg text-slate-600">You can browse without an account. A patient profile keeps your appointments, results and plans together.</p>
            <ol class="mt-7 grid rounded-[1.6rem] border border-slate-200 bg-white md:grid-cols-3">
                @foreach ([
                    ['Choose a clinician', 'Compare profiles, practice locations and fees for the service you need – or let us match you.'],
                    ['Choose how to meet', 'Pick an online visit or an in-person visit at a clinic near you, then choose a date and session.'],
                    ['Confirm your visit', 'Check the format, location and fee before you send your request. We confirm by SMS and email.'],
                ] as $i => [$title, $text])
                    <li class="p-7 sm:p-10 {{ $i > 0 ? 'border-t border-slate-200 md:border-l md:border-t-0' : '' }}">
                        <span class="grid size-11 place-items-center rounded-full bg-brand-100 font-semibold text-brand-800">{{ $i + 1 }}</span>
                        <h3 class="mt-6 text-xl text-brand-950">{{ $title }}</h3>
                        <p class="mt-3 text-lg leading-relaxed text-slate-600">{{ $text }}</p>
                    </li>
                @endforeach
            </ol>
        </div>
    </section>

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

    {{-- ABOUT --}}
    @php
        $aboutImage = config('psychoafia.home.about_image')
            ? \Illuminate\Support\Facades\Storage::disk('public')->url(config('psychoafia.home.about_image'))
            : (file_exists(public_path('images/about.png')) ? asset('images/about.png') : null);
    @endphp
    <section class="pb-12 lg:pb-16">
        <div class="container-site">
            <div class="grid items-center gap-8 overflow-hidden rounded-[2rem] bg-brand-50 p-7 sm:p-12 lg:grid-cols-[1.1fr_1fr]">
                <div>
                    <h2 class="text-3xl sm:text-[2.6rem]">About {{ config('psychoafia.name') }}</h2>
                    <p class="mt-4 max-w-xl text-xl leading-relaxed text-slate-600">{{ config('psychoafia.name') }} helps you find mental health professionals in Kenya – and get care in person or online.</p>
                    <div class="mt-8 space-y-6">
                        @foreach ([
                            ['heart', 'Who provides care', 'Choose a psychiatrist, a clinical or counselling psychologist, a counsellor or a psychiatric clinical officer.'],
                            ['calendar', 'Your choices', 'Compare fees and locations. Meet online or in person. Your records stay private and you decide who sees them.'],
                        ] as [$icon, $title, $text])
                            <div class="flex gap-4">
                                <span class="grid size-12 shrink-0 place-items-center rounded-2xl bg-white text-brand-700 shadow-sm"><x-icon :name="$icon" class="size-5" /></span>
                                <div>
                                    <h3 class="text-xl text-brand-950">{{ $title }}</h3>
                                    <p class="mt-1.5 max-w-lg text-lg leading-relaxed text-slate-600">{{ $text }}</p>
                                </div>
                            </div>
                        @endforeach
                    </div>
                    <a href="{{ route('team.index') }}" class="btn-primary mt-8 rounded-xl px-6 py-3.5 text-base"><x-icon name="users" class="size-5" /> Find a clinician</a>
                </div>
                <div class="relative">
                    @if ($aboutImage)
                        <img src="{{ $aboutImage }}" alt="A patient in an online consultation with a clinician" loading="lazy" class="mx-auto max-h-[26rem] w-full object-contain">
                    @else
                        @include('pages.partials.about-art')
                    @endif
                </div>
            </div>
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

    {{-- ================= SUGGESTIONS & COMPLAINTS ================= --}}
    <section class="border-t border-slate-200/70 bg-slate-50/70 py-16 lg:py-24" id="feedback">
        <div class="container-site">
            @include('pages.partials.feedback-form')
        </div>
    </section>

    @include('partials.cta')
    @if ($heroImage && config('psychoafia.home.hero_view', true))
        @include('pages.partials.room-view', ['image' => $heroImage, 'title' => config('psychoafia.home.hero_view_title') ?: 'Counselling room'])
    @endif
@endsection
