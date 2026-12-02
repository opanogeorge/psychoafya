@extends('layouts.portal')

@section('title', 'Dashboard')

@section('content')
    @if (! $doctor->doctorProfile?->is_public)
        <div class="mb-6 flex flex-wrap items-center justify-between gap-4 rounded-2xl border border-sky-200 bg-sky-50 p-5 text-sm text-sky-900">
            <p>Your profile isn’t on the website yet. Complete your bio and photo, and the clinic will publish it on the Our Team page.</p>
            <a href="{{ route('profile.edit') }}" class="btn-secondary btn-sm">Edit profile</a>
        </div>
    @endif

    <div class="grid gap-4 sm:grid-cols-2 xl:grid-cols-4">
        @foreach ([
            ['Today', $stats['today'], 'clock', route('doctor.appointments.index', ['when' => 'today']), 'text-brand-700 bg-brand-50'],
            ['Awaiting confirmation', $stats['pending'], 'calendar', route('doctor.appointments.index', ['status' => 'pending']), 'text-amber-600 bg-amber-50'],
            ['Upcoming confirmed', $stats['upcoming'], 'clipboard-check', route('doctor.appointments.index', ['when' => 'upcoming']), 'text-sky-700 bg-sky-50'],
            ['Completed', $stats['completed'], 'check', route('doctor.appointments.index', ['status' => 'completed']), 'text-slate-600 bg-slate-100'],
        ] as [$label, $value, $icon, $href, $tone])
            <a href="{{ $href }}" class="card flex items-center gap-4 p-5 transition hover:shadow-md">
                <span class="grid size-12 place-items-center rounded-xl {{ $tone }}"><x-icon :name="$icon" class="size-6" /></span>
                <span>
                    <span class="block text-2xl font-semibold text-slate-900">{{ $value }}</span>
                    <span class="block text-sm text-slate-500">{{ $label }}</span>
                </span>
            </a>
        @endforeach
    </div>

    {{-- My workload: patients clerked and seen --}}
    <section class="card mt-6 overflow-hidden">
        <div class="border-b border-slate-100 px-6 py-4">
            <h2 class="font-sans text-base font-semibold text-slate-900">My workload</h2>
            <p class="text-xs text-slate-500">Clerked = clinical notes taken · Seen = marked Completed</p>
        </div>
        <div class="grid divide-y divide-slate-100 sm:grid-cols-3 sm:divide-x sm:divide-y-0">
            @foreach (['today' => 'Today', 'week' => 'This week', 'month' => 'This month'] as $key => $label)
                <div class="p-5">
                    <p class="text-xs font-semibold uppercase tracking-wider text-slate-500">{{ $label }}</p>
                    <div class="mt-2 flex items-end gap-6">
                        <div><span class="block text-2xl font-semibold text-slate-900">{{ $workload[$key]['clerked'] }}</span><span class="text-xs text-slate-500">clerked</span></div>
                        <div><span class="block text-2xl font-semibold text-brand-700">{{ $workload[$key]['seen'] }}</span><span class="text-xs text-slate-500">seen</span></div>
                        <div><span class="block text-2xl font-semibold text-slate-400">{{ $workload[$key]['assigned'] }}</span><span class="text-xs text-slate-500">booked</span></div>
                    </div>
                </div>
            @endforeach
        </div>
    </section>

    @if ($mySessions->isNotEmpty())
        <section class="card mt-6 p-5">
            <h2 class="font-sans text-sm font-semibold uppercase tracking-wider text-slate-500">My clinic sessions</h2>
            <div class="mt-3 flex flex-wrap gap-2">
                @foreach ($mySessions as $ms)
                    <span class="rounded-xl border border-slate-200 bg-white px-3 py-2 text-sm"><strong class="text-slate-900">{{ $ms->name }}</strong> <span class="text-slate-500">· {{ $ms->hours }} · {{ $ms->days_label }}</span></span>
                @endforeach
            </div>
        </section>
    @endif

    <div class="mt-8 grid gap-6 xl:grid-cols-2">
        <section class="card xl:col-span-2">
            <div class="border-b border-slate-100 px-6 py-4">
                <h2 class="font-sans text-base font-semibold text-slate-900">Today’s schedule · {{ now()->format('l j F') }}</h2>
            </div>
            <ul class="divide-y divide-slate-100">
                @forelse ($today as $a)
                    <li>
                        <a href="{{ route('doctor.appointments.show', $a) }}" class="flex items-center gap-5 px-6 py-4 hover:bg-slate-50">
                            <span class="w-20 shrink-0 font-semibold text-brand-800">{{ $a->confirmed_for->format('g:i a') }}</span>
                            <span class="min-w-0 flex-1">
                                <span class="block font-medium text-slate-900">{{ $a->full_name }} <x-express-badge :appointment="$a" /> <x-triage-badge :appointment="$a" /></span>
                                <span class="block text-sm text-slate-500">{{ $a->service?->name ?? 'Consultation' }}{{ $a->is_first_visit ? ' · New patient' : '' }}</span>
                            </span>
                            <span @class(['inline-flex items-center gap-1.5 rounded-full px-2.5 py-1 text-xs font-medium', 'bg-sky-50 text-sky-700' => $a->mode === 'telepsychiatry', 'bg-slate-100 text-slate-700' => $a->mode !== 'telepsychiatry'])>
                                <x-icon :name="$a->mode === 'telepsychiatry' ? 'video' : 'map-pin'" class="size-3.5" /> {{ $a->mode === 'telepsychiatry' ? 'Video' : 'In person' }}
                            </span>
                        </a>
                        @if ($a->isRemote() && $a->hasMeeting())
                            <div class="-mt-2 flex gap-2 px-6 pb-4 pl-[7.25rem]">
                                <a href="{{ $a->meeting_provider === 'zoom' ? route('doctor.appointments.start', $a) : $a->meeting_join_url }}" target="_blank" rel="noopener" class="btn-primary btn-sm"><x-icon name="video" class="size-4" /> Start video session</a>
                            </div>
                        @elseif ($a->isRemote())
                            <p class="-mt-2 px-6 pb-4 pl-[7.25rem] text-xs text-amber-700">No video link yet – open the appointment to add one.</p>
                        @endif
                    </li>
                @empty
                    <li class="px-6 py-10 text-center text-sm text-slate-500">No confirmed appointments today.</li>
                @endforelse
            </ul>
        </section>

        <section class="card">
            <div class="flex items-center justify-between border-b border-slate-100 px-6 py-4">
                <h2 class="font-sans text-base font-semibold text-slate-900">My requests to confirm</h2>
                <a href="{{ route('doctor.appointments.index', ['status' => 'pending']) }}" class="text-sm font-medium text-brand-700 hover:underline">View all</a>
            </div>
            <ul class="divide-y divide-slate-100">
                @forelse ($pending as $a)
                    <li>
                        <a href="{{ route('doctor.appointments.show', $a) }}" class="flex items-center justify-between gap-4 px-6 py-4 hover:bg-slate-50">
                            <span>
                                <span class="block font-medium text-slate-900">{{ $a->full_name }} <x-express-badge :appointment="$a" /> <x-triage-badge :appointment="$a" /></span>
                                <span class="block text-sm text-slate-500">{{ $a->service?->name ?? 'Consultation' }}</span>
                            </span>
                            <span class="text-right text-sm">
                                <span class="block font-medium text-slate-700">{{ $a->preferred_date->format('D j M') }}</span>
                                <span class="block text-slate-500">{{ $a->session_name }}</span>
                            </span>
                        </a>
                    </li>
                @empty
                    <li class="px-6 py-10 text-center text-sm text-slate-500">Nothing waiting for you.</li>
                @endforelse
            </ul>
        </section>

        <section class="card">
            <div class="border-b border-slate-100 px-6 py-4">
                <h2 class="font-sans text-base font-semibold text-slate-900">Open requests for your services</h2>
                <p class="text-xs text-slate-500">Not yet assigned to anyone. Take one to look after it.</p>
            </div>
            <ul class="divide-y divide-slate-100">
                @forelse ($open as $a)
                    <li class="flex items-center justify-between gap-4 px-6 py-4">
                        <a href="{{ route('doctor.appointments.show', $a) }}" class="min-w-0 hover:underline">
                            <span class="block truncate font-medium text-slate-900">{{ $a->service?->name }} <x-express-badge :appointment="$a" /> <x-triage-badge :appointment="$a" /></span>
                            <span class="block text-sm text-slate-500">{{ $a->preferred_date->format('D j M') }} · {{ $a->mode === 'telepsychiatry' ? 'Video' : 'In person' }}</span>
                        </a>
                        <form method="POST" action="{{ route('doctor.appointments.claim', $a) }}">
                            @csrf
                            <button class="btn-secondary btn-sm">Take</button>
                        </form>
                    </li>
                @empty
                    <li class="px-6 py-10 text-center text-sm text-slate-500">
                        @if ($doctor->services->isEmpty())
                            Add the services you provide in <a href="{{ route('profile.edit') }}" class="font-medium text-brand-700 underline">your profile</a> to see open requests.
                        @else
                            No open requests right now.
                        @endif
                    </li>
                @endforelse
            </ul>
        </section>
    </div>
@endsection
