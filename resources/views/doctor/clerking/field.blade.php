{{-- One field of a generic clerking form. $f = normalised field, $rawField = original definition, $record, $appointment --}}
@php
    $type = $f['type'];
    $key = $f['key'];
    $wide = $f['wide'] || in_array($type, ['grid', 'milestones', 'heading', 'info', 'note'], true);
    if (in_array($type, ['heading', 'note', 'info'], true) || ($key === null && empty($f['col']))) {
        $name = null;
        $value = null;
        $errKey = null;
    } elseif (! empty($f['col'])) {
        $name = str_starts_with($f['col'], 'mse.') ? 'mse['.substr($f['col'], 4).']' : $f['col'];
        $value = old($f['col'], \App\Support\ClerkingForms::display($f, $record));
        $errKey = $f['col'];
    } else {
        $name = 'extra['.$key.']';
        $value = old('extra.'.$key, $record->x($key));
        $errKey = 'extra.'.$key;
    }
    if ($name !== null) {
        $value = \App\Support\ClerkingForms::fitValue($f, $value);   // a record moved from another form may hold the wrong kind of value
    }
    $id = 'f_'.str_replace('.', '_', $key ?? uniqid());
@endphp

@if ($type === 'heading')
    <h4 class="border-t border-slate-100 pt-4 text-sm font-semibold uppercase tracking-wide text-slate-500 @2xl:col-span-2">{{ $f['label'] }}</h4>

@elseif ($type === 'note')
    <p class="whitespace-pre-line rounded-xl border border-slate-200 bg-slate-50 px-4 py-3 text-sm text-slate-700 @2xl:col-span-2">{{ $f['label'] }}</p>

@elseif ($type === 'info' && $key === 'demographics')
    <div class="grid gap-3 rounded-2xl bg-slate-50 p-4 text-sm sm:grid-cols-4 @2xl:col-span-2">
        <div><p class="text-xs text-slate-500">{{ \App\Support\ClerkingForms::isChildForm($record->form_type) ? 'Child’s full name' : 'Patient’s full name' }}</p><p class="font-medium">{{ $appointment->full_name }}</p></div>
        <div><p class="text-xs text-slate-500">Date of birth</p><p class="font-medium">{{ $appointment->dob()?->format('j M Y') ?? 'Not recorded' }}</p></div>
        <div>
            <p class="text-xs text-slate-500">Age</p>
            <p class="font-medium">
                @if ($appointment->dob())
                    {{ $appointment->ageYears() }} years
                    @if ($appointment->ageYears() < 5)<span class="block text-xs text-slate-500">{{ (int) $appointment->dob()->diffInMonths($appointment->visitDate()) }} months</span>@endif
                @else
                    —
                @endif
            </p>
        </div>
        <div><p class="text-xs text-slate-500">Sex</p><p class="font-medium">{{ $appointment->sex() ?? '—' }}</p></div>
    </div>

@elseif ($type === 'info' && $key === 'safeguarding')
    <p class="rounded-xl border border-amber-200 bg-amber-50 px-4 py-3 text-sm text-amber-900 @2xl:col-span-2">Complete sensitively and privately where appropriate. Follow hospital child protection and reporting procedures.</p>

@elseif ($type === 'info' && $key === 'forensic_note')
    <p class="rounded-xl border border-amber-200 bg-amber-50 px-4 py-3 text-sm text-amber-900 @2xl:col-span-2">Confidential forensic record. Record the source of each material fact, distinguish reported information from direct clinical observation, and don’t present an allegation as an established fact.</p>

@elseif ($type === 'info' && $key === 'fitness_note')
    <p class="rounded-xl border border-slate-200 bg-slate-50 px-4 py-3 text-sm text-slate-700 @2xl:col-span-2">Assess each ability separately and record the clinical evidence supporting the rating. This section documents a clinical opinion and does not replace the court’s legal determination.</p>

@elseif ($type === 'info' && $key === 'certification')
    <div class="grid gap-3 rounded-2xl bg-slate-50 p-4 text-sm sm:grid-cols-3 @2xl:col-span-2">
        <div><p class="text-xs text-slate-500">Assessing psychiatrist</p><p class="font-medium">{{ ($record->signer ?? auth()->user())->display_name }}</p></div>
        <div><p class="text-xs text-slate-500">Professional registration no.</p><p class="font-medium">{{ ($record->signer ?? auth()->user())->doctorProfile?->registration_number ?: '—' }}</p></div>
        <div><p class="text-xs text-slate-500">Electronic signature / staff ID</p><p class="font-medium">{{ $record->isSigned() ? 'Signed '.$record->signed_at->format('j M Y, g:i a').' · ID '.$record->signed_by : 'Applied when you click “Sign & finish”' }}</p></div>
    </div>
    <p class="rounded-xl border border-slate-200 px-4 py-3 text-xs leading-relaxed text-slate-600 @2xl:col-span-2">Fitness to plead and criminal responsibility are distinct forensic questions. The psychiatrist provides a reasoned clinical opinion based on the evidence available; the court retains responsibility for legal determinations.</p>

@elseif ($type === 'info' && $key === 'vitals')
    @if ($triage)
        <p class="rounded-xl bg-slate-50 px-4 py-2.5 text-xs text-slate-600 @2xl:col-span-2">Pre-filled from triage on {{ $triage->created_at->format('j M, g:i a') }} – check and update.</p>
    @endif

@elseif ($type === 'info' && $key === 'screening')
    <p class="rounded-xl bg-slate-50 px-4 py-3 text-sm text-slate-600 @2xl:col-span-2">Use authorised versions of validated tools and interpret results alongside clinical assessment. Self-screenings the patient/guardian shared from the portal appear on the appointment page.</p>

@elseif ($type === 'grid')
    {{-- Table on wide sections; stacked rows with labelled choices on narrow ones (same inputs, no duplicates). --}}
    @php $nOpts = count($f['options']); @endphp
    <div class="@2xl:col-span-2 @container/grid">
        <div class="overflow-hidden rounded-xl border border-slate-200">
            <div class="hidden items-end gap-2 bg-slate-50 px-3 py-2 text-[11px] font-semibold uppercase tracking-wide text-slate-500 @3xl/grid:grid" style="grid-template-columns: minmax(9rem, 1.4fr) repeat({{ $nOpts }}, minmax(3.5rem, 5rem)) minmax(8rem, 1fr)">
                <span>{{ $f['label'] }}</span>
                @foreach ($f['options'] as $optLabel)<span class="text-center leading-tight">{{ $optLabel }}</span>@endforeach
                <span>{{ $f['detail'] ?? 'Details' }}</span>
            </div>
            <p class="bg-slate-50 px-3 py-2 text-xs font-semibold uppercase tracking-wide text-slate-500 @3xl/grid:hidden">{{ $f['label'] }}</p>
            <div class="divide-y divide-slate-100">
                @foreach ($f['choices'] as $row => $rowLabel)
                    @php $cell = $value[$row] ?? []; @endphp
                    <div class="grid gap-2 px-3 py-2.5 @3xl/grid:items-center @3xl/grid:[grid-template-columns:var(--cols)]" style="--cols: minmax(9rem, 1.4fr) repeat({{ $nOpts }}, minmax(3.5rem, 5rem)) minmax(8rem, 1fr)" data-grid-row>
                        <span class="text-sm font-medium text-slate-800">{{ $rowLabel }}</span>
                        <div class="flex flex-wrap gap-1.5 @3xl/grid:contents">
                            @foreach ($f['options'] as $opt => $optLabel)
                                @php $tone = in_array($opt, ['present', 'yes', 'high', 'impaired', 'positive', 'diagnosed', 'P'], true) ? 'rose' : (in_array($opt, ['moderate', 'uncertain', 'on_treatment'], true) ? 'amber' : 'brand'); @endphp
                                <label class="cursor-pointer @3xl/grid:flex @3xl/grid:justify-center">
                                    <input type="radio" name="{{ $name }}[{{ $row }}][v]" value="{{ $opt }}" class="peer sr-only" aria-label="{{ $rowLabel }}: {{ $optLabel }}" @checked((string) ($cell['v'] ?? '') === (string) $opt)>
                                    <span @class([
                                        'inline-flex items-center rounded-full border border-slate-200 bg-white px-2.5 py-1 text-xs text-slate-600 transition hover:border-slate-300 peer-focus-visible:ring-2 peer-focus-visible:ring-brand-200',
                                        '@3xl/grid:size-5 @3xl/grid:justify-center @3xl/grid:p-0',
                                        'peer-checked:border-rose-600 peer-checked:bg-rose-600 peer-checked:text-white' => $tone === 'rose',
                                        'peer-checked:border-amber-500 peer-checked:bg-amber-500 peer-checked:text-white' => $tone === 'amber',
                                        'peer-checked:border-brand-600 peer-checked:bg-brand-600 peer-checked:text-white' => $tone === 'brand',
                                    ])><span class="@3xl/grid:sr-only">{{ $optLabel }}</span><svg class="hidden size-3 @3xl/grid:block" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="3"><path d="M20 6 9 17l-5-5"/></svg></span>
                                </label>
                            @endforeach
                        </div>
                        <input name="{{ $name }}[{{ $row }}][d]" value="{{ $cell['d'] ?? '' }}" class="w-full rounded-lg border border-slate-200 px-2.5 py-1.5 text-sm focus:border-brand-500 focus:outline-none focus:ring-2 focus:ring-brand-100" placeholder="{{ $f['detail'] ?? 'Details' }}" aria-label="{{ $rowLabel }} – {{ $f['detail'] ?? 'details' }}">
                    </div>
                @endforeach
            </div>
        </div>
        @error($errKey) <p class="field-error">{{ $message }}</p> @enderror
        <button type="button" class="mt-2 text-xs font-medium text-slate-500 hover:text-brand-700" data-grid-clear>Clear row selections</button>
    </div>

@elseif ($type === 'scale')
    {{-- Scored questionnaire (PHQ-9, GAD-7, WHO-5…): answers are keyed by their score; the total updates as you tick. --}}
    @php
        $CFs = \App\Support\ClerkingForms::class;
        $items = $CFs::scaleItems($f);
        $answers = (array) ($value['items'] ?? []);
        $res = $CFs::scaleResult($f, $value, $appointment->sex());
        $common = collect($items)->every(fn ($it) => $it[1] === ($f['options'] ?? null)) && ! empty($f['options']);
        $sexKey = str_starts_with(strtolower((string) $appointment->sex()), 'f') ? 'female' : (str_starts_with(strtolower((string) $appointment->sex()), 'm') ? 'male' : 'default');
        $cfg = [
            'max' => $f['max'] ?? null, 'percent' => $f['percent'] ?? null, 'bands' => $f['bands'] ?? [],
            'cutoff' => ! empty($f['cutoff_by_sex']) ? ($f['cutoff_by_sex'][$sexKey] ?? $f['cutoff_by_sex']['default'] ?? 4) : null,
            'flag' => $f['flag'] ?? [], 'total' => count($items), 'label' => $f['score_label'] ?? $f['label'],
        ];
        $toneClass = ['emerald' => 'bg-emerald-50 text-emerald-800 ring-emerald-600/20', 'sky' => 'bg-sky-50 text-sky-800 ring-sky-600/20', 'amber' => 'bg-amber-50 text-amber-900 ring-amber-600/20', 'rose' => 'bg-rose-50 text-rose-800 ring-rose-600/20'];
    @endphp
    <div class="@2xl:col-span-2 @container/scale" data-scale data-scale-cfg="{{ json_encode($cfg, JSON_HEX_TAG | JSON_HEX_APOS | JSON_HEX_QUOT | JSON_HEX_AMP) }}">
        <div class="overflow-hidden rounded-xl border border-slate-200">
            @if ($common)
                <div class="hidden gap-2 bg-slate-50 px-3 py-2 text-[11px] font-semibold uppercase tracking-wide text-slate-500 @3xl/scale:grid" style="grid-template-columns: minmax(12rem, 2fr) repeat({{ count($f['options']) }}, minmax(3.5rem, 1fr))">
                    <span>{{ $f['label'] }}</span>
                    @foreach ($f['options'] as $sc => $optLabel)<span class="text-center leading-tight">{{ $optLabel }} <span class="font-normal text-slate-400">({{ $sc }})</span></span>@endforeach
                </div>
            @endif
            <div class="divide-y divide-slate-100">
                @foreach ($items as $row => [$question, $opts])
                    <div @class(['grid gap-2 px-3 py-2.5', '@3xl/scale:items-center @3xl/scale:[grid-template-columns:var(--cols)]' => $common]) style="--cols: minmax(12rem, 2fr) repeat({{ count($opts) }}, minmax(3.5rem, 1fr))">
                        <span class="text-sm text-slate-800"><span class="mr-1 text-slate-400">{{ $loop->iteration }}.</span>{{ $question }}</span>
                        <div @class(['flex flex-wrap gap-1.5', '@3xl/scale:contents' => $common])>
                            @foreach ($opts as $sc => $optLabel)
                                <label @class(['cursor-pointer', '@3xl/scale:flex @3xl/scale:justify-center' => $common])>
                                    <input type="radio" name="{{ $name }}[items][{{ $row }}]" value="{{ $sc }}" class="peer sr-only" data-scale-input data-row="{{ $row }}" aria-label="{{ $question }}: {{ $optLabel }}" @checked((string) ($answers[$row] ?? '') === (string) $sc)>
                                    <span @class([
                                        'inline-flex items-center gap-1 rounded-full border border-slate-200 bg-white px-2.5 py-1 text-xs text-slate-600 transition hover:border-slate-300 peer-checked:border-brand-600 peer-checked:bg-brand-600 peer-checked:text-white peer-focus-visible:ring-2 peer-focus-visible:ring-brand-200',
                                        '@3xl/scale:size-7 @3xl/scale:justify-center @3xl/scale:p-0 @3xl/scale:font-semibold' => $common,
                                    ])><span @class(['@3xl/scale:hidden' => $common])>{{ $optLabel }}</span><span class="opacity-60 @3xl/scale:opacity-100">{{ $common ? '' : '(' }}{{ $sc }}{{ $common ? '' : ')' }}</span></span>
                                </label>
                            @endforeach
                        </div>
                    </div>
                @endforeach
            </div>
            <div class="flex flex-wrap items-center justify-between gap-3 border-t border-slate-200 bg-slate-50 px-3 py-2.5 text-sm">
                <p><span class="font-semibold text-slate-900" data-scale-total>{{ $res['score'] ?? '–' }}</span>@if ($cfg['max'])<span class="text-slate-500"> / {{ $cfg['max'] }}</span>@endif
                    <span class="ml-1 text-slate-500">{{ $cfg['label'] }}</span>
                    <span class="ml-1 text-slate-500 {{ $cfg['percent'] ? '' : 'hidden' }}" data-scale-percent>{{ $res['percent'] !== null ? '· '.$res['percent'].' / 100' : '' }}</span>
                    <span class="ml-1 text-xs text-slate-400" data-scale-count>{{ $res['complete'] ? '' : $res['answered'].' of '.$res['total'].' answered' }}</span></p>
                <span class="inline-flex rounded-full px-2.5 py-0.5 text-xs font-semibold ring-1 ring-inset {{ $res['band'] ? $toneClass[$res['band'][1]] ?? '' : 'hidden' }}" data-scale-band>{{ $res['band'][0] ?? '' }}</span>
            </div>
        </div>
        <p class="mt-2 rounded-lg bg-rose-50 px-3 py-2 text-xs font-medium text-rose-800 {{ $res['flags'] ? '' : 'hidden' }}" data-scale-flag>{{ implode(' ', $res['flags']) }}</p>
        @error($errKey) <p class="field-error">{{ $message }}</p> @enderror
        <button type="button" class="mt-2 text-xs font-medium text-slate-500 hover:text-brand-700" data-scale-clear>Clear answers</button>
    </div>

@elseif ($type === 'milestones')
    <div class="@2xl:col-span-2">
        <p class="label">{{ $f['label'] }}</p>
        <div class="grid gap-2 sm:grid-cols-2">
            @foreach ($f['choices'] as $row => $rowLabel)
                <label class="flex items-center gap-3 rounded-xl border border-slate-200 px-3 py-2 text-sm">
                    <span class="w-40 shrink-0 font-medium text-slate-700">{{ $rowLabel }}</span>
                    <input name="{{ $name }}[{{ $row }}]" value="{{ $value[$row] ?? '' }}" class="w-full rounded-lg border-0 bg-slate-50 px-2 py-1.5 text-sm focus:bg-white focus:outline-none focus:ring-2 focus:ring-brand-100" placeholder="e.g. 6 months / delayed">
                </label>
            @endforeach
        </div>
    </div>

@elseif ($type === 'radio' && collect($f['choices'])->contains(fn ($l) => mb_strlen($l) > 40))
    <div @class(['@2xl:col-span-2' => $wide])>
        <p class="label">{{ $f['label'] }}</p>
        <div class="grid gap-2 @xl:grid-cols-2 @4xl:grid-cols-3">
            @foreach ($f['choices'] as $opt => $optLabel)
                <label class="flex cursor-pointer items-start gap-3 rounded-xl border border-slate-200 px-3 py-2.5 text-sm hover:bg-slate-50 has-[:checked]:border-brand-400 has-[:checked]:bg-brand-50">
                    <input type="radio" name="{{ $name }}" value="{{ $opt }}" class="mt-0.5 size-4" @checked((string) $value === (string) $opt)>
                    <span><strong class="font-semibold text-slate-900">{{ \Illuminate\Support\Str::before($optLabel, ' – ') }}</strong>{{ str_contains($optLabel, ' – ') ? ' – '.\Illuminate\Support\Str::after($optLabel, ' – ') : '' }}</span>
                </label>
            @endforeach
        </div>
        @error($errKey) <p class="field-error">{{ $message }}</p> @enderror
    </div>

@elseif ($type === 'radio')
    <div @class(['@2xl:col-span-2' => $wide])>
        <p class="label">{{ $f['label'] }}</p>
        <div class="flex flex-wrap gap-2">
            @foreach ($f['choices'] as $opt => $optLabel)
                <label class="cursor-pointer">
                    <input type="radio" name="{{ $name }}" value="{{ $opt }}" class="peer sr-only" @checked((string) $value === (string) $opt)>
                    <span class="inline-flex rounded-full border border-slate-200 bg-white px-3 py-1.5 text-sm text-slate-700 transition hover:border-brand-300 peer-checked:border-brand-600 peer-checked:bg-brand-600 peer-checked:text-white peer-focus-visible:ring-2 peer-focus-visible:ring-brand-200">{{ $optLabel }}</span>
                </label>
            @endforeach
        </div>
        @error($errKey) <p class="field-error">{{ $message }}</p> @enderror
    </div>

@elseif ($type === 'checks')
    <div @class(['@2xl:col-span-2' => $wide])>
        <p class="label">{{ $f['label'] }}</p>
        <div class="grid gap-2 @md:grid-cols-2 @4xl:grid-cols-3">
            @foreach ($f['choices'] as $opt => $optLabel)
                <label class="flex cursor-pointer items-start gap-2.5 rounded-xl border border-slate-200 px-3 py-2 text-sm hover:bg-slate-50 has-[:checked]:border-brand-300 has-[:checked]:bg-brand-50">
                    <input type="checkbox" name="{{ $name }}[]" value="{{ $opt }}" class="mt-0.5 size-4 accent-brand-700" @checked(in_array($opt, (array) $value, true))>
                    <span>{{ $optLabel }}</span>
                </label>
            @endforeach
        </div>
        @error($errKey) <p class="field-error">{{ $message }}</p> @enderror
    </div>

@elseif ($type === 'textarea')
    <div @class(['@2xl:col-span-2' => $wide])>
        <label for="{{ $id }}" class="label">{{ $f['label'] }} @if (! empty($f['required']))<span class="text-rose-600">*</span>@endif</label>
        <textarea id="{{ $id }}" name="{{ $name }}" rows="{{ $f['rows'] ?? 3 }}" class="input @error($errKey) input-error @enderror" placeholder="{{ $f['hint'] ?? '' }}">{{ $value }}</textarea>
        @error($errKey) <p class="field-error">{{ $message }}</p> @enderror
    </div>

@else
    <div @class(['@2xl:col-span-2' => $wide])>
        <label for="{{ $id }}" class="label">{{ $f['label'] }}</label>
        <input id="{{ $id }}" type="{{ $type === 'number' ? 'number' : ($type === 'date' ? 'date' : 'text') }}" name="{{ $name }}" value="{{ $value }}"
               @if (! empty($f['step'])) step="{{ $f['step'] }}" @endif
               @if (! empty($f['readonly'])) readonly tabindex="-1" @endif
               @class(['input', 'bg-slate-50 text-slate-500' => ! empty($f['readonly']), 'input-error' => $errors->has($errKey)])
               placeholder="{{ $f['hint'] ?? '' }}" data-child-field="{{ $key }}">
        @error($errKey) <p class="field-error">{{ $message }}</p> @enderror
    </div>
@endif
