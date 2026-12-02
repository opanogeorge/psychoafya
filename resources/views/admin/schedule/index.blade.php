@extends('layouts.portal')

@section('title', 'Clinic schedule')

@section('content')
    @php
        $overbook = (bool) config('psychoafia.schedule.allow_overbooking');
        $dailyCap = \App\Services\ClinicSchedule::dailyCapacity();
    @endphp

    <div class="max-w-6xl space-y-6">
        @if ($errors->any())
            <div class="rounded-xl border border-rose-200 bg-rose-50 p-4 text-sm text-rose-800">
                <ul class="list-disc space-y-0.5 pl-5">@foreach ($errors->all() as $e) <li>{{ $e }}</li> @endforeach</ul>
            </div>
        @endif

        {{-- Next 14 days --}}
        <section class="card overflow-hidden">
            <div class="flex flex-wrap items-center justify-between gap-3 border-b border-slate-100 px-6 py-4">
                <div>
                    <h2 class="font-sans text-base font-semibold text-slate-900">Next 14 days</h2>
                    <p class="text-xs text-slate-500">Bookings against your limits. Unpaid bookings count while they hold a place.</p>
                </div>
                <span @class(['rounded-full px-3 py-1 text-xs font-semibold', 'bg-amber-100 text-amber-800' => $overbook, 'bg-slate-100 text-slate-600' => ! $overbook])>
                    Overbooking {{ $overbook ? 'allowed' : 'off' }}
                </span>
            </div>
            <div class="grid grid-cols-2 gap-px bg-slate-100 sm:grid-cols-7">
                @foreach ($load as $date => $day)
                    @php
                        $d = \Illuminate\Support\Carbon::parse($date);
                        $total = $counts[$date]['_total'] ?? 0;
                        $pct = $dailyCap ? min(100, round($total / $dailyCap * 100)) : null;
                    @endphp
                    <div @class(['bg-white p-3', 'bg-slate-50' => ! $day['open']])>
                        <p class="text-xs font-semibold text-slate-500">{{ $d->format('D') }}</p>
                        <p class="font-semibold text-slate-900">{{ $d->format('j M') }}</p>
                        @if (! $day['open'])
                            <p class="mt-2 text-xs text-slate-400">{{ $day['reason'] }}</p>
                        @else
                            <p class="mt-2 text-sm"><span class="font-semibold text-slate-900">{{ $total }}</span><span class="text-slate-500">{{ $dailyCap ? ' / '.$dailyCap : '' }} booked</span></p>
                            @if ($pct !== null)
                                <div class="mt-1.5 h-1.5 overflow-hidden rounded-full bg-slate-100">
                                    <div @class(['h-full rounded-full', 'bg-emerald-500' => $pct < 75, 'bg-amber-500' => $pct >= 75 && $pct < 100, 'bg-rose-500' => $pct >= 100]) style="width: {{ max(4, $pct) }}%"></div>
                                </div>
                            @endif
                            <ul class="mt-2 space-y-0.5 text-[11px] text-slate-500">
                                @foreach ($day['sessions'] as $s)
                                    <li class="flex justify-between gap-1"><span class="truncate">{{ $s['name'] }}</span><span @class(['font-medium', 'text-rose-600' => $s['full']])>{{ $counts[$date][$s['key']] ?? 0 }}{{ $s['left'] !== null ? '/'.(($counts[$date][$s['key']] ?? 0) + $s['left']) : '' }}</span></li>
                                @endforeach
                            </ul>
                        @endif
                    </div>
                @endforeach
            </div>
        </section>

        <div class="grid gap-6 xl:grid-cols-[1fr_1.4fr]">
            {{-- Clinic days & limits --}}
            <form method="POST" action="{{ route('admin.schedule.rules') }}" class="card space-y-6 p-6">
                @csrf @method('PUT')
                <div>
                    <h2 class="font-sans text-base font-semibold text-slate-900">Clinic days &amp; booking limits</h2>
                    <p class="text-sm text-slate-500">Applies to online booking. Staff can still arrange appointments by phone.</p>
                </div>

                <div>
                    <p class="label">Days the clinic is open</p>
                    <div class="grid grid-cols-7 gap-1.5">
                        @foreach ($weekdays as $num => $label)
                            <label class="flex cursor-pointer flex-col items-center gap-1 rounded-xl border border-slate-200 py-2.5 text-xs font-semibold text-slate-600 transition has-[:checked]:border-brand-600 has-[:checked]:bg-brand-50 has-[:checked]:text-brand-800">
                                <input type="checkbox" name="days[]" value="{{ $num }}" class="sr-only" @checked(in_array($num, old('days', $openDays)))>
                                {{ $label }}
                            </label>
                        @endforeach
                    </div>
                </div>

                <div class="grid gap-4 sm:grid-cols-2">
                    <div>
                        <label for="daily_capacity" class="label">Maximum bookings per day</label>
                        <input id="daily_capacity" type="number" min="1" name="daily_capacity" value="{{ old('daily_capacity', $dailyCap) }}" placeholder="No daily limit" class="input">
                        <p class="mt-1 text-xs text-slate-500">Across all sessions. Leave blank for no daily limit.</p>
                    </div>
                    <div>
                        <label for="max_days_ahead" class="label">Book up to (days ahead)</label>
                        <input id="max_days_ahead" type="number" min="1" max="365" name="max_days_ahead" value="{{ old('max_days_ahead', config('psychoafia.booking.max_days_ahead', 180)) }}" class="input">
                    </div>
                    <div>
                        <label for="min_notice_hours" class="label">Minimum notice (hours)</label>
                        <input id="min_notice_hours" type="number" min="0" max="168" name="min_notice_hours" value="{{ old('min_notice_hours', config('psychoafia.schedule.min_notice_hours', 2)) }}" class="input">
                        <p class="mt-1 text-xs text-slate-500">A session must start at least this long after booking.</p>
                    </div>
                    <div>
                        <label for="hold_minutes" class="label">Hold place while paying (minutes)</label>
                        <input id="hold_minutes" type="number" min="5" max="1440" name="hold_minutes" value="{{ old('hold_minutes', config('psychoafia.schedule.hold_minutes', 30)) }}" class="input">
                    </div>
                    <div>
                        <label for="slot_minutes" class="label">Appointment time steps</label>
                        <select id="slot_minutes" name="slot_minutes" class="input">
                            @foreach ([5, 10, 15, 20, 30, 45, 60, 90, 120] as $m)
                                <option value="{{ $m }}" @selected((int) old('slot_minutes', config('psychoafia.schedule.slot_minutes', 30)) === $m)>Every {{ $m }} minutes</option>
                            @endforeach
                        </select>
                        <p class="mt-1 text-xs text-slate-500">The times offered when a clinician confirms an appointment.</p>
                    </div>
                </div>

                <label class="flex cursor-pointer items-start justify-between gap-4 rounded-xl border border-slate-200 bg-slate-50/60 p-4">
                    <span>
                        <span class="block text-sm font-medium text-slate-900">Allow overbooking</span>
                        <span class="mt-0.5 block text-xs text-slate-500">When on, patients can still request a full session or day. Those bookings are marked <strong>Overbooked</strong> for staff. When off, full sessions and days can’t be chosen.</span>
                    </span>
                    <input type="checkbox" name="allow_overbooking" value="1" class="peer sr-only" @checked(old('allow_overbooking', $overbook))>
                    <span class="relative mt-0.5 h-6 w-11 shrink-0 rounded-full bg-slate-300 transition after:absolute after:left-0.5 after:top-0.5 after:size-5 after:rounded-full after:bg-white after:shadow after:transition peer-checked:bg-amber-500 peer-checked:after:translate-x-5"></span>
                </label>

                <button class="btn-primary w-full" data-loading-text="Saving…">Save days &amp; limits</button>
            </form>

            {{-- Sessions --}}
            <section class="card overflow-hidden">
                <div class="border-b border-slate-100 px-6 py-4">
                    <h2 class="font-sans text-base font-semibold text-slate-900">Sessions</h2>
                    <p class="text-sm text-slate-500">The times patients can choose, how many each can take, which days they run, and which services they offer.</p>
                </div>

                <div class="divide-y divide-slate-100">
                    @forelse ($sessions as $session)
                        <details class="group px-6 py-4" @if (old('_session_id') == $session->id) open @endif>
                            <summary class="flex cursor-pointer list-none flex-wrap items-center justify-between gap-3">
                                <span>
                                    <span class="font-medium text-slate-900">{{ $session->name }}</span>
                                    @unless ($session->is_active) <span class="ml-1 rounded bg-slate-100 px-1.5 py-0.5 text-[11px] text-slate-500">Off</span> @endunless
                                    <span class="block text-xs text-slate-500">{{ $session->hours }} · {{ $session->days_label }} · {{ \App\Models\ClinicSession::MODES[$session->mode] }}</span>
                                    <span class="mt-1 flex flex-wrap gap-1">
                                        @foreach ($session->doctors as $doc)
                                            <span class="rounded bg-violet-50 px-1.5 py-0.5 text-[11px] font-medium text-violet-800">{{ $doc->display_name }}</span>
                                        @endforeach
                                        @forelse ($session->services as $svc)
                                            <span class="rounded bg-sky-50 px-1.5 py-0.5 text-[11px] font-medium text-sky-800">{{ $svc->name }}</span>
                                        @empty
                                            <span class="rounded bg-slate-100 px-1.5 py-0.5 text-[11px] text-slate-600">All services</span>
                                        @endforelse
                                    </span>
                                </span>
                                <span class="flex items-center gap-3">
                                    <span class="rounded-full bg-brand-50 px-2.5 py-1 text-xs font-semibold text-brand-800">{{ $session->capacity ? $session->capacity.' places' : 'No limit' }}</span>
                                    <x-icon name="pencil" class="size-4 text-slate-400" />
                                </span>
                            </summary>
                            <form method="POST" action="{{ route('admin.schedule.sessions.update', $session) }}" class="mt-4 space-y-4">
                                @csrf @method('PUT')
                                <input type="hidden" name="_session_id" value="{{ $session->id }}">
                                @include('admin.schedule.session-fields', ['s' => $session])
                                <div class="flex flex-wrap items-center justify-between gap-2">
                                    <label class="flex items-center gap-2 text-sm text-slate-700">
                                        <input type="hidden" name="is_active" value="0">
                                        <input type="checkbox" name="is_active" value="1" class="size-4 accent-brand-700" @checked($session->is_active)> Bookable online
                                    </label>
                                    <button class="btn-primary btn-sm">Save session</button>
                                </div>
                            </form>
                            <form method="POST" action="{{ route('admin.schedule.sessions.destroy', $session) }}" class="mt-2" data-confirm="Remove the “{{ $session->name }}” session?">
                                @csrf @method('DELETE')
                                <button class="text-xs text-rose-600 hover:underline">Remove session</button>
                            </form>
                        </details>
                    @empty
                        <p class="px-6 py-8 text-center text-sm text-slate-500">No sessions yet. Add one below, because patients can’t book without at least one session.</p>
                    @endforelse
                </div>

                <details class="border-t border-slate-100 bg-slate-50/60 px-6 py-4" @if ($errors->any() && ! old('_session_id') && old('name')) open @endif>
                    <summary class="cursor-pointer font-medium text-brand-700">+ Add a session</summary>
                    <form method="POST" action="{{ route('admin.schedule.sessions.store') }}" class="mt-4 space-y-4">
                        @csrf
                        @include('admin.schedule.session-fields', ['s' => (new \App\Models\ClinicSession(['days' => $openDays, 'mode' => 'all']))->setRelation('services', collect())->setRelation('doctors', collect())])
                        <button class="btn-primary btn-sm">Add session</button>
                    </form>
                </details>
            </section>
        </div>

        {{-- Closed dates --}}
        <section class="card overflow-hidden">
            <div class="flex flex-wrap items-center justify-between gap-3 border-b border-slate-100 px-6 py-4">
                <div>
                    <h2 class="font-sans text-base font-semibold text-slate-900">Closed dates</h2>
                    <p class="text-sm text-slate-500">Public holidays, training days and other days the clinic is closed.</p>
                </div>
            </div>
            <form method="POST" action="{{ route('admin.schedule.closures.store') }}" class="flex flex-wrap items-end gap-3 border-b border-slate-100 px-6 py-4">
                @csrf
                <div>
                    <label for="closure_date" class="label">Date</label>
                    <input id="closure_date" type="date" name="date" min="{{ today()->toDateString() }}" value="{{ old('date') }}" class="input" required>
                </div>
                <div class="min-w-56 flex-1">
                    <label for="closure_reason" class="label">Reason <span class="font-normal text-slate-400">(shown to patients)</span></label>
                    <input id="closure_reason" name="reason" value="{{ old('reason') }}" placeholder="e.g. Madaraka Day" class="input">
                </div>
                <button class="btn-secondary">Add closed date</button>
            </form>
            <ul class="divide-y divide-slate-100">
                @forelse ($closures as $closure)
                    <li class="flex items-center justify-between gap-3 px-6 py-3 text-sm">
                        <span><strong class="text-slate-900">{{ $closure->date->format('D j M Y') }}</strong> <span class="text-slate-500">{{ $closure->reason }}</span></span>
                        <form method="POST" action="{{ route('admin.schedule.closures.destroy', $closure) }}">
                            @csrf @method('DELETE')
                            <button class="text-xs text-rose-600 hover:underline">Remove</button>
                        </form>
                    </li>
                @empty
                    <li class="px-6 py-6 text-center text-sm text-slate-500">No upcoming closed dates.</li>
                @endforelse
            </ul>
        </section>
    </div>
@endsection
