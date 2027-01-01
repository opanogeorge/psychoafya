@extends('layouts.portal')

@section('title', 'Clinician portal')

@section('content')
    @php
        $p = $doctor->doctorProfile;
        $lastName = \Illuminate\Support\Str::of($doctor->name)->trim()->explode(' ')->last();
        $greeting = now()->hour < 12 ? 'Good morning' : (now()->hour < 17 ? 'Good afternoon' : 'Good evening');
        $tones = [
            'brand' => ['bg-brand-50 text-brand-700', 'bg-brand-300', 'bg-brand-600'],
            'sky' => ['bg-sky-50 text-sky-600', 'bg-sky-200', 'bg-sky-500'],
            'violet' => ['bg-violet-50 text-violet-600', 'bg-violet-200', 'bg-violet-500'],
            'amber' => ['bg-amber-50 text-amber-600', 'bg-amber-200', 'bg-amber-500'],
        ];
        $initials = fn ($name) => \Illuminate\Support\Str::of($name)->trim()->explode(' ')->filter()->take(2)->map(fn ($w) => mb_strtoupper(mb_substr($w, 0, 1)))->implode('');
        $avatarTones = ['bg-violet-100 text-violet-700', 'bg-sky-100 text-sky-700', 'bg-amber-100 text-amber-700', 'bg-rose-100 text-rose-700', 'bg-brand-100 text-brand-800'];
        $tone = fn ($id) => $avatarTones[$id % count($avatarTones)];
        $statusPill = fn ($a) => match ($a->status) {
            'completed' => ['Seen', 'bg-slate-100 text-slate-600'],
            'confirmed' => $a->confirmed_for?->isPast() ? ['Due', 'bg-amber-50 text-amber-700'] : ['Confirmed', 'bg-brand-50 text-brand-700'],
            'pending' => ['Pending', 'bg-amber-50 text-amber-700'],
            default => [ucfirst($a->status), 'bg-slate-100 text-slate-600'],
        };
    @endphp

    <div class="mx-auto max-w-[90rem] space-y-6">
        {{-- Welcome --}}
        <div class="flex flex-wrap items-end justify-between gap-4">
            <div>
                <h2 class="text-3xl font-semibold tracking-tight text-slate-900 sm:text-[2.6rem] sm:leading-tight">Welcome back, {{ $p?->title ?: 'Dr.' }} {{ $lastName }}</h2>
                <p class="mt-1 text-slate-500">{{ $greeting }} · {{ now()->format('l, j F Y') }} · EAT</p>
            </div>
            <div class="flex flex-wrap gap-2">
                @if (config('psychoafia.queue.enabled'))
                    <form method="POST" action="{{ route('doctor.queue.next') }}">@csrf
                        <button class="btn-primary"><x-icon name="users" class="size-4" /> Call next patient</button>
                    </form>
                @endif
                <a href="{{ route('doctor.appointments.index') }}" class="{{ config('psychoafia.queue.enabled') ? 'btn-secondary' : 'btn-primary' }}"><x-icon name="calendar" class="size-4" /> My appointments</a>
            </div>
        </div>

        @if (! $p?->is_public)
            <div class="flex flex-wrap items-center justify-between gap-4 rounded-2xl border border-sky-200 bg-sky-50 px-5 py-3 text-sm text-sky-900">
                <p>Your profile isn’t on the website yet. Add your bio and photo, and the clinic will publish it under Our specialists.</p>
                <a href="{{ route('profile.edit') }}" class="btn-secondary btn-sm">Edit profile</a>
            </div>
        @endif

        {{-- Stat cards with 7-point mini charts --}}
        <div class="grid gap-4 sm:grid-cols-2 xl:grid-cols-4">
            @foreach ($stats as $key => [$label, $value, $sub, $icon, $t, $bars, $href])
                @php $max = max(1, max($bars)); @endphp
                <a href="{{ $href }}" class="group rounded-2xl border border-slate-200 bg-white p-5 transition hover:-translate-y-0.5 hover:shadow-lg hover:shadow-slate-900/5">
                    <div class="flex items-center gap-3">
                        <span class="grid size-10 place-items-center rounded-xl {{ $tones[$t][0] }}"><x-icon :name="$icon" class="size-5" /></span>
                        <span class="font-medium text-slate-700">{{ $label }}</span>
                    </div>
                    <div class="mt-4 flex items-end justify-between gap-3">
                        <div class="min-w-0">
                            <p class="truncate text-[1.9rem] font-semibold leading-none tracking-tight text-slate-900">{{ $key === 'earnings' ? 'KSh '.number_format($value) : number_format($value) }}</p>
                            <p class="mt-2 text-sm text-slate-500">{{ $sub }}</p>
                        </div>
                        <div class="flex h-11 shrink-0 items-end gap-1" aria-hidden="true">
                            @foreach ($bars as $i => $b)
                                @if ($b > 0)
                                    <span class="w-2.5 rounded-sm {{ $loop->last ? $tones[$t][2] : $tones[$t][1] }}" style="height: {{ max(18, round($b / $max * 100)) }}%"></span>
                                @else
                                    <span class="mb-0.5 size-2 rounded-full {{ $loop->last ? $tones[$t][2] : $tones[$t][1] }}"></span>
                                @endif
                            @endforeach
                        </div>
                    </div>
                </a>
            @endforeach
        </div>

        <div class="grid gap-6 xl:grid-cols-[minmax(0,1fr)_minmax(0,26rem)] 2xl:grid-cols-[minmax(0,1fr)_minmax(0,30rem)]">
            {{-- Schedule --}}
            <div class="space-y-6">
                <section class="rounded-2xl border border-slate-200 bg-white p-5 sm:p-7">
                    <div class="flex flex-wrap items-center justify-between gap-3">
                        <h3 class="font-sans text-xl font-semibold text-slate-900">{{ $day->isToday() ? 'Today’s schedule' : $day->format('l’s \s\c\h\e\d\u\l\e') }}</h3>
                        <a href="{{ route('doctor.appointments.index', ['when' => 'upcoming']) }}" class="text-sm font-semibold text-brand-700 hover:underline">Full schedule</a>
                    </div>

                    <div class="mt-5 flex items-center gap-2">
                        <a href="{{ route('doctor.dashboard', ['week' => $weekOffset - 1]) }}" class="grid size-10 place-items-center rounded-xl border border-slate-200 text-slate-600 hover:bg-slate-50" aria-label="Previous week"><x-icon name="chevron-left" class="size-4" /></a>
                        <span class="rounded-xl border border-slate-200 px-4 py-2 text-sm font-medium text-slate-800">{{ $week->first()->format('j M') }} to {{ $week->last()->format('j M Y') }}</span>
                        <a href="{{ route('doctor.dashboard', ['week' => $weekOffset + 1]) }}" class="grid size-10 place-items-center rounded-xl border border-slate-200 text-slate-600 hover:bg-slate-50" aria-label="Next week"><x-icon name="chevron-right" class="size-4" /></a>
                        @if ($weekOffset !== 0 || ! $day->isToday())
                            <a href="{{ route('doctor.dashboard') }}" class="ml-1 text-sm font-medium text-brand-700 hover:underline">Today</a>
                        @endif
                    </div>

                    <div class="mt-4 grid grid-cols-7 gap-1.5 sm:gap-2.5">
                        @foreach ($week as $d)
                            @php $sel = $d->isSameDay($day); $busy = isset($busyDays[$d->toDateString()]); @endphp
                            <a href="{{ route('doctor.dashboard', ['week' => $weekOffset, 'day' => $d->toDateString()]) }}"
                               @class(['flex flex-col items-center rounded-xl py-3 transition', 'bg-brand-700 text-white shadow-md shadow-brand-900/20' => $sel, 'bg-slate-50 text-slate-700 hover:bg-brand-50' => ! $sel])>
                                <span @class(['text-xs font-medium', 'text-brand-100' => $sel, 'text-slate-500' => ! $sel])>{{ $d->format('D') }}</span>
                                <span class="mt-1 text-lg font-semibold">{{ $d->format('j') }}</span>
                                <span @class(['mt-1 size-1.5 rounded-full', 'bg-white' => $sel && $busy, 'bg-brand-500' => ! $sel && $busy, 'bg-transparent' => ! $busy])></span>
                            </a>
                        @endforeach
                    </div>

                    <ul class="mt-5 divide-y divide-slate-100">
                        @forelse ($schedule as $a)
                            @php [$pill, $pillTone] = $statusPill($a); @endphp
                            <li class="flex flex-wrap items-center gap-x-4 gap-y-2 py-4">
                                <div class="w-20 shrink-0 border-r border-slate-200 pr-3">
                                    <p class="font-semibold text-slate-900">{{ $a->confirmed_for->format('g:i A') }}</p>
                                    <p class="text-sm text-slate-500">{{ $a->service?->duration_minutes ?? 60 }} min</p>
                                </div>
                                <a href="{{ route('doctor.appointments.show', $a) }}" class="flex min-w-0 flex-1 items-center gap-3">
                                    <span class="grid size-11 shrink-0 place-items-center rounded-full text-sm font-semibold {{ $tone($a->id) }}">{{ $initials($a->full_name) }}</span>
                                    <span class="min-w-0">
                                        <span class="block truncate font-semibold text-slate-900">{{ $a->full_name }}</span>
                                        <span class="flex items-center gap-1.5 truncate text-sm text-slate-500"><x-icon :name="$a->isRemote() ? 'video' : 'map-pin'" class="size-3.5 shrink-0 text-brand-600" /> {{ $a->service?->name }} · {{ $a->isRemote() ? 'Online' : 'In person' }}</span>
                                    </span>
                                </a>
                                @if ($a->triage_name)<span class="rounded-full px-2 py-0.5 text-xs font-medium ring-1 ring-inset {{ $a->triage_classes }}">{{ $a->triage_name }}</span>@endif
                                @if ($a->status === 'confirmed' && $a->isRemote() && $a->hasMeeting() && $a->confirmed_for->isToday())
                                    @if ($a->meeting_provider === 'zoom' && \App\Services\Zoom::roomEnabled())
                                        <a href="{{ route('doctor.appointments.room', $a) }}" class="btn-primary btn-sm"><x-icon name="video" class="size-4" /> Start</a>
                                    @else
                                        <a href="{{ $a->meeting_provider === 'zoom' ? route('doctor.appointments.start', $a) : $a->meeting_join_url }}" target="_blank" rel="noopener" class="btn-primary btn-sm"><x-icon name="video" class="size-4" /> Start</a>
                                    @endif
                                @endif
                                <span class="inline-flex items-center gap-1.5 rounded-full px-3 py-1 text-xs font-semibold {{ $pillTone }}"><span class="size-1.5 rounded-full bg-current"></span>{{ $pill }}</span>
                                <a href="{{ route('doctor.appointments.show', $a) }}" class="text-slate-400 hover:text-slate-700" aria-label="Open"><x-icon name="chevron-right" class="size-5" /></a>
                            </li>
                        @empty
                            <li class="py-10 text-center text-sm text-slate-500">No appointments {{ $day->isToday() ? 'today' : 'on '.$day->format('l j M') }}.</li>
                        @endforelse
                    </ul>
                </section>

                @if ($open->isNotEmpty())
                    <section class="rounded-2xl border border-slate-200 bg-white p-5 sm:p-7">
                        <div class="flex items-center justify-between gap-3">
                            <h3 class="font-sans text-lg font-semibold text-slate-900">Open requests for your services</h3>
                            <span class="rounded-full bg-amber-50 px-2.5 py-0.5 text-xs font-semibold text-amber-700">{{ $open->count() }} unassigned</span>
                        </div>
                        <ul class="mt-3 divide-y divide-slate-100">
                            @foreach ($open as $a)
                                <li class="flex flex-wrap items-center justify-between gap-3 py-3">
                                    <a href="{{ route('doctor.appointments.show', $a) }}" class="flex min-w-0 items-center gap-3 hover:underline">
                                        <span class="grid size-9 shrink-0 place-items-center rounded-full text-xs font-semibold {{ $tone($a->id) }}">{{ $initials($a->full_name) }}</span>
                                        <span class="min-w-0">
                                            <span class="block truncate font-medium text-slate-900">{{ $a->full_name }}</span>
                                            <span class="block truncate text-sm text-slate-500">{{ $a->service?->name }} · {{ $a->preferred_date->format('D j M') }} · {{ $a->isRemote() ? 'Online' : 'In person' }}</span>
                                        </span>
                                    </a>
                                    <form method="POST" action="{{ route('doctor.appointments.claim', $a) }}">@csrf<button class="btn-secondary btn-sm">Take this patient</button></form>
                                </li>
                            @endforeach
                        </ul>
                    </section>
                @endif

                <section class="rounded-2xl border border-slate-200 bg-white p-5 sm:p-7">
                    <div class="flex items-center justify-between gap-3">
                        <h3 class="font-sans text-lg font-semibold text-slate-900">Recently seen</h3>
                        <a href="{{ route('doctor.patients.index') }}" class="text-sm font-semibold text-brand-700 hover:underline">My patients</a>
                    </div>
                    <ul class="mt-3 divide-y divide-slate-100">
                        @forelse ($recent as $a)
                            <li>
                                <a href="{{ route('doctor.appointments.show', $a) }}" class="flex items-center justify-between gap-3 py-3 hover:bg-slate-50/60">
                                    <span class="flex min-w-0 items-center gap-3">
                                        <span class="grid size-10 shrink-0 place-items-center rounded-full text-sm font-semibold {{ $tone($a->id) }}">{{ $initials($a->full_name) }}</span>
                                        <span class="min-w-0">
                                            <span class="block truncate font-medium text-slate-900">{{ $a->full_name }}</span>
                                            <span class="block truncate text-sm text-slate-500">{{ $a->service?->name }}</span>
                                        </span>
                                    </span>
                                    <span class="shrink-0 text-xs text-slate-500">{{ $a->confirmed_for?->format('D j M') }}</span>
                                </a>
                            </li>
                        @empty
                            <li class="py-6 text-center text-sm text-slate-500">Patients you see will appear here.</li>
                        @endforelse
                    </ul>
                </section>
            </div>

            {{-- Right column --}}
            <div class="space-y-6">
                {{-- Next request --}}
                @php $hero = $nextRequest ?? $nextConfirmed; @endphp
                <section class="relative overflow-hidden rounded-2xl bg-brand-800 p-6 text-white sm:p-7">
                    {{-- Decorative leaves --}}
                    <svg class="pointer-events-none absolute -right-6 -top-4 h-[115%] w-56 opacity-90" viewBox="0 0 220 260" fill="none" aria-hidden="true">
                        <circle cx="150" cy="58" r="44" fill="#c9b56b" opacity=".55"/>
                        <g opacity=".85">
                            <path d="M120 250 C 125 180, 150 120, 210 70" stroke="#7fc8a0" stroke-width="2.5"/>
                            <path d="M150 165 C 110 150, 95 115, 102 82 C 135 95, 152 125, 150 165Z" fill="#4fa97c"/>
                            <path d="M160 140 C 175 105, 205 92, 228 98 C 220 130, 195 148, 160 140Z" fill="#6cc095"/>
                            <path d="M138 205 C 95 200, 72 172, 70 140 C 108 146, 130 170, 138 205Z" fill="#3f9a6e"/>
                            <path d="M146 190 C 165 158, 198 150, 222 160 C 210 190, 180 202, 146 190Z" fill="#5fb58a"/>
                            <path d="M182 100 C 178 70, 192 45, 214 32 C 224 60, 212 86, 182 100Z" fill="#8ad3aa"/>
                            <path d="M126 240 C 92 242, 66 222, 56 196 C 92 192, 116 210, 126 240Z" fill="#2f8a5f"/>
                        </g>
                    </svg>
                    <div class="relative max-w-[17rem] sm:max-w-xs">
                        @if ($hero)
                            <p class="flex items-center gap-2 text-sm font-semibold text-brand-100"><span class="size-2 rounded-full {{ $nextRequest ? 'bg-amber-300' : 'bg-emerald-300' }}"></span>{{ $nextRequest ? ($nextRequest->doctor_id ? 'Next request' : 'Open request') : 'Next appointment' }}</p>
                            <p class="mt-3 text-2xl font-semibold text-white">{{ $hero->full_name }}</p>
                            <p class="mt-1 text-brand-100">{{ $hero->service?->name }} · {{ $hero->isRemote() ? 'Online' : 'In person' }}</p>
                            <p class="mt-4 flex items-center gap-2 text-sm text-white/90"><x-icon name="clock" class="size-4" />
                                @if ($hero->status === 'confirmed' && $hero->confirmed_for)
                                    {{ $hero->confirmed_for->isToday() ? 'Today' : $hero->confirmed_for->format('D j M') }} · {{ $hero->confirmed_for->format('g:i A') }} · {{ $hero->service?->duration_minutes ?? 60 }} min
                                @else
                                    Wants {{ $hero->preferred_date?->isToday() ? 'today' : $hero->preferred_date?->format('D j M') }}{{ $hero->session_name ? ' · '.$hero->session_name : '' }}
                                @endif
                            </p>
                            <div class="mt-5 flex flex-wrap gap-2">
                                <a href="{{ route('doctor.appointments.show', $hero) }}" class="btn bg-white text-brand-800 hover:bg-brand-50">{{ $nextRequest ? 'Review request' : 'Open appointment' }}</a>
                                @if ($hero->doctor_id === $doctor->id)
                                    <a href="{{ route('doctor.clerking.edit', $hero) }}" class="btn border border-white/40 text-white hover:bg-white/10">Open file</a>
                                @else
                                    <form method="POST" action="{{ route('doctor.appointments.claim', $hero) }}">@csrf<button class="btn border border-white/40 text-white hover:bg-white/10">Take this patient</button></form>
                                @endif
                            </div>
                        @else
                            <p class="flex items-center gap-2 text-sm font-semibold text-brand-100"><span class="size-2 rounded-full bg-emerald-300"></span>All caught up</p>
                            <p class="mt-3 text-2xl font-semibold text-white">No requests waiting</p>
                            <p class="mt-1 text-brand-100">New bookings for you or your services will show here.</p>
                        @endif
                    </div>
                </section>

                {{-- Tasks --}}
                <section class="rounded-2xl border border-slate-200 bg-white p-5 sm:p-7">
                    @php
                        $taskRows = array_values(array_filter([
                            ['Booking requests', $tasks['requests'].' pending', 'calendar', 'bg-sky-50 text-sky-600', route('doctor.appointments.index', ['status' => 'pending']), $tasks['requests'] > 0],
                            ['Notes to complete', $tasks['notes'].' open', 'clipboard-check', 'bg-violet-50 text-violet-600', route('doctor.notes.index'), $tasks['notes'] > 0],
                            $tasks['queue'] !== null ? ['Patients waiting', $tasks['queue'].' in queue', 'users', 'bg-brand-50 text-brand-700', route('doctor.queue.index'), $tasks['queue'] > 0] : null,
                            $tasks['licence_state'] !== null ? ['Practising licence', match (true) { $tasks['licence'] === null => 'Upload now', $tasks['licence'] < 0 => 'Expired', default => $tasks['licence'].' '.\Illuminate\Support\Str::plural('day', $tasks['licence']).' left' }, 'shield-check', 'bg-amber-50 text-amber-600', route('doctor.license.edit'), in_array($tasks['licence_state'], ['expiring', 'expired', 'missing', 'rejected'], true)] : null,
                        ]));
                    @endphp
                    <div class="flex items-center justify-between">
                        <h3 class="font-sans text-xl font-semibold text-slate-900">Tasks</h3>
                        <span class="rounded-full bg-slate-100 px-3 py-1 text-xs font-semibold text-slate-600">{{ count($taskRows) }} items</span>
                    </div>
                    <ul class="mt-3 divide-y divide-slate-100">
                        @foreach ($taskRows as [$label, $count, $icon, $iconTone, $href, $hot])
                            <li>
                                <a href="{{ $href }}" class="flex items-center gap-3 py-3.5 hover:bg-slate-50/60">
                                    <span class="grid size-10 shrink-0 place-items-center rounded-xl {{ $iconTone }}"><x-icon :name="$icon" class="size-5" /></span>
                                    <span class="flex-1 font-semibold text-slate-900">{{ $label }}</span>
                                    <span class="text-sm {{ $hot ? 'font-semibold text-amber-700' : 'text-slate-500' }}">{{ $count }}</span>
                                    <x-icon name="chevron-right" class="size-4 text-slate-400" />
                                </a>
                            </li>
                        @endforeach
                    </ul>
                </section>

                {{-- Workload & sessions --}}
                <section class="rounded-2xl border border-slate-200 bg-white p-5 sm:p-7">
                    <div class="flex items-center justify-between">
                        <h3 class="font-sans text-lg font-semibold text-slate-900">My workload</h3>
                        <a href="{{ route('doctor.availability') }}" class="text-sm font-semibold text-brand-700 hover:underline">Availability</a>
                    </div>
                    <div class="mt-4 grid grid-cols-3 gap-2 text-center">
                        @foreach (['today' => 'Today', 'week' => 'This week', 'month' => 'This month'] as $key => $label)
                            <div class="rounded-xl bg-slate-50 p-3">
                                <p class="text-xs font-medium text-slate-500">{{ $label }}</p>
                                <p class="mt-1 text-2xl font-semibold text-brand-700">{{ $workload[$key]['seen'] }}</p>
                                <p class="text-[11px] text-slate-500">seen · {{ $workload[$key]['clerked'] }} clerked</p>
                            </div>
                        @endforeach
                    </div>
                    @if ($mySessions->isNotEmpty())
                        <ul class="mt-4 space-y-1.5 text-sm">
                            @foreach ($mySessions->take(4) as $s)
                                <li class="flex items-center justify-between gap-3"><span class="font-medium text-slate-800">{{ $s->name }}</span><span class="text-slate-500">{{ $s->days_label }} · {{ $s->hours }}</span></li>
                            @endforeach
                        </ul>
                    @endif
                </section>
            </div>
        </div>

        <p class="flex items-center justify-center gap-2 pt-2 text-xs text-slate-400"><x-icon name="shield-check" class="size-3.5" /> Patient information is confidential · every record you open is logged · East Africa Time</p>
    </div>
@endsection
