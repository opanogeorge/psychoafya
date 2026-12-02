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
    $id = 'f_'.str_replace('.', '_', $key ?? uniqid());
@endphp

@if ($type === 'heading')
    <h4 class="border-t border-slate-100 pt-4 text-sm font-semibold uppercase tracking-wide text-slate-500 lg:col-span-2">{{ $f['label'] }}</h4>

@elseif ($type === 'note')
    <p class="whitespace-pre-line rounded-xl border border-slate-200 bg-slate-50 px-4 py-3 text-sm text-slate-700 lg:col-span-2">{{ $f['label'] }}</p>

@elseif ($type === 'info' && $key === 'demographics')
    <div class="grid gap-3 rounded-2xl bg-slate-50 p-4 text-sm sm:grid-cols-4 lg:col-span-2">
        <div><p class="text-xs text-slate-500">{{ $record->form_type === 'child' ? 'Child’s full name' : 'Patient’s full name' }}</p><p class="font-medium">{{ $appointment->full_name }}</p></div>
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
    <p class="rounded-xl border border-amber-200 bg-amber-50 px-4 py-3 text-sm text-amber-900 lg:col-span-2">Complete sensitively and privately where appropriate. Follow hospital child protection and reporting procedures.</p>

@elseif ($type === 'info' && $key === 'forensic_note')
    <p class="rounded-xl border border-amber-200 bg-amber-50 px-4 py-3 text-sm text-amber-900 lg:col-span-2">Confidential forensic record. Record the source of each material fact, distinguish reported information from direct clinical observation, and don’t present an allegation as an established fact.</p>

@elseif ($type === 'info' && $key === 'fitness_note')
    <p class="rounded-xl border border-slate-200 bg-slate-50 px-4 py-3 text-sm text-slate-700 lg:col-span-2">Assess each ability separately and record the clinical evidence supporting the rating. This section documents a clinical opinion and does not replace the court’s legal determination.</p>

@elseif ($type === 'info' && $key === 'certification')
    <div class="grid gap-3 rounded-2xl bg-slate-50 p-4 text-sm sm:grid-cols-3 lg:col-span-2">
        <div><p class="text-xs text-slate-500">Assessing psychiatrist</p><p class="font-medium">{{ ($record->signer ?? auth()->user())->display_name }}</p></div>
        <div><p class="text-xs text-slate-500">Professional registration no.</p><p class="font-medium">{{ ($record->signer ?? auth()->user())->doctorProfile?->registration_number ?: '—' }}</p></div>
        <div><p class="text-xs text-slate-500">Electronic signature / staff ID</p><p class="font-medium">{{ $record->isSigned() ? 'Signed '.$record->signed_at->format('j M Y, g:i a').' · ID '.$record->signed_by : 'Applied when you click “Sign & finish”' }}</p></div>
    </div>
    <p class="rounded-xl border border-slate-200 px-4 py-3 text-xs leading-relaxed text-slate-600 lg:col-span-2">Fitness to plead and criminal responsibility are distinct forensic questions. The psychiatrist provides a reasoned clinical opinion based on the evidence available; the court retains responsibility for legal determinations.</p>

@elseif ($type === 'info' && $key === 'vitals')
    @if ($triage)
        <p class="rounded-xl bg-slate-50 px-4 py-2.5 text-xs text-slate-600 lg:col-span-2">Pre-filled from triage on {{ $triage->created_at->format('j M, g:i a') }} – check and update.</p>
    @endif

@elseif ($type === 'info' && $key === 'screening')
    <p class="rounded-xl bg-slate-50 px-4 py-3 text-sm text-slate-600 lg:col-span-2">Use authorised versions of validated tools and interpret results alongside clinical assessment. Self-screenings the patient/guardian shared from the portal appear on the appointment page.</p>

@elseif ($type === 'grid')
    <div class="lg:col-span-2">
        <div class="overflow-x-auto rounded-xl border border-slate-200">
            <table class="w-full min-w-[640px] text-left text-sm">
                <thead class="bg-slate-50 text-xs uppercase tracking-wide text-slate-500">
                    <tr>
                        <th class="px-3 py-2 font-medium">{{ $f['label'] }}</th>
                        @foreach ($f['options'] as $optLabel)<th class="w-20 px-2 py-2 text-center font-medium">{{ $optLabel }}</th>@endforeach
                        <th class="px-3 py-2 font-medium">{{ $f['detail'] ?? 'Details' }}</th>
                    </tr>
                </thead>
                <tbody class="divide-y divide-slate-100">
                    @foreach ($f['choices'] as $row => $rowLabel)
                        @php $cell = $value[$row] ?? []; @endphp
                        <tr class="align-middle" data-grid-row>
                            <td class="px-3 py-2 font-medium text-slate-800">{{ $rowLabel }}</td>
                            @foreach ($f['options'] as $opt => $optLabel)
                                <td class="px-2 py-2 text-center">
                                    <input type="radio" name="{{ $name }}[{{ $row }}][v]" value="{{ $opt }}" aria-label="{{ $rowLabel }}: {{ $optLabel }}" @checked(($cell['v'] ?? null) === $opt)
                                           @class(['size-4', 'accent-rose-600' => in_array($opt, ['present', 'yes', 'high', 'impaired'], true), 'accent-amber-500' => in_array($opt, ['moderate', 'uncertain'], true), 'accent-brand-700' => ! in_array($opt, ['present', 'yes', 'high', 'impaired', 'moderate', 'uncertain'], true)])>
                                </td>
                            @endforeach
                            <td class="px-3 py-1.5"><input name="{{ $name }}[{{ $row }}][d]" value="{{ $cell['d'] ?? '' }}" class="w-full rounded-lg border border-slate-200 px-2 py-1.5 text-sm focus:border-brand-500 focus:outline-none" aria-label="{{ $rowLabel }} – {{ $f['detail'] ?? 'details' }}"></td>
                        </tr>
                    @endforeach
                </tbody>
            </table>
        </div>
        @error($errKey) <p class="field-error">{{ $message }}</p> @enderror
        <button type="button" class="mt-2 text-xs font-medium text-slate-500 hover:text-brand-700" data-grid-clear>Clear row selections</button>
    </div>

@elseif ($type === 'milestones')
    <div class="lg:col-span-2">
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
    <div @class(['lg:col-span-2' => $wide])>
        <p class="label">{{ $f['label'] }}</p>
        <div class="grid gap-2">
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
    <div @class(['lg:col-span-2' => $wide])>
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
    <div @class(['lg:col-span-2' => $wide])>
        <p class="label">{{ $f['label'] }}</p>
        <div class="grid gap-2 sm:grid-cols-2">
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
    <div @class(['lg:col-span-2' => $wide])>
        <label for="{{ $id }}" class="label">{{ $f['label'] }} @if (! empty($f['required']))<span class="text-rose-600">*</span>@endif</label>
        <textarea id="{{ $id }}" name="{{ $name }}" rows="{{ $f['rows'] ?? 3 }}" class="input @error($errKey) input-error @enderror" placeholder="{{ $f['hint'] ?? '' }}">{{ $value }}</textarea>
        @error($errKey) <p class="field-error">{{ $message }}</p> @enderror
    </div>

@else
    <div @class(['lg:col-span-2' => $wide])>
        <label for="{{ $id }}" class="label">{{ $f['label'] }}</label>
        <input id="{{ $id }}" type="{{ $type === 'number' ? 'number' : ($type === 'date' ? 'date' : 'text') }}" name="{{ $name }}" value="{{ $value }}"
               @if (! empty($f['step'])) step="{{ $f['step'] }}" @endif
               @if (! empty($f['readonly'])) readonly tabindex="-1" @endif
               @class(['input', 'bg-slate-50 text-slate-500' => ! empty($f['readonly']), 'input-error' => $errors->has($errKey)])
               placeholder="{{ $f['hint'] ?? '' }}" data-child-field="{{ $key }}">
        @error($errKey) <p class="field-error">{{ $message }}</p> @enderror
    </div>
@endif
