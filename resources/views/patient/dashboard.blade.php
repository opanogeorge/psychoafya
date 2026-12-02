@extends('layouts.portal')

@section('title', 'Dashboard')

@section('actions')
    <a href="{{ route('appointments.create') }}" class="btn-primary btn-sm"><x-icon name="plus" class="size-4" /> Book appointment</a>
@endsection

@section('content')
    <div class="max-w-5xl space-y-6">
        <div class="rounded-2xl bg-gradient-to-br from-brand-700 to-brand-800 p-7 text-white sm:p-8">
            <p class="text-sm text-brand-200">{{ now()->format('l, j F') }}</p>
            <h2 class="mt-1 text-3xl font-medium text-white">Hello, {{ \Illuminate\Support\Str::before($user->name, ' ') ?: $user->name }}</h2>
            <p class="mt-2 max-w-xl text-brand-100">Here you can request appointments, see when they're confirmed and keep your details up to date.</p>
            <div class="mt-5 flex flex-wrap gap-2">
                <a href="{{ route('appointments.create') }}" class="btn bg-white text-brand-800 hover:bg-brand-50"><x-icon name="map-pin" class="size-4" /> Book in person</a>
                @if (config('psychoafia.telepsychiatry.enabled'))
                    <a href="{{ route('appointments.create', ['mode' => 'telepsychiatry']) }}" class="btn border border-white/30 text-white hover:bg-white/10"><x-icon name="video" class="size-4" /> Request a video consultation</a>
                @endif
            </div>
        </div>

        @if ($profileIncomplete)
            <div class="flex flex-wrap items-center justify-between gap-4 rounded-2xl border border-amber-200 bg-amber-50 p-5 text-sm text-amber-900">
                <p><strong>Complete your profile.</strong> Adding your date of birth and an emergency contact helps us care for you safely.</p>
                <a href="{{ route('profile.edit') }}" class="btn-secondary btn-sm">Update profile</a>
            </div>
        @endif

        @if (config('psychoafia.screening.enabled'))
            <div class="grid gap-4 sm:grid-cols-2">
                @if (\App\Support\ScreeningTools::enabledIn('assessment'))
                    <a href="{{ route('patient.assessment.index') }}" class="card group flex items-center gap-4 p-5 transition hover:border-brand-300 hover:shadow-md">
                        <span class="grid size-12 shrink-0 place-items-center rounded-xl bg-violet-50 text-violet-700"><x-icon name="sparkles" class="size-6" /></span>
                        <span class="flex-1">
                            <span class="block font-medium text-slate-900">Self-assessment</span>
                            <span class="block text-sm text-slate-500">A 3-minute wellness check-in with a personal summary.</span>
                        </span>
                        <x-icon name="arrow-right" class="size-4 text-slate-400 transition group-hover:translate-x-1" />
                    </a>
                @endif
                @if (\App\Support\ScreeningTools::enabledIn('screening'))
                    <a href="{{ route('patient.screening.index') }}" class="card group flex items-center gap-4 p-5 transition hover:border-brand-300 hover:shadow-md">
                        <span class="grid size-12 shrink-0 place-items-center rounded-xl bg-brand-50 text-brand-700"><x-icon name="activity" class="size-6" /></span>
                        <span class="flex-1">
                            <span class="block font-medium text-slate-900">Screening</span>
                            <span class="block text-sm text-slate-500">Screen yourself for low mood, anxiety and wellbeing.</span>
                        </span>
                        <x-icon name="arrow-right" class="size-4 text-slate-400 transition group-hover:translate-x-1" />
                    </a>
                @endif
            </div>
        @endif

        <section class="card">
            <div class="flex items-center justify-between border-b border-slate-100 px-6 py-4">
                <h2 class="font-sans text-base font-semibold text-slate-900">Upcoming appointments</h2>
                <a href="{{ route('patient.appointments.index') }}" class="text-sm font-medium text-brand-700 hover:underline">View all</a>
            </div>
            @forelse ($upcoming as $a)
                @include('patient.partials.appointment-row', ['a' => $a])
            @empty
                <div class="px-6 py-12 text-center">
                    <span class="mx-auto grid size-12 place-items-center rounded-full bg-brand-50 text-brand-600"><x-icon name="calendar" /></span>
                    <p class="mt-4 text-slate-600">You have no upcoming appointments.</p>
                    <a href="{{ route('appointments.create') }}" class="btn-primary btn-sm mt-4">Book an appointment</a>
                </div>
            @endforelse
        </section>

        @if ($past->isNotEmpty())
            <section class="card">
                <div class="border-b border-slate-100 px-6 py-4">
                    <h2 class="font-sans text-base font-semibold text-slate-900">Recent history</h2>
                </div>
                @foreach ($past as $a)
                    @include('patient.partials.appointment-row', ['a' => $a])
                @endforeach
            </section>
        @endif

        <div class="rounded-2xl border border-slate-200 bg-white p-5 text-sm text-slate-600">
            <p class="flex items-center gap-2 font-semibold text-slate-900"><x-icon name="alert" class="size-4 text-amber-600" /> Need urgent help?</p>
            <p class="mt-1">Don't wait for your appointment if you feel unsafe. Call
                @foreach (config('psychoafia.crisis_lines') as $line)
                    <a href="tel:{{ $line['tel'] }}" class="font-semibold text-slate-900 underline">{{ $line['number'] }}</a> ({{ $line['name'] }}){{ $loop->last ? '.' : ',' }}
                @endforeach
            </p>
        </div>
    </div>
@endsection
