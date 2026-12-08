@extends('layouts.portal')

@section('title', 'Clerking – '.$appointment->full_name)

@section('actions')
    <a href="{{ route('doctor.appointments.show', $appointment) }}" class="btn-secondary btn-sm">&larr; Appointment</a>
    @if ($record->exists)
        <a href="{{ route('doctor.records.show', $record) }}" target="_blank" class="btn-secondary btn-sm"><x-icon name="file-text" class="size-4" /> Clerking print view</a>
        <a href="{{ route('doctor.records.plan', $record) }}" target="_blank" class="btn-secondary btn-sm"><x-icon name="printer" class="size-4" /> Medication plan</a>
    @endif
    @if ($record->isSigned())
        <form method="POST" action="{{ route('doctor.records.plan.send', $record) }}" data-confirm="Send the medication plan and follow-up date to the patient?">
            @csrf
            <button class="btn-primary btn-sm" data-loading-text="Sending…"><x-icon name="mail" class="size-4" /> {{ $record->plan_sent_at ? 'Resend plan' : 'Send plan to patient' }}</button>
        </form>
    @endif
@endsection

@section('content')
    @php
        $C = \App\Support\Clinical::class;
        $pp = $appointment->patient?->patientProfile;
        $locked = $record->isSigned();
        $mse = old('mse', $record->mse ?? []);
        $risk = old('risk', $record->risk ?? []);
        $diagnoses = old('diagnoses', $record->diagnoses ?? []);
        $triage = $appointment->latestTriage;
        $formType = old('form_type', $record->form_type ?: 'adult');
        $ageLabel = $appointment->ageLabel();
        $ageYears = $appointment->ageYears();
        $suggested = \App\Support\ClerkingForms::typeFor($appointment);
        $sections = \App\Support\ClerkingForms::definitions($formType)
            ? collect(\App\Support\ClerkingForms::definitions($formType))->mapWithKeys(fn ($sec, $letter) => [$letter => $letter.' · '.\Illuminate\Support\Str::before($sec[0], ' and')])->all()
            : [
                'history' => 'History',
                'mse' => 'Mental state exam',
                'risk' => 'Risk assessment',
                'exam' => 'Examination & investigations',
                'formulation' => 'Formulation',
                'diagnosis' => 'Diagnosis',
                'plan' => 'Management plan',
            ];
    @endphp


    {{-- Patient banner --}}
    <section class="card mb-6 flex flex-wrap items-center justify-between gap-4 p-5">
        <div>
            <h2 class="flex flex-wrap items-center gap-2 text-xl font-medium">{{ $appointment->full_name }} <x-express-badge :appointment="$appointment" /> <x-triage-badge :appointment="$appointment" /></h2>
            <p class="mt-1 text-sm text-slate-500">
                {{ $appointment->reference }} · {{ $appointment->service?->name ?? 'Consultation' }} · {{ $appointment->mode_label }}
                @if ($ageLabel) · <strong class="text-slate-700">{{ $ageLabel }}</strong> (DOB {{ $appointment->dob()->format('j M Y') }}) @endif
                @if ($appointment->sex()) · {{ $appointment->sex() }} @endif
                · {{ $appointment->visitDate()->format('D j M Y') }}
            </p>
            <div class="mt-2 flex flex-wrap items-center gap-2 text-xs">
                <span class="inline-flex items-center gap-1.5 rounded-full px-2.5 py-1 font-semibold ring-1 ring-inset {{ \App\Support\ClerkingForms::style($formType)[1] }}">
                    <x-icon name="file-text" class="size-3.5" /> {{ (\App\Support\ClerkingForms::types()[$formType] ?? $formType) }}
                </span>
                @unless ($locked)
                    @php
                        $serviceForms = $appointment->service?->formKeys() ?? [];
                        $otherForms = array_diff_key(\App\Support\ClerkingForms::types(true) + [$formType => $formType], array_flip($serviceForms));
                    @endphp
                    <form method="POST" action="{{ route('doctor.clerking.form', $appointment) }}" class="inline-flex flex-wrap items-center gap-1.5" data-confirm="Switch form? Anything typed and not yet saved on this page will be lost.">
                        @csrf
                        @if (count($serviceForms) > 1)
                            <span class="text-slate-500">{{ $appointment->service->name }} forms:</span>
                            @foreach ($serviceForms as $k)
                                @if ($k === $formType)
                                    <span class="rounded-full bg-slate-900 px-2.5 py-1 font-semibold text-white">{{ \App\Support\ClerkingForms::style($k)[0] }}</span>
                                @else
                                    <button name="form_type" value="{{ $k }}" class="rounded-full border border-slate-200 bg-white px-2.5 py-1 font-medium text-slate-700 hover:border-brand-300 hover:text-brand-800">{{ \App\Support\ClerkingForms::style($k)[0] }}</button>
                                @endif
                            @endforeach
                        @endif
                        <label for="switch_form" class="text-slate-500">{{ count($serviceForms) > 1 ? 'Other form:' : 'Use another form:' }}</label>
                        <select id="switch_form" name="form_type_other" class="rounded-lg border border-slate-200 bg-white py-1 pl-2 text-xs text-slate-700" onchange="this.form.requestSubmit()">
                            @if (count($serviceForms) > 1 && ! array_key_exists($formType, $otherForms))<option value="" selected>Choose…</option>@endif
                            @foreach ((count($serviceForms) > 1 ? $otherForms : \App\Support\ClerkingForms::types(true) + [$formType => $formType]) as $k => $l)
                                <option value="{{ $k }}" @selected($k === $formType)>{{ \App\Support\ClerkingForms::style($k)[0] }}</option>
                            @endforeach
                        </select>
                    </form>
                    @if ($suggested !== $formType && ! in_array($formType, $serviceForms, true))
                        <span class="text-amber-700">· {{ $appointment->service?->clerking_form && $appointment->service->clerking_form !== 'auto' ? 'This service uses' : 'Age suggests' }} the {{ strtolower(\App\Support\ClerkingForms::style($suggested)[0]) }} form</span>
                    @endif
                @endunless
                @if ($appointment->service && (config('psychoafia.clinical.doctors_set_clinic_forms', true) || auth()->user()->can('services.manage')))
                    @php
                        $CFc = \App\Support\ClerkingForms::class;
                        $clinic = $appointment->service;
                        $clinicForms = $clinic->formKeys();
                        $clinicDefault = $clinic->clerking_form ?: 'auto';
                    @endphp
                    <details class="relative" data-clinic-forms>
                        <summary class="inline-flex cursor-pointer list-none items-center gap-1 rounded-lg border border-slate-200 bg-white px-2 py-1 font-medium text-slate-600 hover:border-brand-300 hover:text-brand-800 [&::-webkit-details-marker]:hidden">
                            <x-icon name="settings" class="size-3.5" /> Clinic forms <span class="rounded-full bg-slate-100 px-1.5 text-[10px] text-slate-600">{{ count($clinicForms) ?: 'auto' }}</span>
                        </summary>
                        <form method="POST" action="{{ route('doctor.clerking.clinic-forms', $appointment) }}" class="absolute left-0 z-30 mt-2 w-[min(28rem,90vw)] rounded-2xl border border-slate-200 bg-white p-4 text-sm shadow-xl" data-service-forms>
                            @csrf @method('PUT')
                            <p class="font-semibold text-slate-900">Forms for {{ $clinic->name }}</p>
                            <p class="mt-0.5 text-xs text-slate-500">Tick the forms this clinic uses. The <strong>default</strong> opens first for every patient booked here; the others show as buttons above.</p>
                            <div class="mt-3 max-h-80 divide-y divide-slate-100 overflow-y-auto rounded-xl border border-slate-200">
                                <label class="flex items-center gap-3 bg-slate-50 px-3 py-2 text-xs">
                                    <span class="w-4"></span>
                                    <span class="flex-1 text-slate-700">Automatic – by age</span>
                                    <span class="flex items-center gap-1 text-slate-500"><input type="radio" name="clinic_default" value="auto" class="size-3.5 accent-brand-700" data-form-default @checked($clinicDefault === 'auto')> Default</span>
                                </label>
                                @foreach ($CFc::types(true) as $k => $l)
                                    <div class="flex items-center gap-3 px-3 py-2 text-xs has-[[data-form-tick]:checked]:bg-brand-50/60">
                                        <input type="checkbox" id="cf_{{ $k }}" name="clinic_forms[]" value="{{ $k }}" class="size-4 accent-brand-700" data-form-tick @checked(in_array($k, $clinicForms, true))>
                                        <label for="cf_{{ $k }}" class="flex-1 cursor-pointer text-slate-800">{{ $l }}</label>
                                        <label class="flex cursor-pointer items-center gap-1 text-slate-500"><input type="radio" name="clinic_default" value="{{ $k }}" class="size-3.5 accent-brand-700" data-form-default @checked($clinicDefault === $k)> Default</label>
                                    </div>
                                @endforeach
                            </div>
                            <p class="mt-2 text-[11px] text-slate-500">Applies to all patients booked for {{ $clinic->name }}, not just this one. Records already started keep their form.</p>
                            <div class="mt-3 flex justify-end gap-2">
                                <button type="button" class="btn-secondary btn-sm" onclick="this.closest('details').removeAttribute('open')">Cancel</button>
                                <button class="btn-primary btn-sm">Save clinic forms</button>
                            </div>
                        </form>
                    </details>
                @endif
            </div>
        </div>
        <div class="text-right text-sm">
            @if ($locked)
                <span class="inline-flex items-center gap-1.5 rounded-full bg-emerald-50 px-3 py-1 font-medium text-emerald-700 ring-1 ring-inset ring-emerald-600/20"><x-icon name="lock" class="size-4" /> Signed</span>
                <p class="mt-1 text-xs text-slate-500">{{ $record->signer?->name }} · {{ $record->signed_at->format('j M Y, g:i a') }}</p>
            @elseif ($record->exists)
                <span class="inline-flex rounded-full bg-amber-50 px-3 py-1 font-medium text-amber-800 ring-1 ring-inset ring-amber-600/20">Draft</span>
                <p class="mt-1 text-xs text-slate-500">Last saved {{ $record->updated_at->diffForHumans() }}</p>
            @else
                <span class="inline-flex rounded-full bg-slate-100 px-3 py-1 font-medium text-slate-600">New record</span>
                @if ($previous->isNotEmpty())<p class="mt-1 text-xs text-slate-500">Background history carried over from the last visit — please review.</p>@endif
            @endif
        </div>
    </section>

    <div class="grid gap-6 2xl:grid-cols-[minmax(0,1fr)_320px]" data-clerk-layout>
        <form method="POST" action="{{ route('doctor.clerking.update', $appointment) }}" class="space-y-6" data-clerking-form>
            @csrf
            @method('PUT')
            <fieldset @disabled($locked) class="space-y-6">

            @if ($errors->any())
                <div class="rounded-2xl border border-rose-200 bg-rose-50 p-4 text-sm text-rose-800">
                    <p class="font-medium">Please check the following:</p>
                    <ul class="mt-1 list-disc pl-5">@foreach ($errors->all() as $e)<li>{{ $e }}</li>@endforeach</ul>
                </div>
            @endif

            @php $isGeneric = (bool) \App\Support\ClerkingForms::definitions($formType); @endphp
            @unless ($isGeneric)
            {{-- Section tabs --}}
            <nav class="sticky top-16 z-10 -mx-1 flex items-center gap-1 rounded-2xl border border-slate-200 bg-white/95 p-1.5 shadow-sm backdrop-blur">
                <div class="flex min-w-0 flex-1 gap-1 overflow-x-auto [scrollbar-width:thin]">
                    @foreach ($sections as $id => $label)
                        <a href="#sec-{{ $id }}" class="whitespace-nowrap rounded-xl px-3 py-1.5 text-xs font-medium text-slate-600 hover:bg-brand-50 hover:text-brand-800" data-section-link>{{ $label }}</a>
                    @endforeach
                </div>
                <div class="flex shrink-0 items-center gap-1 border-l border-slate-200 pl-1.5">
                    @if (\App\Support\ClerkingForms::definitions($formType))
                        <span role="button" tabindex="0" class="cursor-pointer rounded-lg px-2 py-1.5 text-xs font-medium text-slate-500 hover:bg-slate-100 hover:text-slate-800" data-sections-all title="Fold or unfold every section">Fold all</span>
                    @endif
                    <span role="button" tabindex="0" class="hidden cursor-pointer rounded-lg p-1.5 text-slate-500 hover:bg-slate-100 hover:text-slate-800 2xl:block" data-clerk-wide title="Wide view – hide the side panel" aria-pressed="false">
                        <svg class="size-4" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><path d="M15 3h6v6"/><path d="M9 21H3v-6"/><path d="M21 3l-7 7"/><path d="M3 21l7-7"/></svg>
                    </span>
                </div>
            </nav>
            @endunless

            <input type="hidden" name="form_type" value="{{ $formType }}">

            @if (! $appointment->dob() && ! $locked)
                <section class="card border-amber-200 bg-amber-50 p-5">
                    <p class="font-medium text-amber-900">Date of birth not recorded</p>
                    <p class="mt-1 text-sm text-amber-800">It decides which clerking form is used (child &amp; adolescent up to {{ \App\Support\ClerkingForms::childMaxAge() }} years) and is saved to the booking and the patient’s profile.</p>
                    <div class="mt-3 grid gap-3 sm:grid-cols-[200px_200px]">
                        <div><label for="patient_dob" class="label">Date of birth</label><input id="patient_dob" type="date" name="patient_dob" value="{{ old('patient_dob') }}" max="{{ today()->toDateString() }}" class="input"></div>
                        <div>
                            <label for="patient_gender" class="label">Sex</label>
                            <select id="patient_gender" name="patient_gender" class="input">
                                <option value="">—</option>
                                @foreach (\App\Models\PatientProfile::GENDERS as $g)<option @selected(old('patient_gender', $appointment->sex()) === $g)>{{ $g }}</option>@endforeach
                            </select>
                        </div>
                    </div>
                    <p class="mt-2 text-xs text-amber-800">After saving, choose “Child &amp; adolescent” under “Use another form” above if the patient is {{ \App\Support\ClerkingForms::childMaxAge() }} or younger.</p>
                </section>
            @endif

            @if ($isGeneric)
                @include('doctor.clerking.form-steps')
            @else
                @include('doctor.clerking.adult-sections')
                @include('doctor.clerking.diagnosis')
                @include('doctor.clerking.plan')
            @endif

            </fieldset>

            @unless ($locked)
                <div class="sticky bottom-[4.5rem] z-10 lg:bottom-0 flex flex-wrap items-center justify-between gap-3 rounded-2xl border border-slate-200 bg-white/95 p-4 shadow-lg backdrop-blur">
                    <div class="space-y-1.5">
                        <p class="text-xs text-slate-500">Save as often as you like. Signing locks the record and counts the patient as clerked.</p>
                        @php $plEmail = $appointment->email ?: $appointment->patient?->email; @endphp
                        <label class="flex items-center gap-2 text-xs text-slate-700">
                            <input type="checkbox" name="send_plan" value="1" class="size-4 accent-brand-700" @checked(old('send_plan', true))>
                            On signing, send the medication plan &amp; follow-up date to the patient {{ $plEmail ? '('.$plEmail.')' : '(no email – SMS only)' }}
                        </label>
                    </div>
                    <div class="flex gap-2">
                        <button name="action" value="save" class="btn-secondary" data-loading-text="Saving…">Save draft</button>
                        <button name="action" value="sign" class="btn-primary" data-confirm="Sign this clerking? It can’t be edited afterwards." data-loading-text="Signing…"><x-icon name="lock" class="size-4" /> Sign &amp; finish</button>
                    </div>
                </div>
            @endunless
        </form>

        <aside class="space-y-6">
            <section class="card p-5">
                <div class="flex items-center justify-between gap-2">
                    <h3 class="font-medium text-slate-900">Triage</h3>
                    <a href="{{ route('doctor.triage.create', $appointment) }}" class="text-sm font-medium text-brand-700 hover:underline">{{ $triage ? 'Re-triage' : 'Triage now' }}</a>
                </div>
                @if ($triage)
                    <div class="mt-3 text-sm">
                        <div class="flex items-center justify-between"><x-triage-badge :level="$triage->level" /><span class="text-xs text-slate-500">{{ $triage->created_at->format('j M, g:i a') }}</span></div>
                        @if ($triage->chief_complaint)<p class="mt-2 text-slate-700">{{ $triage->chief_complaint }}</p>@endif
                        @include('clinical.partials.vitals', ['t' => $triage])
                    </div>
                @else
                    <p class="mt-2 text-sm text-slate-500">Not triaged yet.</p>
                @endif
            </section>

            @if ($appointment->notes)
                <section class="card p-5 text-sm">
                    <h3 class="font-medium text-slate-900">Patient’s note when booking</h3>
                    <p class="mt-2 whitespace-pre-line text-slate-700">{{ $appointment->notes }}</p>
                </section>
            @endif

            <section class="card p-5">
                <h3 class="font-medium text-slate-900">Previous clerkings</h3>
                @forelse ($previous as $p)
                    <a href="{{ route('doctor.records.show', $p) }}" target="_blank" class="mt-3 block rounded-xl border border-slate-200 p-3 text-sm hover:border-brand-300 hover:bg-brand-50/50">
                        <div class="flex items-center justify-between gap-2">
                            <span class="font-medium text-slate-900">{{ $p->created_at->format('j M Y') }}</span>
                            @if ($p->risk_level)<span class="inline-flex rounded-full px-2 py-0.5 text-[11px] font-medium ring-1 ring-inset {{ $C::RISK_LEVELS[$p->risk_level][1] }}">{{ $C::RISK_LEVELS[$p->risk_level][0] }} risk</span>@endif
                        </div>
                        <p class="mt-1 text-xs text-slate-500">{{ $p->doctor?->display_name ?? '—' }}{{ $p->isSigned() ? '' : ' · draft' }}</p>
                        @if ($p->diagnosisSummary())<p class="mt-1 text-xs text-slate-700">{{ \Illuminate\Support\Str::limit($p->diagnosisSummary(), 120) }}</p>@endif
                    </a>
                @empty
                    <p class="mt-2 text-sm text-slate-500">No earlier records for this patient.</p>
                @endforelse
            </section>
        </aside>
    </div>
@endsection
