{{-- Adult psychiatric clerking: history, MSE, risk, examination, formulation. Variables come from edit.blade.php --}}
            {{-- History --}}
            <section id="sec-history" class="card scroll-mt-20 p-6">
                <h3 class="text-lg font-medium text-slate-900">History</h3>
                <div class="mt-4">
                    <label for="informant" class="label">Informant(s) & reliability</label>
                    <input id="informant" name="informant" value="{{ old('informant', $record->informant) }}" class="input" placeholder="e.g. Self and mother; reliable">
                </div>
                <div class="mt-4 grid gap-4 lg:grid-cols-2">
                    @foreach ($C::HISTORY as $field => [$label, $hint])
                        <div @class(['lg:col-span-2' => in_array($field, ['presenting_complaint', 'history_presenting'], true)])>
                            <label for="{{ $field }}" class="label">{{ $label }} @if ($field === 'presenting_complaint')<span class="text-rose-600">*</span>@endif</label>
                            <textarea id="{{ $field }}" name="{{ $field }}" rows="{{ $field === 'history_presenting' ? 6 : 3 }}" class="input @error($field) input-error @enderror" placeholder="{{ $hint }}">{{ old($field, $record->{$field}) }}</textarea>
                            @if ($field === 'medications')
                                <div class="mt-2">
                                    <label for="allergies" class="label text-xs">Allergies</label>
                                    <input id="allergies" name="allergies" value="{{ old('allergies', $record->allergies) }}" class="input" placeholder="NKDA, or list drug & reaction">
                                </div>
                            @endif
                        </div>
                    @endforeach
                </div>
            </section>

            {{-- MSE --}}
            <section id="sec-mse" class="card scroll-mt-20 p-6">
                <h3 class="text-lg font-medium text-slate-900">Mental state examination</h3>
                <div class="mt-4 grid gap-4 lg:grid-cols-2">
                    @foreach ($C::MSE as $key => [$label, $hint])
                        <div>
                            <label for="mse_{{ $key }}" class="label">{{ $label }}</label>
                            <textarea id="mse_{{ $key }}" name="mse[{{ $key }}]" rows="2" class="input" placeholder="{{ $hint }}">{{ $mse[$key] ?? '' }}</textarea>
                        </div>
                    @endforeach
                </div>
            </section>

            {{-- Risk --}}
            <section id="sec-risk" class="card scroll-mt-20 p-6">
                <h3 class="text-lg font-medium text-slate-900">Risk assessment</h3>
                @if ($triage && ! empty($triage->flags))
                    <p class="mt-2 rounded-xl bg-rose-50 p-3 text-sm text-rose-800">Flagged at triage: {{ collect($triage->flags)->map(fn ($f) => $C::TRIAGE_FLAGS[$f] ?? $f)->implode(' · ') }}</p>
                @endif
                <div class="mt-4 grid gap-4 lg:grid-cols-3">
                    @foreach ($C::RISK as $key => $label)
                        <div>
                            <label for="risk_{{ $key }}" class="label">{{ $label }}</label>
                            <textarea id="risk_{{ $key }}" name="risk[{{ $key }}]" rows="3" class="input" placeholder="Ideas, intent, plan, means, protective factors">{{ $risk[$key] ?? '' }}</textarea>
                        </div>
                    @endforeach
                </div>
                <div class="mt-4">
                    <label for="risk_notes" class="label">Safety plan / risk management</label>
                    <textarea id="risk_notes" name="risk[notes]" rows="2" class="input" placeholder="e.g. means restriction discussed, family informed, crisis numbers given, admission considered">{{ $risk['notes'] ?? '' }}</textarea>
                </div>
                <div class="mt-4">
                    <span class="label">Overall risk level <span class="text-rose-600">*</span></span>
                    <div class="flex flex-wrap gap-2">
                        @foreach ($C::RISK_LEVELS as $key => [$label, $classes])
                            <label class="cursor-pointer">
                                <input type="radio" name="risk_level" value="{{ $key }}" class="peer sr-only" @checked(old('risk_level', $record->risk_level) === $key)>
                                <span class="inline-flex rounded-full px-4 py-1.5 text-sm font-medium ring-1 ring-inset {{ $classes }} opacity-60 peer-checked:opacity-100 peer-checked:ring-2 peer-focus-visible:ring-2">{{ $label }}</span>
                            </label>
                        @endforeach
                    </div>
                    @error('risk_level') <p class="field-error">{{ $message }}</p> @enderror
                </div>
            </section>

            {{-- Examination --}}
            <section id="sec-exam" class="card scroll-mt-20 p-6">
                <h3 class="text-lg font-medium text-slate-900">Physical examination & investigations</h3>
                @if ($triage)
                    <div class="mt-3 rounded-xl bg-slate-50 p-3 text-sm">
                        <p class="text-xs font-medium uppercase tracking-wide text-slate-500">Triage vitals · {{ $triage->created_at->format('j M, g:i a') }}</p>
                        @include('clinical.partials.vitals', ['t' => $triage])
                    </div>
                @endif
                <div class="mt-4 grid gap-4 lg:grid-cols-2">
                    <div>
                        <label for="physical_exam" class="label">Physical examination</label>
                        <textarea id="physical_exam" name="physical_exam" rows="4" class="input" placeholder="General, CVS, RS, CNS, signs of intoxication/withdrawal, self-harm marks">{{ old('physical_exam', $record->physical_exam) }}</textarea>
                    </div>
                    <div>
                        <label for="investigations" class="label">Investigations (results & requested)</label>
                        <textarea id="investigations" name="investigations" rows="4" class="input" placeholder="FBC, U&E, LFTs, TFTs, RBS, urine drug screen, HIV, VDRL, CT/EEG…">{{ old('investigations', $record->investigations) }}</textarea>
                    </div>
                </div>
            </section>

            {{-- Formulation --}}
            <section id="sec-formulation" class="card scroll-mt-20 p-6">
                <h3 class="text-lg font-medium text-slate-900">Formulation</h3>
                <textarea name="formulation" rows="5" class="input mt-4" placeholder="Summary, then predisposing, precipitating, perpetuating and protective factors (biological, psychological, social)">{{ old('formulation', $record->formulation) }}</textarea>
            </section>

