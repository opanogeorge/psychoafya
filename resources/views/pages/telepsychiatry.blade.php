@extends('layouts.app')

@section('title', 'Telepsychiatry – video consultations')
@section('description', config('psychoafia.telepsychiatry.page_intro'))

@section('content')
    @php
        $t = config('psychoafia.telepsychiatry');
        $requirements = collect(preg_split('/\R/', (string) $t['requirements']))->map(fn ($r) => trim($r))->filter();
        $bookUrl = route('appointments.create', ['mode' => 'telepsychiatry']);
    @endphp

    {{-- Hero --}}
    <section class="relative overflow-hidden bg-gradient-to-br from-sky-50 via-brand-50 to-white">
        <div class="pointer-events-none absolute -right-32 -top-32 size-[30rem] rounded-full bg-sky-100/70 blur-3xl"></div>
        <div class="container-site relative grid items-center gap-12 py-16 lg:grid-cols-[1.1fr_1fr] lg:py-16">
            <div>
                <span class="eyebrow"><x-icon name="video" class="size-4" /> Remote care</span>
                <h1 class="mt-6 text-4xl font-medium leading-tight tracking-tight sm:text-5xl">{{ $t['page_title'] }}</h1>
                @if ($t['page_intro'])
                    <p class="mt-6 max-w-xl text-lg leading-relaxed text-slate-600">{{ $t['page_intro'] }}</p>
                @endif
                <div class="mt-9 flex flex-wrap gap-3">
                    @if ($t['enabled'])
                        <a href="{{ $bookUrl }}" class="btn-primary px-6 py-3.5 text-base">Request a video consultation <x-icon name="arrow-right" class="size-4" /></a>
                    @endif
                    <a href="#services" class="btn-secondary px-6 py-3.5 text-base">Services available remotely</a>
                </div>
                @unless ($t['enabled'])
                    <p class="mt-5 rounded-xl bg-amber-50 p-4 text-sm text-amber-900">Video consultations are paused at the moment. Please call {{ config('psychoafia.contact.phone') }} to book.</p>
                @endunless
            </div>

            {{-- Illustration: video call card --}}
            <div class="relative">
                <div class="rounded-[2rem] bg-gradient-to-br from-brand-700 to-brand-900 p-6 shadow-2xl shadow-brand-900/20 sm:p-8">
                    <div class="grid grid-cols-3 gap-3">
                        <div class="col-span-2 grid aspect-video place-items-center rounded-2xl bg-gradient-to-br from-brand-100 to-brand-200">
                            <span class="grid size-16 place-items-center rounded-full bg-white/80 font-serif text-2xl text-brand-800">Dr</span>
                        </div>
                        <div class="grid aspect-square place-items-center rounded-2xl bg-gradient-to-br from-sand-100 to-sand-200">
                            <span class="grid size-10 place-items-center rounded-full bg-white/80 text-sm font-semibold text-slate-600">You</span>
                        </div>
                    </div>
                    <div class="mt-5 flex items-center justify-between rounded-2xl bg-white/10 px-4 py-3 text-sm text-white">
                        <span class="flex items-center gap-2"><span class="size-2 rounded-full bg-emerald-400"></span> Secure session</span>
                        <span class="flex items-center gap-1.5 text-brand-100"><x-icon name="lock" class="size-4" /> Private</span>
                    </div>
                </div>
            </div>
        </div>
    </section>

    {{-- How it works --}}
    <section class="py-12 lg:py-14">
        <div class="container-site">
            <div class="mx-auto max-w-2xl text-center">
                <p class="text-sm font-semibold uppercase tracking-wider text-brand-600">How it works</p>
                <h2 class="mt-3 text-3xl font-medium sm:text-4xl">From request to session in four steps</h2>
            </div>
            <ol class="mt-8 grid gap-5 md:grid-cols-2 lg:grid-cols-4">
                @foreach ([
                    ['calendar', 'Request', 'Choose “Remotely by video”, the service you need and a day that suits you.'],
                    ['phone', 'We confirm', 'Our team confirms the time with you and sends a secure video link by SMS and email.'],
                    ['video', 'Join', 'At the time, tap the link (or “Join now” in your patient portal). No special app needed on a computer.'],
                    ['clipboard-check', 'Follow-up', 'Your clinician shares your plan, prescriptions and next appointment with you.'],
                ] as $i => [$icon, $title, $text])
                    <li class="card relative p-7">
                        <span class="font-serif text-5xl text-brand-100">0{{ $i + 1 }}</span>
                        <span class="absolute right-6 top-7 grid size-11 place-items-center rounded-xl bg-brand-50 text-brand-700"><x-icon :name="$icon" /></span>
                        <h3 class="mt-3 text-xl font-medium">{{ $title }}</h3>
                        <p class="mt-2 text-sm leading-relaxed text-slate-600">{{ $text }}</p>
                    </li>
                @endforeach
            </ol>
        </div>
    </section>

    {{-- Remote services --}}
    <section id="services" class="scroll-mt-28 bg-white py-12 lg:py-14">
        <div class="container-site">
            <div class="flex flex-col justify-between gap-4 md:flex-row md:items-end">
                <div class="max-w-2xl">
                    <p class="text-sm font-semibold uppercase tracking-wider text-brand-600">Remote services</p>
                    <h2 class="mt-3 text-3xl font-medium sm:text-4xl">Services you can have by video</h2>
                </div>
            </div>

            @if ($services->isEmpty())
                <p class="mt-8 text-slate-600">Remote services will be listed here soon.</p>
            @else
                <div class="mt-10 grid gap-5 sm:grid-cols-2 lg:grid-cols-3">
                    @foreach ($services as $service)
                        <article class="card flex flex-col p-7">
                            <span class="grid size-12 place-items-center rounded-xl bg-sky-50 text-sky-700"><x-icon :name="$service->icon" class="size-6" /></span>
                            <h3 class="mt-5 text-xl font-medium">{{ $service->name }}</h3>
                            <p class="mt-2 flex-1 text-sm leading-relaxed text-slate-600">{{ $service->summary }}</p>
                            <div class="mt-4 flex flex-wrap gap-2 text-xs font-medium">
                                @if ($service->duration_minutes)
                                    <span class="rounded-full bg-slate-100 px-3 py-1 text-slate-700">About {{ $service->duration_minutes }} min</span>
                                @endif
                                @if ($service->fee_label)
                                    <span class="rounded-full bg-sand-100 px-3 py-1 text-slate-700">From {{ $service->fee_label }}</span>
                                @endif
                            </div>
                            <div class="mt-6 flex gap-2">
                                @if ($t['enabled'])
                                    <a href="{{ route('appointments.create', ['mode' => 'telepsychiatry', 'service' => $service->slug]) }}" class="btn-primary btn-sm"><x-icon name="video" class="size-4" /> Request by video</a>
                                @endif
                                <a href="{{ route('services.show', $service) }}" class="btn-ghost btn-sm">Details</a>
                            </div>
                        </article>
                    @endforeach
                </div>
            @endif
        </div>
    </section>

    {{-- What you need + safety --}}
    <section class="py-12 lg:py-14">
        <div class="container-site grid gap-6 lg:grid-cols-3">
            <div class="card p-7 lg:col-span-2">
                <h2 class="text-2xl font-medium">What you’ll need</h2>
                <ul class="mt-5 grid gap-3 sm:grid-cols-2">
                    @foreach ($requirements as $req)
                        <li class="flex gap-3 rounded-xl bg-sand-50 p-4 text-slate-700"><x-icon name="check" class="mt-0.5 size-5 shrink-0 text-brand-600" /> {{ $req }}</li>
                    @endforeach
                </ul>
                <div class="mt-6 grid gap-3 sm:grid-cols-3">
                    @foreach ([['lock', 'Private', 'Encrypted video and a waiting room, so only you and your clinician are in the session.'], ['shield-check', 'Confidential', 'Sessions aren’t recorded without your consent.'], ['clock', 'Convenient', 'No travel or waiting room, and less time off work.']] as [$icon, $title, $text])
                        <div class="rounded-xl border border-slate-200 p-4">
                            <x-icon :name="$icon" class="size-5 text-brand-600" />
                            <p class="mt-2 font-semibold text-slate-900">{{ $title }}</p>
                            <p class="mt-1 text-sm text-slate-600">{{ $text }}</p>
                        </div>
                    @endforeach
                </div>
            </div>

            <div class="rounded-2xl border border-amber-200 bg-amber-50 p-7 text-amber-950">
                <h2 class="flex items-center gap-2 font-sans text-lg font-semibold"><x-icon name="alert" class="size-5" /> When video isn’t right</h2>
                <p class="mt-3 text-sm leading-relaxed">{{ $t['not_suitable'] }}</p>
                <ul class="mt-4 space-y-2 text-sm">
                    @foreach (config('psychoafia.crisis_lines') as $line)
                        <li><a href="tel:{{ $line['tel'] }}" class="font-semibold underline">{{ $line['number'] }}</a> – {{ $line['name'] }}</li>
                    @endforeach
                </ul>
            </div>
        </div>
    </section>

    {{-- Clinicians offering video --}}
    @if ($doctors->isNotEmpty())
        <section class="bg-white py-12 lg:py-14">
            <div class="container-site">
                <h2 class="text-3xl font-medium">Clinicians offering video consultations</h2>
                <div class="mt-10 grid gap-5 sm:grid-cols-2 lg:grid-cols-4">
                    @foreach ($doctors as $doctor)
                        @include('team.partials.card', ['doctor' => $doctor])
                    @endforeach
                </div>
            </div>
        </section>
    @endif

    {{-- FAQ --}}
    <section class="py-12 lg:py-14">
        <div class="container-site grid gap-10 lg:grid-cols-[1fr_1.6fr]">
            <div>
                <h2 class="text-3xl font-medium">Questions about video consultations</h2>
                <p class="mt-3 text-slate-600">Something else? <a href="{{ route('contact') }}" class="font-semibold text-brand-700 underline">Ask us</a>.</p>
            </div>
            <div class="divide-y divide-slate-200 border-y border-slate-200">
                @foreach ([
                    ['Is a video consultation as good as coming in?', 'For most assessments, therapy sessions and follow-ups, yes. Your clinician will tell you if they think an in-person visit would be better for you.'],
                    ['Do I need to install anything?', 'On a computer you can join from your web browser. On a phone or tablet, the free Zoom app gives the best experience. Install it before your session.'],
                    ['What if the connection drops?', 'Rejoin with the same link. If that doesn’t work, your clinician will call you on the phone number you gave us.'],
                    ['Can I get a prescription?', 'Yes, where clinically appropriate. Your clinician will explain how you’ll receive it.'],
                    ['Can someone join me?', 'Yes, a family member or supporter can join if you’d like. Just let your clinician know at the start.'],
                ] as [$q, $a])
                    <details class="group py-5">
                        <summary class="flex cursor-pointer list-none items-center justify-between gap-4 text-lg font-medium text-slate-900">
                            {{ $q }} <x-icon name="plus" class="size-5 shrink-0 text-brand-600 transition group-open:rotate-45" />
                        </summary>
                        <p class="mt-3 leading-relaxed text-slate-600">{{ $a }}</p>
                    </details>
                @endforeach
            </div>
        </div>
    </section>

    @if ($t['enabled'])
        <section class="pb-4">
            <div class="container-site">
                <div class="rounded-[2rem] bg-brand-800 px-8 py-12 text-center sm:px-16">
                    <h2 class="text-3xl font-medium text-white">Ready to talk to someone, from wherever you are?</h2>
                    <a href="{{ $bookUrl }}" class="btn mt-7 bg-white px-6 py-3.5 text-base text-brand-800 hover:bg-brand-50"><x-icon name="video" class="size-4" /> Request a video consultation</a>
                </div>
            </div>
        </section>
    @endif
@endsection
