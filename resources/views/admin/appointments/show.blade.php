@extends('layouts.portal')

@section('title', 'Appointment '.$appointment->reference)

@section('actions')
    <a href="{{ route('admin.appointments.index') }}" class="btn-secondary btn-sm">&larr; All appointments</a>
@endsection

@section('content')
    @php
        $phoneDigits = preg_replace('/\D+/', '', $appointment->phone);
        $waNumber = str_starts_with($phoneDigits, '0') ? '254'.substr($phoneDigits, 1) : $phoneDigits;
    @endphp

    @if ($appointment->isDraft())
        <div class="mb-6 rounded-2xl border border-orange-200 bg-orange-50 p-5 text-sm text-orange-900">
            <strong>Not submitted yet.</strong> The patient started this booking but hasn’t completed payment, so the request hasn’t been sent to the clinic. You can record a payment or waive the charge to submit it.
        </div>
    @endif

    @if ($appointment->is_express && in_array($appointment->status, ['pending', 'confirmed']))
        <div class="mb-6 flex items-start gap-3 rounded-2xl border border-amber-300 bg-gradient-to-r from-amber-50 to-amber-100 p-5 text-sm text-amber-950">
            <x-icon name="zap" class="size-5 shrink-0 text-amber-600" />
            <p><strong>{{ config('psychoafia.express.name') }} priority booking.</strong> This patient paid for priority handling{{ $appointment->express_fee ? ' ('.config('psychoafia.currency').' '.number_format((float) $appointment->express_fee).' extra)' : '' }}. Please confirm and look after them first. {{ config('psychoafia.express.response_promise') }}</p>
        </div>
    @endif

    <div class="grid gap-6 xl:grid-cols-[1.5fr_1fr]">
        <div class="space-y-6">
            <section class="card p-6">
                <div class="flex flex-wrap items-start justify-between gap-4">
                    <div>
                        <h2 class="flex flex-wrap items-center gap-2 text-2xl font-medium">{{ $appointment->full_name }} <x-express-badge :appointment="$appointment" size="lg" /> <x-triage-badge :appointment="$appointment" size="lg" />
                @if ($appointment->ageLabel())<span @class(['inline-flex rounded-full px-2.5 py-0.5 text-xs font-semibold ring-1 ring-inset', 'bg-violet-50 text-violet-800 ring-violet-600/20' => \App\Support\ClerkingForms::isChildForm(\App\Support\ClerkingForms::typeForAge($appointment->ageYears())), 'bg-slate-100 text-slate-700 ring-slate-500/20' => ! \App\Support\ClerkingForms::isChildForm(\App\Support\ClerkingForms::typeForAge($appointment->ageYears()))])>{{ $appointment->ageLabel() }}{{ \App\Support\ClerkingForms::isChildForm(\App\Support\ClerkingForms::typeForAge($appointment->ageYears())) ? ' · Child' : '' }}</span>@endif</h2>
                        <p class="mt-1 text-sm text-slate-500">Requested {{ $appointment->created_at->format('j M Y, g:i a') }} ({{ $appointment->created_at->diffForHumans() }})</p>
                    </div>
                    <x-status-pill :appointment="$appointment" class="text-sm" />
                </div>

                <div class="mt-5 flex flex-wrap gap-2">
                    <a href="tel:{{ $appointment->phone }}" class="btn-primary btn-sm"><x-icon name="phone" class="size-4" /> Call {{ $appointment->phone }}</a>
                    <a href="https://wa.me/{{ $waNumber }}?text={{ rawurlencode('Hello '.$appointment->full_name.', this is '.config('psychoafia.name').' regarding your appointment request '.$appointment->reference.'.') }}" target="_blank" rel="noopener" class="btn-secondary btn-sm">WhatsApp</a>
                    @if ($appointment->email)
                        <a href="mailto:{{ $appointment->email }}?subject={{ rawurlencode('Your appointment '.$appointment->reference) }}" class="btn-secondary btn-sm"><x-icon name="mail" class="size-4" /> Email</a>
                    @endif
                </div>

                <dl class="mt-6 grid gap-x-6 gap-y-4 border-t border-slate-100 pt-6 text-sm sm:grid-cols-2">
                    <div><dt class="text-slate-500">Service</dt><dd class="font-medium text-slate-900">{{ $appointment->service?->name ?? 'Not sure yet' }}</dd></div>
                    <div><dt class="text-slate-500">Type</dt><dd class="font-medium text-slate-900">{{ $appointment->mode_label }}</dd></div>
                    <div><dt class="text-slate-500">Preferred date</dt><dd class="font-medium text-slate-900">{{ $appointment->preferred_date->format('l, j F Y') }}</dd></div>
                    <div><dt class="text-slate-500">Preferred session</dt><dd class="font-medium text-slate-900">{{ $appointment->time_label }}
                        @if ($appointment->overbooked) <span class="ml-1 rounded bg-amber-100 px-1.5 py-0.5 text-[11px] font-semibold text-amber-800" title="Booked when the session or day was already full">Overbooked</span> @endif</dd></div>
                    <div><dt class="text-slate-500">Email</dt><dd class="font-medium text-slate-900">{{ $appointment->email ?: '—' }}</dd></div>
                    <div><dt class="text-slate-500">Patient</dt><dd class="font-medium text-slate-900">{{ $appointment->is_first_visit ? 'New patient' : 'Returning patient' }}</dd></div>
                    <div class="sm:col-span-2">
                        <dt class="text-slate-500">Notes from patient</dt>
                        <dd class="mt-1 whitespace-pre-line rounded-xl bg-slate-50 p-4 text-slate-800">{{ $appointment->notes ?: 'No notes provided.' }}</dd>
                    </div>
                    <div><dt class="text-slate-500">Clinician</dt><dd class="font-medium text-slate-900">{{ $appointment->doctor?->display_name ?? 'Not assigned' }}</dd></div>
                    <div><dt class="text-slate-500">Account</dt><dd class="font-medium text-slate-900">
                        @if ($appointment->patient)
                            @can('patients.view')
                                <a href="{{ route('admin.patients.show', $appointment->patient) }}" class="text-brand-700 hover:underline">{{ $appointment->patient->name }}</a>
                            @else
                                {{ $appointment->patient->name }}
                            @endcan
                        @else
                            Guest booking
                        @endif
                    </dd></div>
                    @if ($appointment->doctor_notes && auth()->user()->can('appointments.clinical_notes'))
                        <div class="sm:col-span-2">
                            <dt class="text-slate-500">Clinician’s notes</dt>
                            <dd class="mt-1 whitespace-pre-line rounded-xl bg-sky-50 p-4 text-slate-800">{{ $appointment->doctor_notes }}</dd>
                        </div>
                    @endif
                    @if ($appointment->status === 'cancelled' && $appointment->cancellation_reason)
                        <div class="sm:col-span-2"><dt class="text-slate-500">Cancellation</dt><dd class="font-medium text-slate-900">{{ $appointment->cancellation_reason }} · {{ $appointment->cancelled_at?->format('j M Y, g:i a') }}</dd></div>
                    @endif
                    <div class="sm:col-span-2 text-xs text-slate-400">Privacy consent recorded {{ $appointment->consent_at?->format('j M Y, g:i a') }}
                        @if ($appointment->consent_verified_at)
                            <span class="mt-1 flex items-center gap-1 text-emerald-700"><x-icon name="check" class="size-3.5" /> Consent to assessment &amp; treatment confirmed by code {{ $appointment->consent_verified_at->format('j M Y, g:i a') }} ({{ $appointment->consent_verified_via }})</span>
                        @elseif ($appointment->treatment_consent_at)
                            <span class="mt-1 block text-slate-500">Consent to assessment &amp; treatment ticked {{ $appointment->treatment_consent_at->format('j M Y, g:i a') }} (not confirmed by code)</span>
                        @elseif (\App\Services\ConsentOtp::enabled())
                            <span class="mt-1 block text-amber-700">No consent to treatment recorded – take verbal or written consent at the visit.</span>
                        @endif
                        @if ($appointment->treatment_consent_text)
                            <details class="mt-2">
                                <summary class="cursor-pointer font-medium text-brand-700">View the consent form the patient agreed to</summary>
                                <div class="mt-2 max-h-72 overflow-y-auto whitespace-pre-line rounded-lg bg-slate-50 p-3 text-slate-600">{{ $appointment->treatment_consent_text }}</div>
                            </details>
                        @endif
                    </div>
                </dl>
            </section>

            @if (auth()->user()->can('appointments.triage') || auth()->user()->can('appointments.clinical_notes'))
                @include('appointments.partials.clinical-card', [
                    'triageUrl' => auth()->user()->can('appointments.triage') ? route('admin.triage.create', $appointment) : null,
                    'recordUrl' => $appointment->clinicalRecord && auth()->user()->can('appointments.clinical_notes') ? route('admin.appointments.clerking', $appointment) : null,
                    'planUrl' => $appointment->clinicalRecord && auth()->user()->can('appointments.clinical_notes') ? route('admin.appointments.plan', $appointment) : null,
                ])
            @endif

            @include('appointments.partials.shared-screenings', ['screenings' => $screenings])

            @if ($history->isNotEmpty())
                <section class="card p-6">
                    <h3 class="font-sans text-base font-semibold text-slate-900">Other requests from this phone number</h3>
                    <ul class="mt-3 divide-y divide-slate-100 text-sm">
                        @foreach ($history as $h)
                            <li class="flex items-center justify-between py-3">
                                <a href="{{ route('admin.appointments.show', $h) }}" class="font-mono text-brand-700 hover:underline">{{ $h->reference }}</a>
                                <span class="text-slate-500">{{ $h->created_at->format('j M Y') }}</span>
                                <span class="rounded-full px-2.5 py-0.5 text-xs ring-1 ring-inset {{ $h->status_classes }}">{{ $h->status_label }}</span>
                            </li>
                        @endforeach
                    </ul>
                </section>
            @endif
        </div>

        <div class="space-y-6">
            @include('admin.partials.payment-panel', ['appointment' => $appointment])

            @include('appointments.partials.transfer-history', ['appointment' => $appointment])

            @if ($appointment->clerked_at || $appointment->completed_at)
                <section class="card p-6 text-sm">
                    <h3 class="font-sans text-base font-semibold text-slate-900">Clinical progress</h3>
                    @if ($appointment->clerked_at)
                        <p class="mt-2 text-slate-600">Clerked by <strong class="text-slate-900">{{ $appointment->clerkedBy?->display_name ?? '—' }}</strong> · {{ $appointment->clerked_at->format('j M Y, g:i a') }}</p>
                    @endif
                    @if ($appointment->completed_at)
                        <p class="mt-1 text-slate-600">Seen by <strong class="text-slate-900">{{ $appointment->seenBy?->display_name ?? '—' }}</strong> · {{ $appointment->completed_at->format('j M Y, g:i a') }}</p>
                    @endif
                </section>
            @endif

            @include('appointments.partials.video-panel', ['appointment' => $appointment, 'meetingRoute' => 'admin.appointments.meeting'])

            @can('appointments.manage')
            <form method="POST" action="{{ route('admin.appointments.update', $appointment) }}" class="card space-y-5 p-6">
                @csrf @method('PATCH')
                <h3 class="font-sans text-base font-semibold text-slate-900">Update appointment</h3>

                <div>
                    <label for="status" class="label">Status</label>
                    <select id="status" name="status" class="input">
                        @foreach (\App\Models\Appointment::STATUSES as $key => $label)
                            <option value="{{ $key }}" @selected(old('status', $appointment->status) === $key)>{{ $label }}</option>
                        @endforeach
                    </select>
                    @error('status') <p class="field-error">{{ $message }}</p> @enderror
                </div>

                <div>
                    <label for="doctor_id" class="label">Assigned clinician</label>
                    <select id="doctor_id" name="doctor_id" class="input @error('doctor_id') input-error @enderror">
                        <option value="">— Not assigned —</option>
                        @foreach ($doctors as $doc)
                            @php $docBlocked = \App\Services\LicenseTracker::blocks($doc); @endphp
                            <option value="{{ $doc->id }}" @selected((string) old('doctor_id', $appointment->doctor_id) === (string) $doc->id) @disabled($docBlocked && (int) $appointment->doctor_id !== (int) $doc->id)>
                                {{ $doc->display_name }}{{ $docBlocked ? ' – licence '.(\App\Services\LicenseTracker::state($doc) === 'expired' ? 'expired' : 'not valid') : ($doc->services->contains('id', $appointment->service_id) ? '' : ' (doesn’t list this service)') }}
                            </option>
                        @endforeach
                    </select>
                    @error('doctor_id') <p class="field-error">{{ $message }}</p> @enderror
                    <input name="transfer_reason" value="{{ old('transfer_reason') }}" placeholder="Reason, if changing clinician (optional)" class="input mt-2 text-sm">
                </div>

                @include('appointments.partials.mode-fields', ['appointment' => $appointment])

                <div>
                    @include('appointments.partials.confirm-time')
                </div>

                <div>
                    <label for="admin_notes" class="label">Internal notes <span class="font-normal text-slate-400">(staff only)</span></label>
                    <textarea id="admin_notes" name="admin_notes" rows="5" class="input">{{ old('admin_notes', $appointment->admin_notes) }}</textarea>
                </div>


                <label class="flex items-start gap-3 rounded-xl bg-slate-50 p-3 text-sm text-slate-700">
                    <input type="checkbox" name="notify_patient" value="1" class="mt-0.5 size-4 accent-brand-700" @checked(old('notify_patient', true))>
                    <span>Notify the patient by SMS/email when I confirm, reschedule or cancel
                        <span class="block text-xs text-slate-500">Uses the templates in Settings → Notifications.</span></span>
                </label>

                <button class="btn-primary w-full" data-loading-text="Saving…">Save changes</button>
            </form>
            @else
            <div class="card p-6 text-sm text-slate-500">You can view this appointment but not change it. Ask an administrator if you need to.</div>
            @endcan

            @can('appointments.delete')
            <form method="POST" action="{{ route('admin.appointments.destroy', $appointment) }}" data-confirm="Delete appointment {{ $appointment->reference }}? This cannot be undone." class="card p-6">
                @csrf @method('DELETE')
                <h3 class="font-sans text-base font-semibold text-slate-900">Delete</h3>
                <p class="mt-1 text-sm text-slate-500">Permanently remove this request, e.g. spam or a duplicate.</p>
                <button class="btn-danger btn-sm mt-4"><x-icon name="trash" class="size-4" /> Delete appointment</button>
            </form>
            @endcan
            @include('admin.audit.recent', ['filter' => ['appointment' => $appointment->id], 'where' => fn ($q) => $q->where('appointment_id', $appointment->id)])
        </div>
    </div>
@endsection
