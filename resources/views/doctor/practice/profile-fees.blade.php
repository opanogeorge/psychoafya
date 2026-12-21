@extends('layouts.portal')

@section('title', 'Profile & fees')
@section('subtitle', 'Set your profile and charges for future visits.')

@section('actions')
    <a href="{{ route('team.show', $doctor) }}" target="_blank" class="btn-secondary btn-sm"><x-icon name="external" class="size-4" /> My public profile</a>
@endsection

@section('content')
    @php
        $p = $doctor->doctorProfile;
        $initials = \Illuminate\Support\Str::of($doctor->name)->trim()->explode(' ')->filter()->take(2)->map(fn ($w) => mb_strtoupper(mb_substr($w, 0, 1)))->implode('');
        $licState = \App\Services\LicenseTracker::enabled() ? \App\Services\LicenseTracker::state($doctor) : null;
        $licDays = \App\Services\LicenseTracker::enabled() ? \App\Services\LicenseTracker::daysLeft($doctor) : null;
        $ownFees = \App\Services\DoctorFees::enabled();
        $videoOk = (bool) $p?->offers_telehealth;
        $min = \App\Services\DoctorFees::min();
        $max = \App\Services\DoctorFees::max();
    @endphp

    <form method="POST" action="{{ route('doctor.profile-fees.update') }}" class="mx-auto max-w-[90rem]" data-fees-form data-share="{{ $share }}">
        @csrf @method('PUT')
        <div class="grid items-start gap-6 xl:grid-cols-2">
            {{-- My profile --}}
            <section class="rounded-2xl border border-slate-200 bg-white p-6 sm:p-7">
                <h2 class="font-sans text-xl font-semibold text-slate-900">My profile</h2>
                <div class="mt-5 flex items-center gap-3">
                    @if ($doctor->photo_url ?? null)
                        <img src="{{ $doctor->photo_url }}" alt="" class="size-12 rounded-full object-cover">
                    @else
                        <span class="grid size-12 place-items-center rounded-full bg-brand-100 font-semibold text-brand-800">{{ $initials }}</span>
                    @endif
                    <div class="min-w-0 flex-1">
                        <p class="font-semibold text-slate-900">{{ $doctor->display_name }}</p>
                        <p class="text-sm text-slate-500">{{ $p?->specialty }}</p>
                    </div>
                    @if (in_array($licState, ['valid', 'expiring'], true) || ! $licState)
                        <span class="inline-flex items-center gap-1.5 rounded-full bg-emerald-50 px-3 py-1 text-xs font-semibold text-emerald-700"><span class="size-1.5 rounded-full bg-current"></span>Verified</span>
                    @endif
                </div>

                <div class="mt-6 grid gap-5 sm:grid-cols-2">
                    <div>
                        <label for="practice_county" class="label">Practice county</label>
                        <select id="practice_county" name="practice_county" class="input">
                            <option value="">—</option>
                            @foreach ($counties as $c)<option value="{{ $c }}" @selected(old('practice_county', $p?->practice_county) === $c)>{{ $c }}</option>@endforeach
                        </select>
                    </div>
                    <div>
                        <label for="practice_town" class="label">Practice town</label>
                        <input id="practice_town" name="practice_town" value="{{ old('practice_town', $p?->practice_town) }}" class="input" placeholder="e.g. Kisumu">
                    </div>
                    <div class="sm:col-span-2">
                        <label for="practice_address" class="label">Clinic and address</label>
                        <input id="practice_address" name="practice_address" value="{{ old('practice_address', $p?->practice_address) }}" class="input" placeholder="e.g. Psycho Afya Clinic, Mega Plaza, 2nd floor">
                    </div>
                    <div class="sm:col-span-2">
                        <label for="qualifications" class="label">Qualifications</label>
                        <input id="qualifications" name="qualifications" value="{{ old('qualifications', $p?->qualifications) }}" class="input" placeholder="e.g. MBChB, MMed Psychiatry">
                    </div>
                    <div class="sm:col-span-2">
                        <label for="languages" class="label">Languages</label>
                        <input id="languages" name="languages" value="{{ old('languages', $p?->languages) }}" class="input" placeholder="e.g. English, Kiswahili, Dholuo">
                    </div>
                    <div class="sm:col-span-2">
                        <label for="bio" class="label">About me</label>
                        <textarea id="bio" name="bio" rows="5" class="input" placeholder="Who you help and how you work – shown on your public profile.">{{ old('bio', $p?->bio) }}</textarea>
                    </div>
                </div>

                <div class="mt-6 flex flex-wrap items-center justify-between gap-3 border-t border-slate-100 pt-5">
                    @if ($licState)
                        @php [$licLabel, $licTone] = match (true) {
                            $licState === 'expired' => ['Licence expired', 'bg-rose-50 text-rose-700'],
                            $licDays === null => ['No licence on file', 'bg-amber-50 text-amber-700'],
                            $licDays <= 30 => [$licDays.' '.\Illuminate\Support\Str::plural('day', $licDays).' left', 'bg-amber-50 text-amber-700'],
                            default => ['Valid to '.now()->addDays($licDays)->format('j M Y'), 'bg-emerald-50 text-emerald-700'],
                        }; @endphp
                        <span class="inline-flex items-center gap-1.5 rounded-full px-3 py-1 text-sm font-semibold {{ $licTone }}"><span class="size-1.5 rounded-full bg-current"></span>{{ $licLabel }}</span>
                        <a href="{{ route('doctor.license.edit') }}" class="inline-flex items-center gap-1.5 text-sm font-semibold text-brand-700 hover:underline"><x-icon name="clipboard-check" class="size-4" /> Practising licence</a>
                    @endif
                    <a href="{{ route('profile.edit') }}" class="text-sm font-medium text-slate-500 hover:text-brand-700">Photo, title, specialty &amp; password →</a>
                </div>
            </section>

            {{-- Services and fees --}}
            <section class="rounded-2xl border border-slate-200 bg-white p-6 sm:p-7">
                <h2 class="font-sans text-xl font-semibold text-slate-900">Services and fees</h2>
                @if (! $ownFees)
                    <p class="mt-2 rounded-xl bg-slate-50 p-3 text-sm text-slate-600">Fees are set by the clinic for every clinician. Tick the services you provide.</p>
                @elseif ($min || $max)
                    <p class="mt-1 text-sm text-slate-500">The clinic allows fees {{ $min ? 'from KSh '.number_format($min) : '' }}{{ $min && $max ? ' ' : '' }}{{ $max ? 'up to KSh '.number_format($max) : '' }}.</p>
                @endif

                <div class="mt-4 divide-y divide-slate-100 border-t border-slate-100">
                    @foreach ($services as $svc)
                        @php
                            $mine = $offered->get($svc->id);
                            $on = in_array($svc->id, array_map('intval', old('offer', $offered->keys()->all())), true);
                            $fee = old('fee.'.$svc->id, $mine?->pivot?->fee !== null ? (float) $mine->pivot->fee : null);
                            $format = old('format.'.$svc->id, $mine?->pivot?->visit_format ?? 'both');
                            $canVideo = $svc->offers_telehealth && $videoOk;
                        @endphp
                        <div class="py-5" data-fee-row data-clinic-fee="{{ (float) $svc->fee }}">
                            <label class="flex cursor-pointer items-center gap-3">
                                <input type="checkbox" name="offer[]" value="{{ $svc->id }}" class="size-5 accent-brand-700" data-fee-toggle @checked($on)>
                                <span class="font-semibold text-slate-900">{{ $svc->name }}</span>
                                <span class="ml-auto text-xs text-slate-400">Clinic fee: {{ $svc->payment_exempt ? 'free' : ($svc->fee ? 'KSh '.number_format($svc->fee) : '—') }}</span>
                            </label>
                            <div class="mt-4 grid gap-4 sm:grid-cols-2 {{ $on ? '' : 'hidden' }}" data-fee-fields>
                                @if ($svc->payment_exempt)
                                    <p class="rounded-xl bg-slate-50 p-3 text-sm text-slate-600 sm:col-span-2">This service is free for patients.</p>
                                @elseif ($ownFees)
                                    <div>
                                        <label class="label" for="fee_{{ $svc->id }}">Patient fee (KSh)</label>
                                        <input id="fee_{{ $svc->id }}" type="number" min="0" step="50" name="fee[{{ $svc->id }}]" value="{{ $fee }}" class="input @error('fee.'.$svc->id) input-error @enderror" placeholder="{{ $svc->fee ? number_format($svc->fee, 0, '.', '') : '' }} (clinic fee)" data-fee-input>
                                        @error('fee.'.$svc->id) <p class="field-error">{{ $message }}</p> @enderror
                                    </div>
                                @endif
                                <div @class(['sm:col-span-2' => $svc->payment_exempt || ! $ownFees])>
                                    <label class="label" for="format_{{ $svc->id }}">Visit format</label>
                                    @if ($canVideo)
                                        <select id="format_{{ $svc->id }}" name="format[{{ $svc->id }}]" class="input">
                                            @foreach (\App\Services\DoctorFees::FORMATS as $k => $l)<option value="{{ $k }}" @selected($format === $k)>{{ $l }}</option>@endforeach
                                        </select>
                                    @else
                                        <input type="hidden" name="format[{{ $svc->id }}]" value="in_person">
                                        <p class="input bg-slate-50 text-slate-500">In person only{{ ! $svc->offers_telehealth ? ' (not offered by video)' : '' }}</p>
                                    @endif
                                </div>
                                @if ($ownFees && ! $svc->payment_exempt)
                                    <p class="text-sm text-slate-500 sm:col-span-2" data-fee-split></p>
                                @endif
                            </div>
                        </div>
                    @endforeach
                </div>

                <p class="mt-2 flex items-start gap-2 rounded-xl bg-brand-50/70 p-4 text-sm text-brand-900"><x-icon name="info" class="mt-0.5 size-4 shrink-0" /> Untick a service to stop new bookings. Leave the fee blank to use the clinic’s fee. Existing visits keep their original fee.</p>
            </section>
        </div>

        <div class="sticky bottom-[4.5rem] z-10 mt-6 flex justify-end lg:bottom-4">
            <button class="btn-primary px-8 shadow-lg" data-loading-text="Saving…">Save profile &amp; fees</button>
        </div>
    </form>
@endsection
