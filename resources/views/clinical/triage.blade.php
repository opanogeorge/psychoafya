@extends('layouts.portal')

@section('title', 'Triage – '.$appointment->full_name)

@section('actions')
    <a href="{{ $back }}" class="btn-secondary btn-sm">&larr; Back</a>
@endsection

@section('content')
    @php
        $pp = $appointment->patient?->patientProfile;
        $last = $appointment->triages->first();
        $levels = \App\Support\Clinical::TRIAGE;
        $flags = \App\Support\Clinical::TRIAGE_FLAGS;
        $oldFlags = old('flags', []);
        $vitals = [
            ['pulse', 'Pulse', 'bpm', 'number', '1'],
            ['temperature', 'Temperature', '°C', 'number', '0.1'],
            ['resp_rate', 'Resp. rate', '/min', 'number', '1'],
            ['spo2', 'SpO₂', '%', 'number', '1'],
            ['weight_kg', 'Weight', 'kg', 'number', '0.1'],
            ['height_cm', 'Height', 'cm', 'number', '0.1'],
            ['blood_sugar', 'Random blood sugar', 'mmol/L', 'number', '0.1'],
        ];
    @endphp

    <div class="grid gap-6 xl:grid-cols-[1.6fr_1fr]">
        <form method="POST" action="{{ $action }}" class="space-y-6" data-triage-form>
            @csrf

            @if ($errors->any())
                <div class="rounded-2xl border border-rose-200 bg-rose-50 p-4 text-sm text-rose-800">
                    <p class="font-medium">Please check the form:</p>
                    <ul class="mt-1 list-disc pl-5">@foreach ($errors->all() as $e)<li>{{ $e }}</li>@endforeach</ul>
                </div>
            @endif

            <section class="card p-6">
                <div class="flex flex-wrap items-start justify-between gap-3">
                    <div>
                        <h2 class="flex flex-wrap items-center gap-2 text-xl font-medium">{{ $appointment->full_name }} <x-express-badge :appointment="$appointment" /> <x-triage-badge :appointment="$appointment" /></h2>
                        <p class="mt-1 text-sm text-slate-500">
                            {{ $appointment->reference }} · {{ $appointment->service?->name ?? 'Consultation' }}
                            @if ($pp?->age) · {{ $pp->age }} yrs @endif
                            @if ($pp?->gender) · {{ $pp->gender }} @endif
                        </p>
                    </div>
                </div>

                <div class="mt-5">
                    <label for="chief_complaint" class="label">Chief complaint</label>
                    <input id="chief_complaint" name="chief_complaint" value="{{ old('chief_complaint', $last?->chief_complaint) }}" maxlength="500" class="input" placeholder="Main reason for today’s visit, in a few words">
                </div>
            </section>

            <section class="card p-6">
                <h3 class="flex items-center gap-2 font-medium text-slate-900"><x-icon name="thermometer" class="size-5 text-brand-600" /> Vital signs</h3>
                <div class="mt-4 grid gap-4 sm:grid-cols-2 lg:grid-cols-4">
                    <div class="sm:col-span-2 lg:col-span-1">
                        <span class="label">Blood pressure <span class="font-normal text-slate-400">mmHg</span></span>
                        <div class="flex items-center gap-1.5">
                            <input type="number" name="bp_systolic" value="{{ old('bp_systolic') }}" min="50" max="300" class="input px-3" placeholder="120" aria-label="Systolic" data-vital="bp_systolic">
                            <span class="text-slate-400">/</span>
                            <input type="number" name="bp_diastolic" value="{{ old('bp_diastolic') }}" min="20" max="200" class="input px-3" placeholder="80" aria-label="Diastolic" data-vital="bp_diastolic">
                        </div>
                    </div>
                    @foreach ($vitals as [$name, $label, $unit, $type, $step])
                        <div>
                            <label for="{{ $name }}" class="label">{{ $label }} <span class="font-normal text-slate-400">{{ $unit }}</span></label>
                            <input id="{{ $name }}" type="{{ $type }}" step="{{ $step }}" name="{{ $name }}" value="{{ old($name) }}" class="input px-3 @error($name) input-error @enderror" data-vital="{{ $name }}">
                        </div>
                    @endforeach
                    <div>
                        <span class="label">BMI</span>
                        <p class="input bg-slate-50 px-3 text-slate-600" data-bmi>—</p>
                    </div>
                </div>
                <p class="mt-3 text-xs text-slate-500">Values outside usual adult ranges are highlighted. Leave blank anything not measured.</p>
            </section>

            <section class="card p-6">
                <h3 class="font-medium text-slate-900">Quick safety check</h3>
                <p class="mt-1 text-sm text-slate-500">Tick anything that applies. Some flags automatically raise the category to keep the patient safe.</p>
                <div class="mt-4 grid gap-2 sm:grid-cols-2">
                    @foreach ($flags as $key => $label)
                        <label class="flex cursor-pointer items-start gap-3 rounded-xl border border-slate-200 p-3 text-sm hover:bg-slate-50 has-[:checked]:border-rose-300 has-[:checked]:bg-rose-50">
                            <input type="checkbox" name="flags[]" value="{{ $key }}" class="mt-0.5 size-4 rounded border-slate-300 text-rose-600"
                                   data-flag-max="{{ \App\Support\Clinical::FLAG_MAX_LEVEL[$key] ?? '' }}" @checked(in_array($key, $oldFlags, true))>
                            <span>{{ $label }}</span>
                        </label>
                    @endforeach
                </div>
            </section>

            <section class="card p-6">
                <h3 class="font-medium text-slate-900">Triage category</h3>
                @error('level') <p class="field-error">{{ $message }}</p> @enderror
                <div class="mt-4 grid gap-3 sm:grid-cols-2">
                    @foreach ($levels as $lvl => [$name, $desc, $classes, $dot])
                        <label class="relative flex cursor-pointer gap-3 rounded-2xl border-2 border-slate-200 p-4 transition hover:border-slate-300 has-[:checked]:border-slate-900 has-[:checked]:shadow-md" data-level-card="{{ $lvl }}">
                            <input type="radio" name="level" value="{{ $lvl }}" class="sr-only" @checked((int) old('level', $last?->level) === $lvl) required>
                            <span class="mt-1 size-4 shrink-0 rounded-full {{ $dot }}"></span>
                            <span>
                                <span class="block font-semibold text-slate-900">{{ $lvl }}. {{ $name }}</span>
                                <span class="mt-0.5 block text-xs text-slate-600">{{ $desc }}</span>
                            </span>
                        </label>
                    @endforeach
                </div>
                <p class="mt-3 hidden rounded-xl bg-rose-50 p-3 text-sm text-rose-800" data-level-warning></p>

                <div class="mt-5">
                    <label for="notes" class="label">Triage notes</label>
                    <textarea id="notes" name="notes" rows="3" class="input" placeholder="Observations, who accompanied the patient, anything the clinician should know">{{ old('notes') }}</textarea>
                </div>

                <div class="mt-6 flex flex-wrap items-center justify-between gap-3 border-t border-slate-100 pt-5">
                    <p class="text-xs text-slate-500">Emergency and Urgent alert the clinician and the clinic by SMS/email.</p>
                    <button class="btn-primary" data-loading-text="Saving…"><x-icon name="stethoscope" class="size-4" /> Save triage</button>
                </div>
            </section>
        </form>

        <aside class="space-y-6">
            <section class="card p-6">
                <h3 class="font-medium text-slate-900">Triage history (this visit)</h3>
                @forelse ($appointment->triages as $t)
                    <div class="mt-4 border-t border-slate-100 pt-4 text-sm first-of-type:border-0 first-of-type:pt-0">
                        <div class="flex items-center justify-between gap-2">
                            <x-triage-badge :level="$t->level" />
                            <span class="text-xs text-slate-500">{{ $t->created_at->format('j M, g:i a') }} · {{ $t->nurse?->name ?? '—' }}</span>
                        </div>
                        @if ($t->chief_complaint)<p class="mt-2 text-slate-700">{{ $t->chief_complaint }}</p>@endif
                        @include('clinical.partials.vitals', ['t' => $t])
                    </div>
                @empty
                    <p class="mt-3 text-sm text-slate-500">Not triaged yet.</p>
                @endforelse
            </section>

            <section class="card p-6 text-sm">
                <h3 class="font-medium text-slate-900">Category guide</h3>
                <ul class="mt-3 space-y-3">
                    @foreach ($levels as $lvl => [$name, $desc, $classes, $dot])
                        <li class="flex gap-2"><span class="mt-1.5 size-2.5 shrink-0 rounded-full {{ $dot }}"></span><span><strong>{{ $name }}</strong> — {{ $desc }}</span></li>
                    @endforeach
                </ul>
            </section>
        </aside>
    </div>
@endsection
