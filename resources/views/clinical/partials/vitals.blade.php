{{-- Compact vital signs for one triage ($t) --}}
@php
    $ab = $t->abnormal();
    $items = array_filter([
        'bp' => $t->bp ? ['BP', $t->bp] : null,
        'pulse' => $t->pulse ? ['Pulse', $t->pulse] : null,
        'temperature' => $t->temperature ? ['Temp', $t->temperature.'°C'] : null,
        'resp_rate' => $t->resp_rate ? ['RR', $t->resp_rate] : null,
        'spo2' => $t->spo2 ? ['SpO₂', $t->spo2.'%'] : null,
        'weight' => $t->weight_kg ? ['Wt', $t->weight_kg.' kg'] : null,
        'bmi' => $t->bmi ? ['BMI', $t->bmi] : null,
        'blood_sugar' => $t->blood_sugar ? ['RBS', $t->blood_sugar] : null,
    ]);
@endphp
@if ($items)
    <dl class="mt-2 flex flex-wrap gap-1.5">
        @foreach ($items as $key => [$label, $value])
            <div @class(['rounded-lg px-2 py-1 text-xs', 'bg-rose-100 text-rose-800 font-semibold' => isset($ab[$key]), 'bg-slate-100 text-slate-700' => ! isset($ab[$key])])>
                <dt class="inline text-slate-500">{{ $label }}</dt> <dd class="inline">{{ $value }}</dd>
            </div>
        @endforeach
    </dl>
@endif
@if (! empty($t->flags))
    <p class="mt-2 text-xs text-rose-700">⚠ {{ collect($t->flags)->map(fn ($f) => \App\Support\Clinical::TRIAGE_FLAGS[$f] ?? $f)->implode(' · ') }}</p>
@endif
@if ($t->notes)<p class="mt-2 whitespace-pre-line text-xs text-slate-600">{{ $t->notes }}</p>@endif
