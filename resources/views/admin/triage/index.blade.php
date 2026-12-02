@extends('layouts.portal')

@section('title', 'Triage queue')

@section('content')
    @php $C = \App\Support\Clinical::class; @endphp
    <div class="max-w-6xl space-y-6">
        <form method="GET" class="card flex flex-wrap items-end gap-3 p-4">
            <div>
                <label for="date" class="label">Clinic day</label>
                <input id="date" type="date" name="date" value="{{ $day->toDateString() }}" class="input">
            </div>
            <button class="btn-primary">Show</button>
            <div class="flex gap-2 text-sm">
                <a href="{{ route('admin.triage.index') }}" class="rounded-full bg-white px-3 py-1.5 text-slate-600 ring-1 ring-slate-200 hover:bg-slate-50">Today</a>
                <a href="{{ route('admin.triage.index', ['date' => today()->addDay()->toDateString()]) }}" class="rounded-full bg-white px-3 py-1.5 text-slate-600 ring-1 ring-slate-200 hover:bg-slate-50">Tomorrow</a>
            </div>
            <p class="ml-auto text-sm text-slate-500">{{ $day->format('l j F Y') }}</p>
        </form>

        <div class="grid grid-cols-2 gap-3 sm:grid-cols-5">
            <div class="card p-4"><span class="block text-2xl font-semibold text-slate-900">{{ $waiting->count() }}</span><span class="text-sm text-slate-500">Waiting for triage</span></div>
            @foreach ($C::TRIAGE as $lvl => [$name, $desc, $classes, $dot])
                <div class="card p-4">
                    <span class="flex items-center gap-2 text-2xl font-semibold text-slate-900"><span class="size-3 rounded-full {{ $dot }}"></span>{{ $counts[$lvl] ?? 0 }}</span>
                    <span class="text-sm text-slate-500">{{ $name }}</span>
                </div>
            @endforeach
        </div>

        <section class="card overflow-hidden">
            <div class="border-b border-slate-100 px-6 py-4">
                <h2 class="font-sans text-base font-semibold text-slate-900">Waiting for triage</h2>
                <p class="text-xs text-slate-500">Express (VIP) first, then by appointment time.</p>
            </div>
            <ul class="divide-y divide-slate-100">
                @forelse ($waiting as $a)
                    <li class="flex flex-wrap items-center justify-between gap-3 px-6 py-3 text-sm">
                        <div>
                            <p class="flex flex-wrap items-center gap-2 font-medium text-slate-900">{{ $a->full_name }} <x-express-badge :appointment="$a" /></p>
                            <p class="text-xs text-slate-500">{{ $a->reference }} · {{ $a->confirmed_for?->format('g:i a') ?? $a->session_name }} · {{ $a->service?->name ?? 'Consultation' }} · {{ $a->doctor?->display_name ?? 'No clinician yet' }}</p>
                        </div>
                        <span class="flex gap-2">
                            @if (config('psychoafia.queue.enabled') && ! $a->checked_in_at && $a->status === 'confirmed')
                                <form method="POST" action="{{ route('admin.appointments.checkin', $a) }}">@csrf<button class="btn-secondary btn-sm" title="Patient has arrived – add to the doctor’s queue">Check in</button></form>
                            @elseif ($a->checked_in_at)
                                <span class="self-center text-xs font-medium text-emerald-700">Checked in {{ $a->checked_in_at->format('g:i a') }}</span>
                            @endif
                            <a href="{{ route('admin.triage.create', $a) }}" class="btn-primary btn-sm"><x-icon name="stethoscope" class="size-4" /> Triage</a>
                        </span>
                    </li>
                @empty
                    <li class="px-6 py-8 text-center text-sm text-slate-500">Nobody waiting for triage.</li>
                @endforelse
            </ul>
        </section>

        <section class="card overflow-hidden">
            <div class="border-b border-slate-100 px-6 py-4">
                <h2 class="font-sans text-base font-semibold text-slate-900">Triaged – order to be seen</h2>
                <p class="text-xs text-slate-500">Most urgent first, then Express, then by arrival at triage. Seen patients drop to the bottom.</p>
            </div>
            <div class="overflow-x-auto">
                <table class="w-full text-left text-sm">
                    <thead class="bg-slate-50 text-xs uppercase tracking-wide text-slate-500">
                        <tr>
                            <th class="px-6 py-3 font-medium">Patient</th>
                            <th class="px-3 py-3 font-medium">Category</th>
                            <th class="px-3 py-3 font-medium">Vitals & flags</th>
                            <th class="px-3 py-3 font-medium">Clinician</th>
                            <th class="px-6 py-3"></th>
                        </tr>
                    </thead>
                    <tbody class="divide-y divide-slate-100">
                        @forelse ($triaged as $a)
                            <tr @class(['opacity-60' => $a->status === 'completed'])>
                                <td class="px-6 py-3 align-top">
                                    <a href="{{ route('admin.appointments.show', $a) }}" class="font-medium text-slate-900 hover:text-brand-700">{{ $a->full_name }}</a> <x-express-badge :appointment="$a" />
                                    <p class="text-xs text-slate-500">{{ $a->reference }} · {{ $a->confirmed_for?->format('g:i a') ?? $a->session_name }}{{ $a->status === 'completed' ? ' · Seen' : '' }}</p>
                                    @if ($a->latestTriage?->chief_complaint)<p class="mt-1 text-xs text-slate-700">{{ \Illuminate\Support\Str::limit($a->latestTriage->chief_complaint, 80) }}</p>@endif
                                </td>
                                <td class="px-3 py-3 align-top">
                                    <x-triage-badge :appointment="$a" />
                                    <p class="mt-1 text-xs text-slate-500">{{ $a->triaged_at?->format('g:i a') }} · {{ $a->latestTriage?->nurse?->name }}</p>
                                </td>
                                <td class="max-w-xs px-3 py-3 align-top">
                                    @if ($a->latestTriage) @include('clinical.partials.vitals', ['t' => $a->latestTriage]) @endif
                                </td>
                                <td class="px-3 py-3 align-top text-slate-700">{{ $a->doctor?->display_name ?? '—' }}</td>
                                <td class="px-6 py-3 text-right align-top">
                                    <a href="{{ route('admin.triage.create', $a) }}" class="text-sm font-medium text-brand-700 hover:underline">Re-triage</a>
                                </td>
                            </tr>
                        @empty
                            <tr><td colspan="5" class="px-6 py-8 text-center text-sm text-slate-500">No one triaged yet for this day.</td></tr>
                        @endforelse
                    </tbody>
                </table>
            </div>
        </section>
    </div>
@endsection
