@extends('layouts.app')

@section('title', 'Book an appointment')
@section('description', 'Request an in-person or telepsychiatry appointment with a psychiatrist or clinical psychologist at '.config('psychoafia.name').'.')

@section('content')
    @include('partials.page-header', [
        'eyebrow' => 'Book an appointment',
        'title' => 'Request an appointment',
        'intro' => 'Tell us a little about what you need. We will call or message you to confirm a time, usually within one working day.',
    ])

    <section class="py-16">
        <div class="container-site grid gap-10 lg:grid-cols-[1.6fr_1fr]">
            <form method="POST" action="{{ route('appointments.store') }}" class="card space-y-8 p-7 sm:p-10" novalidate>
                @csrf
                <div class="hidden" aria-hidden="true"><input type="text" name="website" tabindex="-1" autocomplete="off"></div>

                @if (config('psychoafia.booking.notice'))
                    <div class="flex gap-3 rounded-xl border border-sky-200 bg-sky-50 p-4 text-sm text-sky-900">
                        <x-icon name="alert" class="size-5 shrink-0" /> <p>{{ config('psychoafia.booking.notice') }}</p>
                    </div>
                @endif

                @if ($errors->any())
                    <div class="rounded-xl border border-rose-200 bg-rose-50 p-4 text-sm text-rose-800" role="alert">
                        <p class="font-semibold">Please fix the following:</p>
                        <ul class="mt-2 list-disc space-y-0.5 pl-5">
                            @foreach ($errors->all() as $error)
                                <li>{{ $error }}</li>
                            @endforeach
                        </ul>
                    </div>
                @endif

                {{-- 1. Service --}}
                <fieldset>
                    <legend class="font-serif text-xl font-medium text-brand-900">1. What would you like help with?</legend>
                    @php
                        $videoOn = config('psychoafia.telepsychiatry.enabled');
                        $currentMode = old('mode', $defaultMode);
                    @endphp

                    <p class="label mt-4">How would you like to be seen?</p>
                    <div class="grid gap-3 sm:grid-cols-2" data-mode-picker>
                        <label class="flex cursor-pointer items-start gap-3 rounded-xl border border-slate-300 bg-white p-4 transition has-[:checked]:border-brand-600 has-[:checked]:bg-brand-50 has-[:checked]:ring-4 has-[:checked]:ring-brand-100">
                            <input type="radio" name="mode" value="in_person" class="mt-1 accent-brand-700" @checked($currentMode === 'in_person' || ! $videoOn)>
                            <span>
                                <span class="flex items-center gap-2 font-medium text-slate-900"><x-icon name="map-pin" class="size-4 text-brand-600" /> In person</span>
                                <span class="mt-0.5 block text-sm text-slate-500">At our clinic{{ config('psychoafia.contact.address') ? ' in '.config('psychoafia.contact.address') : '' }}.</span>
                            </span>
                        </label>
                        @if ($videoOn)
                            <label class="flex cursor-pointer items-start gap-3 rounded-xl border border-slate-300 bg-white p-4 transition has-[:checked]:border-brand-600 has-[:checked]:bg-brand-50 has-[:checked]:ring-4 has-[:checked]:ring-brand-100">
                                <input type="radio" name="mode" value="telepsychiatry" class="mt-1 accent-brand-700" @checked($currentMode === 'telepsychiatry')>
                                <span>
                                    <span class="flex items-center gap-2 font-medium text-slate-900"><x-icon name="video" class="size-4 text-brand-600" /> Remotely by video</span>
                                    <span class="mt-0.5 block text-sm text-slate-500">Telepsychiatry from home, by secure video link.</span>
                                </span>
                            </label>
                        @endif
                    </div>
                    @error('mode') <p class="field-error">{{ $message }}</p> @enderror

                    @if ($videoOn)
                        <div data-video-only @class(['mt-5 space-y-5 rounded-2xl border border-sky-200 bg-sky-50/60 p-5', 'hidden' => $currentMode !== 'telepsychiatry'])>
                            <div class="flex gap-3 text-sm text-sky-900">
                                <x-icon name="video" class="size-5 shrink-0" />
                                <div>
                                    <p class="font-semibold">About video consultations</p>
                                    <p class="mt-1">We’ll send you a secure link (by SMS and email) once your appointment is confirmed. You’ll need:</p>
                                    <ul class="mt-2 list-disc space-y-0.5 pl-5">
                                        @foreach (preg_split('/\R/', (string) config('psychoafia.telepsychiatry.requirements')) as $req)
                                            @if (trim($req) !== '') <li>{{ trim($req) }}</li> @endif
                                        @endforeach
                                    </ul>
                                </div>
                            </div>

                            @if (config('psychoafia.telepsychiatry.require_location'))
                                <div>
                                    <label for="remote_location" class="label">Where will you be during the session?</label>
                                    <input id="remote_location" name="remote_location" value="{{ old('remote_location') }}" placeholder="e.g. Home – Milimani, Kisumu" class="input @error('remote_location') input-error @enderror">
                                    @error('remote_location') <p class="field-error">{{ $message }}</p> @else <p class="mt-1.5 text-xs text-slate-500">Town and area is enough. We only use this to get you help quickly in an emergency.</p> @enderror
                                </div>
                            @endif

                            <label class="flex items-start gap-3 text-sm text-slate-700">
                                <input type="checkbox" name="telehealth_consent" value="1" class="mt-0.5 size-4 accent-brand-700" @checked(old('telehealth_consent'))>
                                <span>I agree to have my consultation by video. I understand it takes place over the internet, that I should be somewhere private, and that it is not for emergencies.</span>
                            </label>
                            @error('telehealth_consent') <p class="field-error">{{ $message }}</p> @enderror
                        </div>
                    @endif

                    <div class="mt-6">
                        <label for="service_id" class="label">Service</label>
                        <select id="service_id" name="service_id" class="input @error('service_id') input-error @enderror">
                            <option value="">I’m not sure yet – please advise me</option>
                            @foreach ($services as $service)
                                <option value="{{ $service->id }}" data-video="{{ $service->offers_telehealth ? 1 : 0 }}" data-express="{{ $service->expressCharge() ?? '' }}" data-fee="{{ $service->chargeAtBooking() ?? 0 }}" @selected((string) old('service_id', $selected) === (string) $service->id)>{{ $service->name }}{{ $service->offers_telehealth ? '' : ' (in person only)' }}</option>
                            @endforeach
                        </select>
                        @error('service_id') <p class="field-error">{{ $message }}</p> @enderror
                    </div>

                    @if ($doctors->isNotEmpty())
                        <div class="mt-5">
                            <label for="doctor_id" class="label">Preferred clinician <span class="font-normal text-slate-400">(optional)</span></label>
                            <select id="doctor_id" name="doctor_id" class="input @error('doctor_id') input-error @enderror" data-filter-by="service_id">
                                <option value="">Any available clinician</option>
                                @foreach ($doctors as $doc)
                                    <option value="{{ $doc->id }}" data-services="{{ $doc->services->pluck('id')->implode(',') }}" data-video="{{ $doc->doctorProfile->offers_telehealth ? 1 : 0 }}"
                                            data-avail="{{ json_encode(\App\Services\DoctorAvailability::for($doc->id), JSON_HEX_TAG | JSON_HEX_APOS | JSON_HEX_QUOT | JSON_HEX_AMP) }}"
                                            data-avail-text="{{ \App\Services\DoctorAvailability::summary(\App\Services\DoctorAvailability::for($doc->id)) }}"
                                            data-offers="{{ json_encode($doc->services->mapWithKeys(fn ($s) => [$s->id => ['fee' => \App\Services\DoctorFees::enabled() && ! $s->payment_exempt ? $s->pivot->fee : null, 'format' => $s->pivot->visit_format ?? 'both']]), JSON_HEX_TAG | JSON_HEX_APOS | JSON_HEX_QUOT | JSON_HEX_AMP) }}"
                                            @selected((string) old('doctor_id', $selectedDoctor) === (string) $doc->id)>
                                        {{ $doc->display_name }} – {{ $doc->doctorProfile->specialty }}
                                    </option>
                                @endforeach
                            </select>
                            @error('doctor_id') <p class="field-error">{{ $message }}</p> @else <p class="mt-1.5 text-xs text-slate-500" data-doctor-hint></p> @enderror
                            <p class="mt-1 hidden text-xs font-medium text-brand-700" data-doctor-avail></p>
                        </div>
                    @endif

                </fieldset>

                {{-- Express (VIP) priority option --}}
                @if (config('psychoafia.express.enabled'))
                    <div class="-mt-2" data-express-box>
                        <label class="flex cursor-pointer items-start gap-4 rounded-2xl border-2 border-amber-200 bg-gradient-to-br from-amber-50 to-white p-5 transition has-[:checked]:border-amber-400 has-[:checked]:shadow-lg has-[:checked]:shadow-amber-500/10">
                            <input type="checkbox" name="is_express" value="1" class="mt-1 size-5 accent-amber-500" data-express-toggle @checked(old('is_express'))>
                            <span class="flex-1">
                                <span class="flex flex-wrap items-center gap-2">
                                    <x-express-badge size="lg" />
                                    <span class="font-semibold text-slate-900">Upgrade to priority care</span>
                                    <span class="ml-auto rounded-full bg-white px-3 py-1 text-sm font-semibold text-amber-800 ring-1 ring-amber-200" data-express-price>
                                        + {{ config('psychoafia.currency') }} {{ config('psychoafia.express.surcharge_type') === 'percent' ? config('psychoafia.express.surcharge').'%' : number_format((float) config('psychoafia.express.surcharge')) }}
                                    </span>
                                </span>
                                <span class="mt-2 block text-sm text-slate-600">{{ config('psychoafia.express.description') }}</span>
                                @if (config('psychoafia.express.response_promise'))
                                    <span class="mt-1 block text-xs font-medium text-amber-800">{{ config('psychoafia.express.response_promise') }}</span>
                                @endif
                                <span class="mt-1 hidden text-xs text-slate-500" data-express-unavailable>Not available for the selected service.</span>
                            </span>
                        </label>
                        @error('is_express') <p class="field-error">{{ $message }}</p> @enderror
                    </div>
                @endif

                {{-- 2. Timing --}}
                <div class="border-t border-slate-200 pt-8"><fieldset class="">
                    <legend class="font-serif text-xl font-medium text-brand-900">2. When suits you?</legend>
                    {{-- Calendar of open days → sessions with places left (Admin → Clinic schedule) --}}
                    <div class="mt-4 grid gap-6 lg:grid-cols-[1.1fr_1fr]" data-booking-calendar
                         data-availability='@json($availability)'
                         data-selected-date="{{ old('preferred_date') }}" data-selected-session="{{ old('preferred_time') }}">
                        <input type="hidden" name="preferred_date" value="{{ old('preferred_date') }}" data-date-input>
                        <input type="hidden" name="preferred_time" value="{{ old('preferred_time') }}" data-session-input>

                        <div class="rounded-2xl border border-slate-200 bg-white p-4">
                            <div class="flex items-center justify-between">
                                <button type="button" class="rounded-lg p-2 text-slate-500 hover:bg-slate-100 disabled:opacity-30" data-cal-prev aria-label="Previous month"><x-icon name="arrow-right" class="size-4 rotate-180" /></button>
                                <p class="font-semibold text-slate-900" data-cal-title></p>
                                <button type="button" class="rounded-lg p-2 text-slate-500 hover:bg-slate-100 disabled:opacity-30" data-cal-next aria-label="Next month"><x-icon name="arrow-right" class="size-4" /></button>
                            </div>
                            <div class="mt-3 grid grid-cols-7 gap-1 text-center text-[11px] font-semibold uppercase tracking-wide text-slate-400">
                                <span>Mon</span><span>Tue</span><span>Wed</span><span>Thu</span><span>Fri</span><span>Sat</span><span>Sun</span>
                            </div>
                            <div class="mt-1 grid grid-cols-7 gap-1" data-cal-grid></div>
                            <div class="mt-3 flex flex-wrap gap-x-4 gap-y-1 text-[11px] text-slate-500">
                                <span class="flex items-center gap-1.5"><span class="size-2.5 rounded-full bg-emerald-500"></span> Available</span>
                                <span class="flex items-center gap-1.5"><span class="size-2.5 rounded-full bg-amber-500"></span> Few places left</span>
                                <span class="flex items-center gap-1.5"><span class="size-2.5 rounded-full bg-slate-300"></span> Full or closed</span>
                            </div>
                        </div>

                        <div>
                            <p class="label" data-sessions-title>Choose a day first</p>
                            <div class="space-y-2" data-sessions>
                                <p class="rounded-xl border border-dashed border-slate-300 p-5 text-center text-sm text-slate-500">Pick a day on the calendar to see the available sessions.</p>
                            </div>
                            @error('preferred_date') <p class="field-error">{{ $message }}</p> @enderror
                            @error('preferred_time') <p class="field-error">{{ $message }}</p> @enderror
                        </div>
                    </div>
                    <noscript><p class="mt-3 rounded-xl bg-amber-50 p-3 text-sm text-amber-900">Please turn on JavaScript to choose a date, or call {{ config('psychoafia.contact.phone') }} to book.</p></noscript>
                    <p class="mt-3 text-sm text-slate-500">This is a request for a session. We’ll confirm your exact time with you.</p>
                </fieldset></div>

                {{-- 3. Details --}}
                <div class="border-t border-slate-200 pt-8"><fieldset class="">
                    <legend class="font-serif text-xl font-medium text-brand-900">3. Your details</legend>
                    @guest
                        <p class="mt-2 text-sm text-slate-500">Have an account? <a href="{{ route('login') }}" class="font-medium text-brand-700 underline">Log in</a> to fill this in automatically and track your booking.</p>
                    @endguest
                    <div class="mt-4 grid gap-5 sm:grid-cols-2">
                        <div class="sm:col-span-2">
                            <label for="full_name" class="label">Full name</label>
                            <input id="full_name" name="full_name" value="{{ old('full_name', $prefill['full_name'] ?? '') }}" autocomplete="name" required class="input @error('full_name') input-error @enderror">
                            @error('full_name') <p class="field-error">{{ $message }}</p> @enderror
                        </div>
                        <div>
                            <label for="phone" class="label">Phone number</label>
                            <input id="phone" type="tel" name="phone" value="{{ old('phone', $prefill['phone'] ?? '') }}" placeholder="07xx xxx xxx" autocomplete="tel" required class="input @error('phone') input-error @enderror">
                            @error('phone') <p class="field-error">{{ $message }}</p> @enderror
                        </div>
                        <div>
                            <label for="email" class="label">Email <span class="font-normal text-slate-400">(optional)</span></label>
                            <input id="email" type="email" name="email" value="{{ old('email', $prefill['email'] ?? '') }}" autocomplete="email" class="input @error('email') input-error @enderror">
                            @error('email') <p class="field-error">{{ $message }}</p> @enderror
                        </div>
                        <div>
                            <label for="date_of_birth" class="label">Date of birth <span class="text-rose-600">*</span></label>
                            <input id="date_of_birth" type="date" name="date_of_birth" value="{{ old('date_of_birth', $prefill['date_of_birth'] ?? '') }}" max="{{ today()->toDateString() }}" required autocomplete="bday" class="input @error('date_of_birth') input-error @enderror">
                            <p class="mt-1 text-xs text-slate-500">Booking for a child? Enter the child’s date of birth.</p>
                            @error('date_of_birth') <p class="field-error">{{ $message }}</p> @enderror
                        </div>
                        <div>
                            <label for="gender" class="label">Sex <span class="font-normal text-slate-400">(optional)</span></label>
                            <select id="gender" name="gender" class="input">
                                <option value="">—</option>
                                @foreach (\App\Models\PatientProfile::GENDERS as $g)
                                    <option @selected(old('gender', $prefill['gender'] ?? '') === $g)>{{ $g }}</option>
                                @endforeach
                            </select>
                        </div>
                        <div class="sm:col-span-2">
                            <label class="flex items-center gap-3 text-sm text-slate-700">
                                <input type="hidden" name="is_first_visit" value="0">
                                <input type="checkbox" name="is_first_visit" value="1" class="size-4 accent-brand-700" @checked(old('is_first_visit', '1') == '1')>
                                This is my first visit to {{ config('psychoafia.name') }}
                            </label>
                        </div>
                        <div class="sm:col-span-2">
                            <label for="notes" class="label">Anything you’d like us to know? <span class="font-normal text-slate-400">(optional)</span></label>
                            <textarea id="notes" name="notes" rows="4" class="input @error('notes') input-error @enderror"
                                      placeholder="For example: the main concern, who the appointment is for, or a referral from your doctor. Share only what you’re comfortable with.">{{ old('notes') }}</textarea>
                            @error('notes') <p class="field-error">{{ $message }}</p> @enderror
                        </div>
                    </div>
                </fieldset></div>

                @if ($screening)
                    <div class="rounded-xl border border-brand-200 bg-brand-50 p-4">
                        <input type="hidden" name="screening_id" value="{{ $screening->id }}">
                        <label class="flex items-start gap-3 text-sm text-slate-700">
                            <input type="checkbox" name="share_screening" value="1" class="mt-0.5 size-4 accent-brand-700" @checked(old('share_screening', true))>
                            <span>Share my {{ $screening->tool_name }} result from {{ $screening->created_at->format('j M') }} ({{ $screening->band_label }}) with my clinician
                                <span class="block text-xs text-slate-500">It helps them prepare. You can stop sharing any time from Self-assessment.</span></span>
                        </label>
                    </div>
                @endif

                <div class="border-t border-slate-200 pt-8">
                    <label class="flex items-start gap-3 text-sm text-slate-700">
                        <input type="checkbox" name="consent" value="1" class="mt-0.5 size-4 accent-brand-700" @checked(old('consent'))>
                        <span>I agree to {{ config('psychoafia.name') }} storing these details to arrange my appointment, as described in the
                            <a href="{{ route('about') }}#privacy" target="_blank" class="font-medium text-brand-700 underline">privacy notice</a>.</span>
                    </label>
                    @error('consent') <p class="field-error">{{ $message }}</p> @enderror

                    @php
                        $consentTexts = $services->mapWithKeys(fn ($svc) => [$svc->id => $svc->consentText()]);
                    @endphp
                    <label class="mt-4 flex items-start gap-3 text-sm text-slate-700">
                        <input type="checkbox" name="treatment_consent" value="1" class="mt-0.5 size-4 accent-brand-700" data-consent-box @checked(old('treatment_consent'))>
                        <span>I have read and agree to the <button type="button" class="font-semibold text-brand-700 underline underline-offset-2" data-consent-open>consent to assessment and treatment</button> for this clinic.</span>
                    </label>
                    @error('treatment_consent') <p class="field-error">{{ $message }}</p> @enderror

                    <dialog class="m-auto w-[min(42rem,94vw)] rounded-2xl p-0 shadow-2xl backdrop:bg-slate-900/50" data-consent-dialog
                            data-texts="{{ json_encode($consentTexts, JSON_HEX_TAG | JSON_HEX_APOS | JSON_HEX_QUOT | JSON_HEX_AMP) }}" data-default="{{ config('psychoafia.booking.consent_text') }}">
                        <div class="flex max-h-[85vh] flex-col">
                            <div class="border-b border-slate-200 px-6 py-4">
                                <p class="text-xs font-semibold uppercase tracking-wider text-brand-600">Please read before booking</p>
                                <h2 class="mt-1 text-xl font-medium">Consent to assessment &amp; treatment</h2>
                                <p class="text-sm text-slate-500" data-consent-clinic></p>
                            </div>
                            <div class="flex-1 overflow-y-auto whitespace-pre-line px-6 py-5 text-sm leading-relaxed text-slate-700" data-consent-body tabindex="0"></div>
                            <div class="space-y-3 border-t border-slate-200 bg-slate-50 px-6 py-4">
                                <label class="flex items-start gap-2 text-sm text-slate-700"><input type="checkbox" class="mt-0.5 size-4 accent-brand-700" data-consent-read> I have read and understood this consent form.</label>
                                <div class="flex flex-wrap justify-end gap-2">
                                    <button type="button" class="btn-secondary" data-consent-cancel>Cancel</button>
                                    <button type="button" class="btn-primary" data-consent-agree disabled>I agree</button>
                                </div>
                            </div>
                        </div>
                    </dialog>

                    @if (\App\Services\ConsentOtp::enabled())
                        @php $consentDone = \App\Services\ConsentOtp::verifiedFor(old('phone', $prefill['phone'] ?? auth()->user()?->phone)); @endphp

                        <div class="mt-4 rounded-2xl border border-brand-200 bg-brand-50/60 p-4 sm:p-5 {{ old('treatment_consent') || $errors->has('consent_code') ? '' : 'hidden' }}"
                             data-consent-otp data-send-url="{{ route('consent.otp.send') }}" data-verify-url="{{ route('consent.otp.verify') }}" data-verified="{{ $consentDone ? '1' : '' }}">
                            <div data-otp-done class="{{ $consentDone ? '' : 'hidden' }} flex items-center gap-2 text-sm font-medium text-emerald-700">
                                <span class="grid size-6 place-items-center rounded-full bg-emerald-500 text-white"><x-icon name="check" class="size-3.5" /></span>
                                Consent confirmed{{ $consentDone ? ' ('.$consentDone['via'].')' : '' }}
                            </div>
                            <div data-otp-steps class="{{ $consentDone ? 'hidden' : '' }}">
                                <p class="text-sm font-semibold text-slate-900">Confirm your consent</p>
                                <p class="mt-0.5 text-xs text-slate-600">We’ll send a 6-digit code by SMS to the phone number above and to your email (if given). Enter it here to confirm it’s really you.</p>
                                <div class="mt-3 flex flex-wrap items-center gap-2">
                                    <button type="button" class="btn-secondary btn-sm" data-otp-send>Send code</button>
                                    <input type="text" name="consent_code" inputmode="numeric" autocomplete="one-time-code" maxlength="6" pattern="[0-9]*"
                                           class="input w-36 py-2 text-center font-mono text-lg tracking-[0.35em] @error('consent_code') input-error @enderror" placeholder="••••••" data-otp-code aria-label="Consent code">
                                    <button type="button" class="btn-primary btn-sm" data-otp-verify>Confirm</button>
                                </div>
                                <p class="mt-2 text-xs text-slate-600" data-otp-msg role="status" aria-live="polite"></p>
                                @error('consent_code') <p class="field-error">{{ $message }}</p> @enderror
                            </div>
                        </div>
                    @endif

                    <button type="submit" class="btn-primary mt-6 w-full py-3.5 text-base sm:w-auto sm:px-8" data-loading-text="Sending…">
                        Send request <x-icon name="arrow-right" class="size-4" />
                    </button>
                </div>
            </form>

            <aside class="space-y-5 lg:sticky lg:top-28 lg:self-start">
                <div class="card p-7">
                    <h2 class="font-sans text-base font-semibold text-slate-900">What happens next</h2>
                    <ol class="mt-5 space-y-5">
                        @foreach ([
                            'We review your request during clinic hours.',
                            'We call or message you to agree a time and explain fees.',
                            'You attend in person or join a secure video link.',
                        ] as $i => $step)
                            <li class="flex gap-4">
                                <span class="grid size-7 shrink-0 place-items-center rounded-full bg-brand-700 text-xs font-semibold text-white">{{ $i + 1 }}</span>
                                <p class="text-sm leading-relaxed text-slate-600">{{ $step }}</p>
                            </li>
                        @endforeach
                    </ol>
                </div>

                <div class="rounded-2xl border border-amber-200 bg-amber-50 p-6 text-sm text-amber-900">
                    <p class="flex items-center gap-2 font-semibold"><x-icon name="alert" class="size-4" /> Not for emergencies</p>
                    <p class="mt-2">If you are in danger or thinking of ending your life, please get help now:</p>
                    <ul class="mt-3 space-y-1.5">
                        @foreach (config('psychoafia.crisis_lines') as $line)
                            <li><a href="tel:{{ $line['tel'] }}" class="font-semibold underline">{{ $line['number'] }}</a> – {{ $line['name'] }} ({{ $line['note'] }})</li>
                        @endforeach
                    </ul>
                </div>

                <div class="card flex items-center gap-4 p-6">
                    <span class="grid size-11 shrink-0 place-items-center rounded-xl bg-brand-50 text-brand-700"><x-icon name="phone" /></span>
                    <div class="text-sm">
                        <p class="text-slate-500">Prefer to call?</p>
                        <a href="tel:{{ preg_replace('/\s+/', '', config('psychoafia.contact.phone')) }}" class="font-semibold text-slate-900">{{ config('psychoafia.contact.phone') }}</a>
                    </div>
                </div>
            </aside>
        </div>
    </section>
@endsection
