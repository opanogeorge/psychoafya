@extends('layouts.portal')

@section('title', 'Appointment '.$appointment->reference)

@section('actions')
    <a href="{{ route('doctor.appointments.index') }}" class="btn-secondary btn-sm">&larr; My appointments</a>
@endsection

@section('content')
    @php
        $isMine = (int) $appointment->doctor_id === (int) auth()->id();
        $pp = $appointment->patient?->patientProfile;
        $phoneDigits = preg_replace('/\D+/', '', $appointment->phone);
        $waNumber = str_starts_with($phoneDigits, '0') ? '254'.substr($phoneDigits, 1) : $phoneDigits;
    @endphp

    @unless ($isMine)
        <div class="mb-6 flex flex-wrap items-center justify-between gap-4 rounded-2xl border border-sky-200 bg-sky-50 p-5 text-sm text-sky-900">
            <p>This request isn’t assigned to anyone yet.</p>
            <form method="POST" action="{{ route('doctor.appointments.claim', $appointment) }}">
                @csrf
                <button class="btn-primary btn-sm">Take this request</button>
            </form>
        </div>
    @endunless

    <div class="grid gap-6 xl:grid-cols-[1.5fr_1fr]">
        <div class="space-y-6">
            <section class="card p-6">
                <div class="flex flex-wrap items-start justify-between gap-4">
                    <div>
                        <h2 class="flex flex-wrap items-center gap-2 text-2xl font-medium">{{ $appointment->full_name }} <x-express-badge :appointment="$appointment" size="lg" /> <x-triage-badge :appointment="$appointment" size="lg" />
                @if ($appointment->ageLabel())<span @class(['inline-flex rounded-full px-2.5 py-0.5 text-xs font-semibold ring-1 ring-inset', 'bg-violet-50 text-violet-800 ring-violet-600/20' => \App\Support\ClerkingForms::isChildForm(\App\Support\ClerkingForms::typeForAge($appointment->ageYears())), 'bg-slate-100 text-slate-700 ring-slate-500/20' => ! \App\Support\ClerkingForms::isChildForm(\App\Support\ClerkingForms::typeForAge($appointment->ageYears()))])>{{ $appointment->ageLabel() }}{{ \App\Support\ClerkingForms::isChildForm(\App\Support\ClerkingForms::typeForAge($appointment->ageYears())) ? ' · Child' : '' }}</span>@endif</h2>
                        <p class="mt-1 text-sm text-slate-500">
                            {{ $appointment->is_first_visit ? 'New patient' : 'Returning patient' }}
                            @if ($pp?->age) · {{ $pp->age }} years @endif
                            @if ($pp?->gender) · {{ $pp->gender }} @endif
                            @if ($appointment->patient) · <span class="text-brand-700">Has patient account</span> @endif
                        </p>
                        @if ($appointment->consent_verified_at)
                            <p class="mt-1 flex items-center gap-1 text-xs font-medium text-emerald-700"><x-icon name="check" class="size-3.5" /> Consented to assessment &amp; treatment (confirmed by code, {{ $appointment->consent_verified_at->format('j M Y') }})</p>
                        @elseif (\App\Services\ConsentOtp::enabled() && ! $appointment->treatment_consent_at)
                            <p class="mt-1 text-xs font-medium text-amber-700">No consent to treatment on record – take consent at the start of the visit.</p>
                        @endif
                    </div>
                    <x-status-pill :appointment="$appointment" class="text-sm" />
                </div>

                @if ($isMine)
                    <div class="mt-5 flex flex-wrap gap-2">
                        <a href="tel:{{ $appointment->phone }}" class="btn-primary btn-sm"><x-icon name="phone" class="size-4" /> Call {{ $appointment->phone }}</a>
                        <a href="https://wa.me/{{ $waNumber }}" target="_blank" rel="noopener" class="btn-secondary btn-sm">WhatsApp</a>
                        @if ($appointment->email)
                            <a href="mailto:{{ $appointment->email }}?subject={{ rawurlencode('Your appointment '.$appointment->reference) }}" class="btn-secondary btn-sm"><x-icon name="mail" class="size-4" /> Email</a>
                        @endif
                    </div>
                @endif

                <dl class="mt-6 grid gap-x-6 gap-y-4 border-t border-slate-100 pt-6 text-sm sm:grid-cols-2">
                    <div><dt class="text-slate-500">Service</dt><dd class="font-medium text-slate-900">{{ $appointment->service?->name ?? 'Not specified' }}</dd></div>
                    <div><dt class="text-slate-500">Type</dt><dd class="font-medium text-slate-900">{{ $appointment->mode_label }}</dd></div>
                    <div><dt class="text-slate-500">Requested</dt><dd class="font-medium text-slate-900">{{ $appointment->preferred_date->format('D j M Y') }}, {{ $appointment->time_label }}</dd></div>
                    @if ($appointment->amount_due !== null && $appointment->payment_status !== 'not_required')
                        <div><dt class="text-slate-500">Payment</dt><dd><span class="inline-flex rounded-full px-2.5 py-0.5 text-xs font-medium ring-1 ring-inset {{ $appointment->payment_classes }}">{{ $appointment->payment_label }}</span></dd></div>
                    @endif
                    <div><dt class="text-slate-500">Confirmed for</dt><dd class="font-medium text-slate-900">{{ $appointment->confirmed_for?->format('D j M Y, g:i a') ?? '—' }}</dd></div>
                    <div class="sm:col-span-2">
                        <dt class="text-slate-500">Patient’s note</dt>
                        <dd class="mt-1 whitespace-pre-line rounded-xl bg-slate-50 p-4 text-slate-800">{{ $appointment->notes ?: 'No note provided.' }}</dd>
                    </div>
                </dl>

                @if ($isMine && $pp && ($pp->emergency_contact_name || $pp->insurance_provider))
                    <dl class="mt-6 grid gap-x-6 gap-y-4 border-t border-slate-100 pt-6 text-sm sm:grid-cols-2">
                        @if ($pp->emergency_contact_name)
                            <div><dt class="text-slate-500">Emergency contact</dt><dd class="font-medium text-slate-900">{{ $pp->emergency_contact_name }}{{ $pp->emergency_contact_relationship ? ' ('.$pp->emergency_contact_relationship.')' : '' }} · {{ $pp->emergency_contact_phone }}</dd></div>
                        @endif
                        @if ($pp->insurance_provider)
                            <div><dt class="text-slate-500">Insurance</dt><dd class="font-medium text-slate-900">{{ $pp->insurance_provider }}</dd></div>
                        @endif
                    </dl>
                @endif
            </section>

            @if ($isMine)
                @include('appointments.partials.clinical-card', [
                    'clerkingUrl' => route('doctor.clerking.edit', $appointment),
                    'triageUrl' => route('doctor.triage.create', $appointment),
                    'recordUrl' => $appointment->clinicalRecord ? route('doctor.records.show', $appointment->clinicalRecord) : null,
                    'planUrl' => $appointment->clinicalRecord ? route('doctor.records.plan', $appointment->clinicalRecord) : null,
                ])
                @include('appointments.partials.shared-screenings', ['screenings' => $screenings])
            @endif

            @if ($history->isNotEmpty())
                <section class="card p-6">
                    <h3 class="font-sans text-base font-semibold text-slate-900">Previous appointments with you</h3>
                    <ul class="mt-3 divide-y divide-slate-100 text-sm">
                        @foreach ($history as $h)
                            <li class="py-3">
                                <div class="flex items-center justify-between gap-3">
                                    <a href="{{ route('doctor.appointments.show', $h) }}" class="font-medium text-brand-700 hover:underline">{{ ($h->confirmed_for ?? $h->preferred_date)->format('j M Y') }} · {{ $h->service?->name ?? 'Consultation' }}</a>
                                    <x-status-pill :appointment="$h" />
                                </div>
                                @if ($h->clinicalRecord?->diagnosisSummary())
                                    <p class="mt-1 text-xs text-slate-700"><span class="text-slate-500">Dx:</span> {{ $h->clinicalRecord->diagnosisSummary() }} · <a href="{{ route('doctor.records.show', $h->clinicalRecord) }}" target="_blank" class="text-brand-700 hover:underline">clerking</a></p>
                                @endif
                                @if ($h->doctor_notes)
                                    <p class="mt-1 line-clamp-2 text-slate-500">{{ $h->doctor_notes }}</p>
                                @endif
                            </li>
                        @endforeach
                    </ul>
                </section>
            @endif
        </div>

        @if ($isMine)
            <div class="space-y-6 self-start">
            @include('appointments.partials.video-panel', ['appointment' => $appointment, 'meetingRoute' => 'doctor.appointments.meeting'])

            <form method="POST" action="{{ route('doctor.appointments.update', $appointment) }}" class="card space-y-5 p-6">
                @csrf @method('PATCH')
                <h3 class="font-sans text-base font-semibold text-slate-900">Update appointment</h3>

                <div>
                    <label for="status" class="label">Status</label>
                    <select id="status" name="status" class="input">
                        @foreach (\App\Models\Appointment::STATUSES as $key => $label)
                            <option value="{{ $key }}" @selected(old('status', $appointment->status) === $key)>{{ $label }}</option>
                        @endforeach
                    </select>
                </div>

                @include('appointments.partials.mode-fields', ['appointment' => $appointment])

                <div>
                    @include('appointments.partials.confirm-time')
                </div>

                <div>
                    <label for="doctor_notes" class="label">Further notes <span class="font-normal text-slate-400">(clinicians &amp; admin only)</span></label>
                    <textarea id="doctor_notes" name="doctor_notes" rows="4" class="input" placeholder="Quick notes, phone calls, addenda after the clerking was signed">{{ old('doctor_notes', $appointment->doctor_notes) }}</textarea>
                    <p class="mt-1.5 text-xs text-slate-500">Patients cannot see these notes. Use <a href="{{ route('doctor.clerking.edit', $appointment) }}" class="font-medium text-brand-700 hover:underline">Clerking</a> for the full history, MSE, diagnosis and plan.</p>
                </div>


                <label class="flex items-start gap-3 text-sm text-slate-700">
                    <input type="checkbox" name="clerked" value="1" class="mt-0.5 size-4 accent-brand-700" @checked($appointment->clerked_at) @disabled($appointment->clerked_at)>
                    <span>{{ $appointment->clerked_at ? 'Clerked '.$appointment->clerked_at->format('j M, g:i a') : 'I have clerked this patient' }}
                        <span class="block text-xs text-slate-500">Counts towards your workload. Signing the clerking record also marks it. Set status to <em>Completed</em> once the patient has been seen.</span></span>
                </label>

                <label class="flex items-start gap-3 rounded-xl bg-slate-50 p-3 text-sm text-slate-700">
                    <input type="checkbox" name="notify_patient" value="1" class="mt-0.5 size-4 accent-brand-700" @checked(old('notify_patient', true))>
                    <span>Notify the patient by SMS/email when I confirm, reschedule or cancel
                        <span class="block text-xs text-slate-500">Uses the templates in Settings → Notifications.</span></span>
                </label>

                <button class="btn-primary w-full" data-loading-text="Saving…">Save</button>
            </form>

            {{-- Not available? Transfer to another consultant --}}
            @if (in_array($appointment->status, ['pending', 'confirmed']) && $candidates->isNotEmpty())
                <details class="card p-6" @if ($errors->has('to_doctor_id') || $errors->has('reason')) open @endif>
                    <summary class="cursor-pointer font-sans text-base font-semibold text-slate-900">Not available? Transfer to another consultant</summary>
                    <form method="POST" action="{{ route('doctor.appointments.transfer', $appointment) }}" class="mt-4 space-y-4">
                        @csrf
                        <div class="max-h-72 space-y-2 overflow-y-auto pr-1">
                            @foreach ($candidates as $c)
                                <label class="flex cursor-pointer items-start gap-3 rounded-xl border border-slate-200 p-3 text-sm has-[:checked]:border-brand-500 has-[:checked]:bg-brand-50">
                                    <input type="radio" name="to_doctor_id" value="{{ $c->id }}" class="mt-1 accent-brand-700" @checked((string) old('to_doctor_id') === (string) $c->id)>
                                    <span class="flex-1">
                                        <span class="flex items-center justify-between gap-2">
                                            <span class="font-medium text-slate-900">{{ $c->display_name }}</span>
                                            <span class="text-xs text-slate-500">{{ $c->load_that_day }} on that day</span>
                                        </span>
                                        <span class="mt-1 flex flex-wrap gap-1 text-[11px]">
                                            <span @class(['rounded px-1.5 py-0.5', 'bg-emerald-50 text-emerald-700' => $c->offers_service, 'bg-rose-50 text-rose-700' => ! $c->offers_service])>{{ $c->offers_service ? 'Offers this service' : 'Doesn’t list this service' }}</span>
                                            @if ($c->in_session) <span class="rounded bg-violet-50 px-1.5 py-0.5 text-violet-700">On this session</span> @endif
                                            @if ($appointment->isRemote()) <span @class(['rounded px-1.5 py-0.5', 'bg-sky-50 text-sky-700' => $c->video_ok, 'bg-rose-50 text-rose-700' => ! $c->video_ok])>{{ $c->video_ok ? 'Does video' : 'No video' }}</span> @endif
                                        </span>
                                    </span>
                                </label>
                            @endforeach
                        </div>
                        @error('to_doctor_id') <p class="field-error">{{ $message }}</p> @enderror
                        <div>
                            <label for="reason" class="label">Reason</label>
                            <input id="reason" name="reason" value="{{ old('reason') }}" placeholder="e.g. On leave that day" class="input @error('reason') input-error @enderror">
                            @error('reason') <p class="field-error">{{ $message }}</p> @enderror
                        </div>
                        <label class="flex items-center gap-2 text-sm text-slate-700">
                            <input type="checkbox" name="notify_patient" value="1" class="size-4 accent-brand-700" checked> Let the patient know about the change
                        </label>
                        <button class="btn-secondary w-full" data-loading-text="Transferring…">Transfer appointment</button>
                        <p class="text-xs text-slate-500">Best matches are listed first. The new clinician is notified, and the clinic office is told.</p>
                    </form>
                </details>
            @endif

            @include('appointments.partials.transfer-history', ['appointment' => $appointment])
            </div>
        @endif
    </div>
@endsection
