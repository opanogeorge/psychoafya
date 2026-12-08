{{-- Shared: prescriptions (from stock), plan, advice, follow-up --}}
            {{-- Plan --}}
            <section id="sec-plan" class="card scroll-mt-20 p-6">
                <div class="flex flex-wrap items-center justify-between gap-3">
                    <h3 class="text-lg font-medium text-slate-900">Management plan</h3>
                    @if ($record->exists)
                        <a href="{{ route('doctor.records.plan', $record) }}" target="_blank" class="btn-secondary btn-sm"><x-icon name="printer" class="size-4" /> Print medication plan</a>
                    @endif
                </div>

                {{-- Prescriptions --}}
                <div class="mt-5">
                    <div class="flex items-center justify-between gap-3">
                        <span class="label mb-0">Medication <span class="font-normal text-slate-400">— goes on the patient’s printable plan</span></span>
                    </div>
                    <script type="application/json" id="drug-data">@json(\App\Support\Clinical::DRUGS)</script>
                    <script type="application/json" id="stock-data">@json(\App\Services\Inventory::forPrescribing())</script>
                    <p class="mt-1 text-xs text-slate-500">Pick from <a href="{{ route('doctor.stock.index') }}" target="_blank" class="font-medium text-brand-700 hover:underline">clinic stock</a> to dispense on signing. Medicines not in stock (or not enough) are still printed for the patient to buy.</p>
                    <div class="mt-1 space-y-2" data-rx-list>
                        @foreach (old('prescriptions', $record->prescriptions ?? []) as $i => $rx)
                            @include('doctor.clerking.rx-row', ['i' => $i, 'rx' => $rx])
                        @endforeach
                    </div>
                    <p @class(['rounded-xl border border-dashed border-slate-300 p-4 text-center text-sm text-slate-500', 'hidden' => ! empty(old('prescriptions', $record->prescriptions ?? []))]) data-rx-empty>No medicines added.</p>
                    <template data-rx-template>
                        @include('doctor.clerking.rx-row', ['i' => '__i__', 'rx' => ['route' => 'oral']])
                    </template>
                    <button type="button" class="btn-secondary btn-sm mt-3" data-rx-add><x-icon name="plus" class="size-4" /> Add medicine</button>
                    @error('prescriptions.*.drug') <p class="field-error">{{ $message }}</p> @enderror
                </div>

                <div class="mt-6 grid gap-4 lg:grid-cols-2">
                    <div>
                        <label for="plan_medication" class="label">Medication notes <span class="font-normal text-slate-400">(clinicians only)</span></label>
                        <textarea id="plan_medication" name="plan_medication" rows="3" class="input" placeholder="Changes made and why, side effects to monitor, levels to check">{{ old('plan_medication', $record->plan_medication) }}</textarea>
                    </div>
                    @unless (($record->form_type ?? 'adult') !== 'adult' && \App\Support\ClerkingForms::mapsColumn($record->form_type, 'plan_psychological'))
                    <div>
                        <label for="plan_psychological" class="label">Psychological & social interventions</label>
                        <textarea id="plan_psychological" name="plan_psychological" rows="3" class="input" placeholder="Psychoeducation, CBT, counselling, family therapy, social support">{{ old('plan_psychological', $record->plan_psychological) }}</textarea>
                    </div>
                    @endunless
                    <div>
                        <label for="plan_referrals" class="label">Referrals</label>
                        <textarea id="plan_referrals" name="plan_referrals" rows="3" class="input" placeholder="Psychologist, OT, social worker, physician, admission">{{ old('plan_referrals', $record->plan_referrals) }}</textarea>
                    </div>
                    <div>
                        <label for="plan_other" class="label">Other plan <span class="font-normal text-slate-400">(clinicians only)</span></label>
                        <textarea id="plan_other" name="plan_other" rows="3" class="input">{{ old('plan_other', $record->plan_other) }}</textarea>
                    </div>
                    <div class="lg:col-span-2">
                        <label for="patient_advice" class="label">Advice for the patient <span class="font-normal text-slate-400">— printed and emailed with the plan</span></label>
                        <textarea id="patient_advice" name="patient_advice" rows="3" class="input" placeholder="e.g. Take sertraline after breakfast. Mild nausea in the first week is common. Avoid alcohol. Keep a sleep routine.">{{ old('patient_advice', $record->patient_advice) }}</textarea>
                    </div>
                </div>

                <div class="mt-6 grid gap-4 rounded-2xl bg-brand-50/60 p-4 sm:grid-cols-[200px_minmax(0,1fr)]">
                    <div>
                        <label for="follow_up_on" class="label">Follow-up date</label>
                        <input id="follow_up_on" type="date" name="follow_up_on" min="{{ today()->toDateString() }}" value="{{ old('follow_up_on', $record->follow_up_on?->toDateString()) }}" class="input">
                        <div class="mt-2 flex flex-wrap gap-1" data-fu-quick>
                            @foreach (['1 wk' => 7, '2 wks' => 14, '1 mo' => 30, '3 mo' => 90] as $l => $d)
                                <button type="button" class="rounded-full bg-white px-2.5 py-1 text-xs text-slate-600 ring-1 ring-slate-200 hover:bg-brand-50" data-fu-days="{{ $d }}">{{ $l }}</button>
                            @endforeach
                        </div>
                    </div>
                    <div>
                        <label for="follow_up_note" class="label">Follow-up note <span class="font-normal text-slate-400">— the patient sees this</span></label>
                        <input id="follow_up_note" name="follow_up_note" value="{{ old('follow_up_note', $record->follow_up_note) }}" class="input" placeholder="e.g. Come with your FBC results">
                        <p class="mt-1.5 text-xs text-slate-500">
                            @php
                                $remDays = (int) config('psychoafia.notify.follow_up_reminder.days_before', 1);
                                $remOn = config('psychoafia.notify.follow_up_reminder.email') || config('psychoafia.notify.follow_up_reminder.sms');
                                $remText = $remOn ? ', and reminded '.($remDays <= 1 ? ($remDays === 0 ? 'on the day' : 'the day before') : $remDays.' days before') : '';
                            @endphp
                            The patient is told the date when the plan is sent{{ $remText }}.
                            @if ($record->follow_up_notified_at) Last notified {{ $record->follow_up_notified_at->format('j M, g:i a') }}. @endif
                        </p>
                    </div>
                </div>
            </section>

