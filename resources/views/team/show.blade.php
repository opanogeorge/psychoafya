@extends('layouts.app')

@php $profile = $doctor->doctorProfile; @endphp
@section('title', $doctor->display_name)
@section('description', $doctor->display_name.' – '.$profile->specialty.' at '.config('psychoafia.name').'.')

@section('content')
    <section class="border-b border-slate-200/70 bg-gradient-to-br from-brand-50 via-sand-50 to-white">
        <div class="container-site py-14">
            <a href="{{ route('team.index') }}" class="text-sm font-medium text-brand-700 hover:underline">&larr; Our team</a>
            <div class="mt-8 grid items-center gap-10 md:grid-cols-[18rem_1fr]">
                <div class="aspect-square overflow-hidden rounded-[2rem] bg-gradient-to-br from-brand-100 to-brand-200 shadow-xl shadow-brand-900/10">
                    @if ($doctor->avatar_url)
                        <img src="{{ $doctor->avatar_url }}" alt="{{ $doctor->display_name }}" class="size-full object-cover">
                    @else
                        <div class="grid size-full place-items-center font-serif text-7xl text-brand-700/70">{{ $doctor->initials }}</div>
                    @endif
                </div>
                <div>
                    <h1 class="text-4xl font-medium tracking-tight sm:text-5xl">{{ $doctor->display_name }}</h1>
                    <p class="mt-2 text-lg font-medium text-brand-700">{{ $profile->specialty }}</p>
                    @if ($profile->qualifications)
                        <p class="mt-1 text-slate-600">{{ $profile->qualifications }}</p>
                    @endif
                    <div class="mt-5 flex flex-wrap gap-2 text-sm">
                        @if ($profile->years_experience)
                            <span class="rounded-full bg-white px-3 py-1 text-slate-700 ring-1 ring-slate-200">{{ $profile->years_experience }}+ years’ experience</span>
                        @endif
                        @if ($profile->languages)
                            <span class="rounded-full bg-white px-3 py-1 text-slate-700 ring-1 ring-slate-200">Speaks {{ $profile->languages }}</span>
                        @endif
                        @if ($profile->offers_telehealth)
                            <span class="inline-flex items-center gap-1.5 rounded-full bg-brand-50 px-3 py-1 text-brand-700"><x-icon name="video" class="size-3.5" /> Video consultations</span>
                        @endif
                        @if ($profile->registration_number)
                            <span class="rounded-full bg-white px-3 py-1 text-slate-500 ring-1 ring-slate-200">Reg. {{ $profile->registration_number }}</span>
                        @endif
                    </div>
                    @if ($doctor->isBookable())
                        <a href="{{ route('appointments.create', ['doctor' => $doctor->id]) }}" class="btn-primary mt-8 px-6 py-3.5 text-base">
                            Book with {{ $doctor->display_name }} <x-icon name="arrow-right" class="size-4" />
                        </a>
                    @else
                        <div class="mt-8 max-w-md rounded-2xl bg-slate-100 p-4 text-sm text-slate-600">
                            <p class="font-semibold text-slate-800">Not taking bookings at the moment</p>
                            <p class="mt-1">You can still <a href="{{ route('appointments.create') }}" class="font-semibold text-brand-700 underline">book with another clinician</a> – choose “Any available clinician”.</p>
                        </div>
                    @endif
                </div>
            </div>
        </div>
    </section>

    <section class="py-16">
        <div class="container-site grid gap-12 lg:grid-cols-[1.6fr_1fr]">
            <div class="prose-site text-lg text-slate-700">
                <h2 class="mb-5 text-2xl font-medium">About</h2>
                @foreach (preg_split("/\R{2,}/", (string) $profile->bio) as $paragraph)
                    @if (trim($paragraph) !== '')
                        <p>{!! nl2br(e(trim($paragraph))) !!}</p>
                    @endif
                @endforeach
                @if (blank($profile->bio))
                    <p class="text-slate-500">A full profile is coming soon.</p>
                @endif
            </div>

            @if ($doctor->services->where('is_active', true)->isNotEmpty())
                <aside class="card self-start p-7">
                    <h2 class="font-sans text-base font-semibold text-slate-900">Services</h2>
                    <ul class="mt-4 space-y-2">
                        @foreach ($doctor->services->where('is_active', true) as $service)
                            <li>
                                @php $fee = $service->chargeAtBooking($doctor->id); $fmt = $service->pivot->visit_format ?? 'both'; @endphp
                                <a href="{{ $doctor->isBookable() ? route('appointments.create', ['service' => $service->slug, 'doctor' => $doctor->id]) : route('appointments.create', ['service' => $service->slug]) }}" class="flex items-center gap-3 rounded-lg p-2 text-slate-700 hover:bg-brand-50 hover:text-brand-800">
                                    <x-icon :name="$service->icon" class="size-5 shrink-0 text-brand-600" />
                                    <span class="min-w-0 flex-1">{{ $service->name }}<span class="block text-xs text-slate-500">{{ \App\Services\DoctorFees::FORMATS[$fmt] ?? '' }}</span></span>
                                    <span class="shrink-0 text-sm font-semibold text-slate-900">{{ $service->payment_exempt ? 'Free' : ($fee ? 'KSh '.number_format($fee) : '') }}</span>
                                </a>
                            </li>
                        @endforeach
                    </ul>
                    @if ($availText = \App\Services\DoctorAvailability::summary(\App\Services\DoctorAvailability::for($doctor->id)))
                        <p class="mt-4 flex items-start gap-2 rounded-lg bg-slate-50 p-3 text-xs text-slate-600"><x-icon name="clock" class="mt-0.5 size-3.5 shrink-0" /> {{ $availText }}</p>
                    @endif
                    @if ($doctor->isBookable())
                        <a href="{{ route('appointments.create', ['doctor' => $doctor->id]) }}" class="btn-primary mt-4 w-full">Book with {{ $doctor->display_name }}</a>
                    @else
                        <p class="mt-4 rounded-lg bg-slate-50 p-3 text-center text-xs text-slate-500">Not taking bookings at the moment.</p>
                    @endif
                </aside>
            @endif
        </div>
    </section>
@endsection
