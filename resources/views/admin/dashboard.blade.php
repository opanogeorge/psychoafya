@extends('layouts.portal')

@section('title', 'Dashboard overview')
@section('subtitle')
    <x-icon name="calendar" class="size-4 text-slate-400" /> {{ now()->format('l, j F Y') }}
@endsection

@section('actions')
    @include('partials.triage-button')
    <a href="{{ route('home') }}" target="_blank" class="btn-secondary"><x-icon name="external" class="size-4" /> View website</a>
    @can('appointments.view')
        <a href="{{ route('appointments.create') }}" target="_blank" class="btn-primary"><x-icon name="plus" class="size-4" /> New appointment</a>
    @endcan
@endsection

@section('content')
    @php
        $tones = [
            'brand' => ['bg-brand-50 text-brand-700', '#10a37f'],
            'violet' => ['bg-violet-50 text-violet-600', '#8b5cf6'],
            'sky' => ['bg-sky-50 text-sky-600', '#3b82f6'],
            'amber' => ['bg-amber-50 text-amber-600', '#f59e0b'],
        ];

        // Smooth SVG path through the points; returns [line, filled area].
        $curve = function (array $values, float $w, float $h, float $pad = 4, ?float $max = null) {
            $n = count($values);
            $max ??= max(1, max($values));
            $pts = [];
            foreach ($values as $i => $v) {
                $pts[] = [$n > 1 ? $i / ($n - 1) * $w : $w / 2, $h - $pad - ($v / $max) * ($h - 2 * $pad)];
            }
            $d = sprintf('M%.1f %.1f', $pts[0][0], $pts[0][1]);
            for ($i = 1; $i < $n; $i++) {
                $cx = ($pts[$i - 1][0] + $pts[$i][0]) / 2;
                $d .= sprintf(' C%.1f %.1f %.1f %.1f %.1f %.1f', $cx, $pts[$i - 1][1], $cx, $pts[$i][1], $pts[$i][0], $pts[$i][1]);
            }

            return [$d, $d.sprintf(' L%.1f %.1f L%.1f %.1f Z', $pts[$n - 1][0], $h, $pts[0][0], $h), $pts];
        };
    @endphp

    <div class="mx-auto max-w-[96rem] space-y-6">
        {{-- Clinicians waiting for approval --}}
        @if ($pendingDoctors->isNotEmpty() && auth()->user()->can('doctors.approve'))
            @php $licOn = config('psychoafia.licenses.enabled'); @endphp
            <section class="rounded-2xl border border-amber-200 bg-amber-50 p-5">
                <h2 class="font-sans text-base font-semibold text-amber-900">{{ $pendingDoctors->count() }} {{ \Illuminate\Support\Str::plural('clinician', $pendingDoctors->count()) }} waiting for approval</h2>
                @if ($licOn)<p class="mt-0.5 text-xs text-amber-800">A clinician can only work once <strong>both</strong> the account is approved and the licence is verified.</p>@endif
                <ul class="mt-3 space-y-2">
                    @foreach ($pendingDoctors as $doc)
                        @php
                            $accOk = $doc->status === 'active';
                            $licState = $licOn ? \App\Services\LicenseTracker::state($doc) : 'valid';
                            $licOk = in_array($licState, ['valid', 'expiring'], true) && ! \App\Services\LicenseTracker::renewalPending($doc);
                            $licWaiting = \App\Services\LicenseTracker::latestUpload($doc)?->status === 'unverified';
                        @endphp
                        <li class="flex flex-wrap items-center justify-between gap-3 rounded-xl bg-white px-4 py-3 text-sm">
                            <span>
                                <strong class="text-slate-900">{{ $doc->display_name }}</strong> · {{ $doc->doctorProfile?->specialty }} · Reg. {{ $doc->doctorProfile?->registration_number ?: '—' }}
                                <span class="mt-1 flex flex-wrap gap-1.5 text-[11px] font-medium">
                                    <span @class(['rounded-full px-2 py-0.5 ring-1 ring-inset', 'bg-emerald-50 text-emerald-700 ring-emerald-600/20' => $accOk, 'bg-amber-50 text-amber-800 ring-amber-600/20' => ! $accOk])>1 · Account {{ $accOk ? 'approved' : 'to approve' }}</span>
                                    @if ($licOn)
                                        <span @class(['rounded-full px-2 py-0.5 ring-1 ring-inset', 'bg-emerald-50 text-emerald-700 ring-emerald-600/20' => $licOk, 'bg-sky-50 text-sky-700 ring-sky-600/20' => $licWaiting, 'bg-rose-50 text-rose-700 ring-rose-600/20' => ! $licOk && ! $licWaiting])>2 · Licence {{ $licOk ? 'verified' : ($licWaiting ? 'to verify' : strtolower(\App\Services\LicenseTracker::pill($licState)[0])) }}</span>
                                    @endif
                                    @if ($doc->email_verified_at)
                                        <span class="px-1 text-brand-700">✓ email confirmed</span>
                                    @else
                                        <span class="px-1 text-amber-700">email not confirmed yet</span>
                                    @endif
                                </span>
                            </span>
                            <span class="flex gap-2">
                                @if ($licOn && $licWaiting)
                                    <a href="{{ route('admin.doctors.edit', $doc) }}#licence" class="btn-secondary btn-sm"><x-icon name="shield-check" class="size-4" /> Verify licence</a>
                                @elseif (auth()->user()->can('doctors.manage'))
                                    <a href="{{ route('admin.doctors.edit', $doc) }}" class="btn-ghost btn-sm">Review</a>
                                @endif
                                @unless ($accOk)
                                    <form method="POST" action="{{ route('admin.doctors.status', $doc) }}">
                                        @csrf @method('PATCH')
                                        <input type="hidden" name="status" value="active">
                                        <button class="btn-primary btn-sm">Approve account</button>
                                    </form>
                                @endunless
                            </span>
                        </li>
                    @endforeach
                </ul>
            </section>
        @endif

        {{-- Getting-started checklist --}}
        @if ($setup->contains('done', false) && auth()->user()->isSuperAdmin())
            <section class="rounded-2xl border border-slate-200 bg-white p-6">
                <div class="flex flex-wrap items-center justify-between gap-3">
                    <div>
                        <h2 class="font-sans text-base font-semibold text-slate-900">Finish setting up your site</h2>
                        <p class="text-sm text-slate-500">{{ $setup->where('done', true)->count() }} of {{ $setup->count() }} done</p>
                    </div>
                    <div class="h-2 w-40 overflow-hidden rounded-full bg-slate-100">
                        <div class="h-full rounded-full bg-brand-600" style="width: {{ round($setup->where('done', true)->count() / $setup->count() * 100) }}%"></div>
                    </div>
                </div>
                <ul class="mt-4 grid gap-2 sm:grid-cols-2 xl:grid-cols-3">
                    @foreach ($setup as $item)
                        <li>
                            <a href="{{ $item['url'] }}" @class([
                                'flex items-center gap-3 rounded-xl border px-4 py-3 text-sm transition',
                                'border-slate-100 bg-slate-50 text-slate-400 line-through' => $item['done'],
                                'border-slate-200 text-slate-700 hover:border-brand-300 hover:bg-brand-50' => ! $item['done'],
                            ])>
                                <span @class(['grid size-6 shrink-0 place-items-center rounded-full', 'bg-brand-600 text-white' => $item['done'], 'border-2 border-slate-300' => ! $item['done']])>
                                    @if ($item['done']) <x-icon name="check" class="size-3.5" /> @endif
                                </span>
                                {{ $item['label'] }}
                            </a>
                        </li>
                    @endforeach
                </ul>
            </section>
        @endif

        {{-- Headline cards --}}
        @if ($cards)
            <div class="grid gap-5 sm:grid-cols-2 xl:grid-cols-4">
                @foreach ($cards as $i => $c)
                    @php
                        [$line, $area, $pts] = $curve($c['line'], 140, 48, 5);
                        [$dText, $dDir] = $c['delta'];
                        $color = $tones[$c['tone']][1];
                    @endphp
                    <a href="{{ $c['href'] }}" class="group rounded-2xl border border-slate-200 bg-white p-6 shadow-sm shadow-slate-900/[0.02] transition hover:-translate-y-0.5 hover:shadow-lg hover:shadow-slate-900/5">
                        <div class="flex items-center gap-3">
                            <span class="grid size-11 place-items-center rounded-xl {{ $tones[$c['tone']][0] }}"><x-icon :name="$c['icon']" class="size-[22px]" /></span>
                            <span class="font-medium text-slate-700">{{ $c['label'] }}</span>
                        </div>
                        <div class="mt-5 flex items-end justify-between gap-3">
                            <div class="min-w-0">
                                <p class="truncate text-[2.1rem] font-bold leading-none tracking-tight text-slate-900">{{ $c['value'] }}</p>
                                <p class="mt-3 flex items-center gap-1.5 text-sm">
                                    @if ($dDir === 'up')
                                        <x-icon name="trending-up" class="size-4 text-emerald-600" /><span class="font-semibold text-emerald-700">{{ $dText }}</span>
                                    @elseif ($dDir === 'down')
                                        <x-icon name="trending-down" class="size-4 text-rose-500" /><span class="font-semibold text-rose-600">{{ $dText }}</span>
                                    @else
                                        <span class="font-semibold text-slate-500">{{ $dText }}</span>
                                    @endif
                                    <span class="text-slate-500">{{ $c['note'] }}</span>
                                </p>
                            </div>
                            <svg class="h-12 w-32 shrink-0 overflow-visible sm:w-36" viewBox="0 0 140 48" preserveAspectRatio="none" aria-hidden="true">
                                <defs>
                                    <linearGradient id="spark-{{ $i }}" x1="0" y1="0" x2="0" y2="1">
                                        <stop offset="0" stop-color="{{ $color }}" stop-opacity=".22"/><stop offset="1" stop-color="{{ $color }}" stop-opacity="0"/>
                                    </linearGradient>
                                </defs>
                                <path d="{{ $area }}" fill="url(#spark-{{ $i }})"/>
                                <path d="{{ $line }}" fill="none" stroke="{{ $color }}" stroke-width="2.2" stroke-linecap="round" vector-effect="non-scaling-stroke"/>
                            </svg>
                        </div>
                    </a>
                @endforeach
            </div>
        @endif

        {{-- Licences banner --}}
        @if ($licences)
            <div class="flex flex-wrap items-center gap-x-5 gap-y-2 rounded-2xl border border-amber-200 bg-amber-50/70 px-6 py-4 text-[15px]">
                <x-icon name="bell" class="size-5 text-amber-700" />
                <span class="font-semibold text-amber-900">Partner licences</span>
                <span class="text-amber-900/80">
                    @if ($licences['expired']){{ $licences['expired'] }} expired @endif
                    @if ($licences['expired'] && $licences['due']) · @endif
                    @if ($licences['due']){{ $licences['due'] }} due within {{ $licences['days'] }} days @endif
                </span>
                @if ($licences['link'])<a href="{{ $licences['link'] }}" class="ml-auto font-semibold text-brand-700 hover:underline">Review licences</a>@endif
            </div>
        @endif

        @can('appointments.view')
            <div class="grid gap-6 xl:grid-cols-[minmax(0,1.65fr)_minmax(0,1fr)]">
                {{-- Appointment activity --}}
                @php
                    $chartW = 760; $chartH = 220;
                    $peak = max(1, collect($activity['lines'])->flatMap(fn ($l) => $l['values'])->max());
                    $niceMax = $peak <= 4 ? 4 : (int) (ceil($peak / 4) * 4);
                    $n = count($activity['labels']);
                @endphp
                <section class="rounded-2xl border border-slate-200 bg-white p-6">
                    <div class="flex flex-wrap items-center justify-between gap-3">
                        <h2 class="font-sans text-lg font-bold text-slate-900">Appointment activity</h2>
                        <form method="GET">
                            <input type="hidden" name="mix" value="{{ $mixRange }}">
                            <select name="range" class="rounded-xl border-slate-200 py-2 pl-3 pr-9 text-sm text-slate-700" data-autosubmit aria-label="Activity period">
                                @foreach (\App\Http\Controllers\Admin\DashboardController::RANGES as $days => $label)
                                    <option value="{{ $days }}" @selected($range === $days)>{{ $label }}</option>
                                @endforeach
                            </select>
                        </form>
                    </div>
                    <div class="mt-3 flex flex-wrap gap-x-5 gap-y-1 text-sm text-slate-600">
                        @foreach ($activity['lines'] as $l)
                            <span class="flex items-center gap-2"><span class="size-2.5 rounded-full" style="background: {{ $l['color'] }}"></span>{{ $l['label'] }}</span>
                        @endforeach
                    </div>

                    <div class="mt-4 flex gap-3">
                        <div class="relative h-[220px] w-7 shrink-0 text-right text-xs text-slate-400" aria-hidden="true">
                            @foreach ([0, 0.25, 0.5, 0.75, 1] as $g)
                                <span class="absolute right-0 -translate-y-1/2" style="top: {{ $g * 100 }}%">{{ (int) round($niceMax * (1 - $g)) }}</span>
                            @endforeach
                        </div>
                        <div class="min-w-0 flex-1">
                            <svg class="h-[220px] w-full overflow-visible" viewBox="0 0 {{ $chartW }} {{ $chartH }}" preserveAspectRatio="none" role="img" aria-label="Appointments per day">
                                <defs>
                                    @foreach ($activity['lines'] as $k => $l)
                                        <linearGradient id="act-{{ $k }}" x1="0" y1="0" x2="0" y2="1">
                                            <stop offset="0" stop-color="{{ $l['color'] }}" stop-opacity=".14"/><stop offset="1" stop-color="{{ $l['color'] }}" stop-opacity="0"/>
                                        </linearGradient>
                                    @endforeach
                                </defs>
                                @foreach ([0, 0.25, 0.5, 0.75, 1] as $g)
                                    <line x1="0" x2="{{ $chartW }}" y1="{{ $g * $chartH }}" y2="{{ $g * $chartH }}" stroke="#e2e8f0" stroke-dasharray="{{ $g === 1 ? '0' : '4 6' }}" vector-effect="non-scaling-stroke"/>
                                @endforeach
                                @foreach ($activity['lines'] as $k => $l)
                                    @php [$line, $area, $pts] = $curve($l['values'], $chartW, $chartH, 2, $niceMax); @endphp
                                    <path d="{{ $area }}" fill="url(#act-{{ $k }})"/>
                                    <path d="{{ $line }}" fill="none" stroke="{{ $l['color'] }}" stroke-width="2.5" stroke-linecap="round" vector-effect="non-scaling-stroke"/>
                                @endforeach
                                {{-- hover targets: one column per day --}}
                                @foreach ($activity['labels'] as $i => $lbl)
                                    @php $x = $n > 1 ? $i / ($n - 1) * $chartW : $chartW / 2; $w = $chartW / max(1, $n - 1); @endphp
                                    <rect x="{{ max(0, $x - $w / 2) }}" y="0" width="{{ $w }}" height="{{ $chartH }}" fill="transparent" class="hover:fill-slate-900/[0.03]">
                                        <title>{{ today()->subDays($n - 1 - $i)->format('D j M') }}: {{ collect($activity['lines'])->map(fn ($l) => $l['label'].' '.$l['values'][$i])->implode(', ') }}</title>
                                    </rect>
                                @endforeach
                            </svg>
                            <div class="relative mt-3 h-4 text-xs text-slate-500" aria-hidden="true">
                                @foreach ($activity['labels'] as $i => $lbl)
                                    @if ($lbl)
                                        <span class="absolute -translate-x-1/2 whitespace-nowrap first:translate-x-0" style="left: {{ $n > 1 ? $i / ($n - 1) * 100 : 50 }}%; {{ $i === $n - 1 ? 'transform: translateX(-100%)' : '' }}">{{ $lbl }}</span>
                                    @endif
                                @endforeach
                            </div>
                        </div>
                    </div>
                </section>

                {{-- Service mix --}}
                @php $r = 62; $circ = 2 * M_PI * $r; $offset = 0; @endphp
                <section class="rounded-2xl border border-slate-200 bg-white p-6">
                    <div class="flex flex-wrap items-center justify-between gap-3">
                        <h2 class="font-sans text-lg font-bold text-slate-900">Service mix</h2>
                        <form method="GET">
                            <input type="hidden" name="range" value="{{ $range }}">
                            <select name="mix" class="rounded-xl border-slate-200 py-2 pl-3 pr-9 text-sm text-slate-700" data-autosubmit aria-label="Service mix period">
                                @foreach (\App\Http\Controllers\Admin\DashboardController::RANGES as $days => $label)
                                    <option value="{{ $days }}" @selected($mixRange === $days)>{{ $label }}</option>
                                @endforeach
                            </select>
                        </form>
                    </div>
                    <div class="mt-6 flex flex-col items-center gap-8 sm:flex-row xl:flex-col 2xl:flex-row">
                        <div class="relative size-52 shrink-0">
                            <svg class="size-full -rotate-90" viewBox="0 0 160 160" aria-hidden="true">
                                <circle cx="80" cy="80" r="{{ $r }}" fill="none" stroke="#f1f5f9" stroke-width="22"/>
                                @foreach ($mix['items'] as $m)
                                    @php $len = $mix['total'] ? $m['count'] / $mix['total'] * $circ : 0; $gap = count($mix['items']) > 1 ? 2.5 : 0; @endphp
                                    @if ($len > 0)
                                        <circle cx="80" cy="80" r="{{ $r }}" fill="none" stroke="{{ $m['color'] }}" stroke-width="22"
                                                stroke-dasharray="{{ max(0.1, $len - $gap) }} {{ $circ }}" stroke-dashoffset="{{ -$offset }}"><title>{{ $m['label'] }}: {{ $m['count'] }}</title></circle>
                                    @endif
                                    @php $offset += $len; @endphp
                                @endforeach
                            </svg>
                            <div class="absolute inset-0 grid place-content-center text-center">
                                <span class="text-4xl font-bold tracking-tight text-slate-900">{{ $mix['total'] }}</span>
                                <span class="text-sm text-slate-500">{{ \Illuminate\Support\Str::plural('Booking', $mix['total']) }}</span>
                            </div>
                        </div>
                        <ul class="w-full min-w-0 flex-1 space-y-3.5">
                            @forelse ($mix['items'] as $m)
                                <li class="flex items-center gap-3 text-[15px]">
                                    <span class="size-2.5 shrink-0 rounded-full" style="background: {{ $m['color'] }}"></span>
                                    <span class="min-w-0 flex-1 truncate text-slate-700">{{ $m['label'] }}</span>
                                    <span class="font-semibold text-slate-900">{{ $m['pct'] }}%</span>
                                </li>
                            @empty
                                <li class="text-center text-sm text-slate-500">No bookings in this period.</li>
                            @endforelse
                        </ul>
                    </div>
                </section>
            </div>

            <div class="grid gap-6 xl:grid-cols-[minmax(0,1.65fr)_minmax(0,1fr)]">
                {{-- Today's appointments --}}
                <section class="overflow-hidden rounded-2xl border border-slate-200 bg-white">
                    <div class="flex items-center justify-between px-6 pb-3 pt-6">
                        <h2 class="font-sans text-lg font-bold text-slate-900">Today’s appointments</h2>
                        <a href="{{ route('admin.appointments.index', ['status' => 'confirmed']) }}" class="text-sm font-semibold text-brand-700 hover:underline">View all</a>
                    </div>
                    @if ($today->isEmpty())
                        <p class="px-6 pb-10 pt-6 text-center text-sm text-slate-500">No appointments booked for today.</p>
                    @else
                        <div class="overflow-x-auto">
                            <table class="w-full text-left text-sm">
                                <thead class="border-y border-slate-100 bg-slate-50/70 text-xs font-semibold uppercase tracking-wider text-slate-500">
                                    <tr><th class="px-6 py-3">Time</th><th class="px-3 py-3">Patient</th><th class="px-3 py-3">Service</th><th class="px-3 py-3">Clinician</th><th class="px-3 py-3">Status</th><th class="px-6 py-3"></th></tr>
                                </thead>
                                <tbody class="divide-y divide-slate-100">
                                    @foreach ($today as $a)
                                        <tr class="hover:bg-slate-50">
                                            <td class="whitespace-nowrap px-6 py-3.5 font-semibold text-slate-900">{{ $a->confirmed_for->format('g:i a') }}</td>
                                            <td class="px-3 py-3.5">
                                                <span class="font-medium text-slate-900">{{ $a->full_name }}</span> <x-express-badge :appointment="$a" /> <x-triage-badge :appointment="$a" />
                                                <span class="block text-xs text-slate-500">{{ $a->mode === 'telepsychiatry' ? 'Video' : 'In person' }}</span>
                                            </td>
                                            <td class="px-3 py-3.5 text-slate-600">{{ $a->service?->name ?? 'General' }}</td>
                                            <td class="px-3 py-3.5 text-slate-600">{{ $a->doctor?->display_name ?? 'Unassigned' }}</td>
                                            <td class="px-3 py-3.5"><span class="rounded-full px-2.5 py-1 text-xs font-medium ring-1 ring-inset {{ $a->status_classes }}">{{ $a->status_label }}</span></td>
                                            <td class="px-6 py-3.5 text-right"><a href="{{ route('admin.appointments.show', $a) }}" class="font-semibold text-brand-700 hover:underline">Open</a></td>
                                        </tr>
                                    @endforeach
                                </tbody>
                            </table>
                        </div>
                    @endif
                </section>

                {{-- Awaiting confirmation --}}
                <section class="overflow-hidden rounded-2xl border border-slate-200 bg-white">
                    <div class="flex items-center justify-between px-6 pb-3 pt-6">
                        <h2 class="font-sans text-lg font-bold text-slate-900">Awaiting confirmation <span class="font-medium text-slate-400">· {{ $stats['pending'] }}</span></h2>
                        <a href="{{ route('admin.appointments.index', ['status' => 'pending']) }}" class="text-sm font-semibold text-brand-700 hover:underline">View all</a>
                    </div>
                    <ul class="divide-y divide-slate-100 border-t border-slate-100">
                        @forelse ($pending as $a)
                            <li>
                                <a href="{{ route('admin.appointments.show', $a) }}" class="flex items-center justify-between gap-4 px-6 py-3.5 hover:bg-slate-50">
                                    <span class="min-w-0">
                                        <span class="block truncate font-medium text-slate-900">{{ $a->full_name }} <x-express-badge :appointment="$a" /> <x-triage-badge :appointment="$a" /></span>
                                        <span class="block truncate text-sm text-slate-500">{{ $a->service?->name ?? 'Not sure yet' }} · {{ $a->mode === 'telepsychiatry' ? 'Video' : 'In person' }}</span>
                                    </span>
                                    <span class="shrink-0 text-right text-sm">
                                        <span class="block font-medium text-slate-700">{{ $a->preferred_date->format('D j M') }}</span>
                                        <span class="block text-slate-500">{{ $a->session_name }}</span>
                                    </span>
                                </a>
                            </li>
                        @empty
                            <li class="px-6 py-10 text-center text-sm text-slate-500">No pending requests. 🎉</li>
                        @endforelse
                    </ul>
                    @if ($stats['unassigned'] || $stats['unread'])
                        <div class="flex flex-wrap gap-2 border-t border-slate-100 px-6 py-4 text-sm">
                            @if ($stats['unassigned'])<a href="{{ route('admin.appointments.index', ['doctor' => 'none']) }}" class="rounded-full bg-orange-50 px-3 py-1 font-medium text-orange-700 hover:bg-orange-100">{{ $stats['unassigned'] }} without a clinician</a>@endif
                            @if ($stats['unread'] && auth()->user()->can('messages.view'))<a href="{{ route('admin.messages.index') }}" class="rounded-full bg-sky-50 px-3 py-1 font-medium text-sky-700 hover:bg-sky-100">{{ $stats['unread'] }} unread {{ \Illuminate\Support\Str::plural('message', $stats['unread']) }}</a>@endif
                        </div>
                    @endif
                </section>
            </div>
        @endcan
    </div>
@endsection
