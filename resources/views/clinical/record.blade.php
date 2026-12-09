{{-- Read-only clerking record (print-friendly). Patients never see this page. --}}
@php
    $C = \App\Support\Clinical::class;
    $mse = $record->mse ?? [];
    $risk = $record->risk ?? [];
    $pp = $appointment->patient?->patientProfile;
    $triage = $appointment->latestTriage;
    $previous = $previous ?? collect();
    $previousRoute = $previousRoute ?? null;
@endphp
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <meta name="robots" content="noindex">
    <title>Clerking – {{ $appointment->full_name }} – {{ config('psychoafia.name') }}</title>
    <link rel="preconnect" href="https://fonts.bunny.net">
    <link href="https://fonts.bunny.net/css?family=raleway:400,500,600,700|inter:400,500,600" rel="stylesheet">
    @vite(['resources/css/app.css', 'resources/js/app.js'])
    <style>@media print { .no-print { display: none !important; } body { background: #fff !important; } .sheet { box-shadow: none !important; border: 0 !important; } }</style>
</head>
<body class="bg-slate-100 text-slate-900 antialiased">
    <div class="no-print sticky top-0 z-10 border-b border-slate-200 bg-white/95 backdrop-blur">
        <div class="mx-auto flex max-w-4xl items-center justify-between gap-3 px-5 py-3">
            <a href="{{ $back }}" class="btn-secondary btn-sm">&larr; Back</a>
            <div class="flex gap-2">
                @if ($editUrl)<a href="{{ $editUrl }}" class="btn-secondary btn-sm"><x-icon name="pencil" class="size-4" /> Continue editing</a>@endif
                <button type="button" onclick="window.print()" class="btn-primary btn-sm"><x-icon name="printer" class="size-4" /> Print</button>
            </div>
        </div>
    </div>

    <main class="sheet mx-auto my-6 max-w-4xl rounded-2xl border border-slate-200 bg-white p-8 shadow-sm print:my-0 print:p-0">
        <header class="flex flex-wrap items-start justify-between gap-4 border-b border-slate-200 pb-5">
            <div>
                <p class="text-xs font-semibold uppercase tracking-wider text-brand-700">{{ config('psychoafia.name') }} · {{ $record->formName() }}</p>
                <h1 class="mt-1 text-2xl font-medium">{{ $appointment->full_name }}</h1>
                <p class="mt-1 text-sm text-slate-600">
                    {{ $appointment->reference }} · {{ $appointment->phone }}
                    @if ($appointment->dob()) · {{ $appointment->ageLabel() }} (DOB {{ $appointment->dob()->format('j M Y') }}) @endif
                    @if ($appointment->sex()) · {{ $appointment->sex() }} @endif
                </p>
                <p class="text-sm text-slate-600">{{ $appointment->service?->name ?? 'Consultation' }} · {{ $appointment->mode_label }} · {{ ($appointment->confirmed_for ?? $appointment->preferred_date)->format('D j M Y') }}</p>
            </div>
            <div class="text-right text-sm">
                <x-triage-badge :appointment="$appointment" />
                @if ($record->risk_level)
                    <span class="ml-1 inline-flex rounded-full px-2.5 py-0.5 text-xs font-medium ring-1 ring-inset {{ $C::RISK_LEVELS[$record->risk_level][1] }}">{{ $C::RISK_LEVELS[$record->risk_level][0] }} risk</span>
                @endif
                <p class="mt-2 text-slate-600">Clinician: <strong>{{ $record->doctor?->display_name ?? '—' }}</strong></p>
                <p class="text-xs text-slate-500">{{ $record->isSigned() ? 'Signed '.$record->signed_at->format('j M Y, g:i a').' by '.($record->signer?->name ?? '—') : 'DRAFT – not signed' }}</p>
            </div>
        </header>

        @php
            $block = function (string $title, ?string $text) {
                return filled($text) ? ['title' => $title, 'text' => $text] : null;
            };
            $history = array_filter(array_merge(
                [$block('Informant', $record->informant)],
                collect($C::HISTORY)->map(fn ($v, $f) => $block($v[0], $record->{$f}))->values()->all(),
                [$block('Allergies', $record->allergies)],
            ));
        @endphp

        @if ($triage)
            <section class="mt-6">
                <h2 class="text-sm font-semibold uppercase tracking-wide text-slate-500">Triage</h2>
                <div class="mt-2 text-sm">
                    <p>{{ $triage->level_name }} · {{ $triage->created_at->format('j M Y, g:i a') }} · {{ $triage->nurse?->name ?? '—' }}@if ($triage->chief_complaint) — {{ $triage->chief_complaint }}@endif</p>
                    @include('clinical.partials.vitals', ['t' => $triage])
                </div>
            </section>
        @endif

        @if ($record->isGenericForm())
            @include('clinical.partials.form-record')
        @else
        @if ($history)
            <section class="mt-6">
                <h2 class="text-sm font-semibold uppercase tracking-wide text-slate-500">History</h2>
                <dl class="mt-2 space-y-3 text-sm">
                    @foreach ($history as $h)
                        <div><dt class="font-medium text-slate-900">{{ $h['title'] }}</dt><dd class="whitespace-pre-line text-slate-700">{{ $h['text'] }}</dd></div>
                    @endforeach
                </dl>
            </section>
        @endif

        @if (array_filter($mse))
            <section class="mt-6">
                <h2 class="text-sm font-semibold uppercase tracking-wide text-slate-500">Mental state examination</h2>
                <dl class="mt-2 grid gap-x-6 gap-y-3 text-sm sm:grid-cols-2">
                    @foreach ($C::MSE as $key => [$label])
                        @if (filled($mse[$key] ?? null))
                            <div><dt class="font-medium text-slate-900">{{ $label }}</dt><dd class="whitespace-pre-line text-slate-700">{{ $mse[$key] }}</dd></div>
                        @endif
                    @endforeach
                </dl>
            </section>
        @endif

        @if (array_filter($risk) || $record->risk_level)
            <section class="mt-6">
                <h2 class="text-sm font-semibold uppercase tracking-wide text-slate-500">Risk assessment</h2>
                <dl class="mt-2 space-y-3 text-sm">
                    @foreach ($C::RISK + ['notes' => 'Safety plan / risk management'] as $key => $label)
                        @if (filled($risk[$key] ?? null))
                            <div><dt class="font-medium text-slate-900">{{ $label }}</dt><dd class="whitespace-pre-line text-slate-700">{{ $risk[$key] }}</dd></div>
                        @endif
                    @endforeach
                    @if ($record->risk_level)<div><dt class="font-medium text-slate-900">Overall risk</dt><dd>{{ $C::RISK_LEVELS[$record->risk_level][0] }}</dd></div>@endif
                </dl>
            </section>
        @endif

        @foreach ([['Physical examination', $record->physical_exam], ['Investigations', $record->investigations], ['Formulation', $record->formulation]] as [$title, $text])
            @if (filled($text))
                <section class="mt-6">
                    <h2 class="text-sm font-semibold uppercase tracking-wide text-slate-500">{{ $title }}</h2>
                    <p class="mt-2 whitespace-pre-line text-sm text-slate-700">{{ $text }}</p>
                </section>
            @endif
        @endforeach
        @endif

        @if (! empty($record->diagnoses))
            <section class="mt-6">
                <h2 class="text-sm font-semibold uppercase tracking-wide text-slate-500">Diagnosis</h2>
                <table class="mt-2 w-full text-left text-sm">
                    <thead class="text-xs text-slate-500"><tr><th class="py-1 pr-3 font-medium">ICD-11</th><th class="py-1 pr-3 font-medium">Diagnosis</th><th class="py-1 pr-3 font-medium">Type</th><th class="py-1 font-medium">Certainty</th></tr></thead>
                    <tbody class="divide-y divide-slate-100">
                        @foreach ($record->diagnoses as $d)
                            <tr>
                                <td class="py-1.5 pr-3 font-mono">{{ $d['code'] ?: '—' }}</td>
                                <td @class(['py-1.5 pr-3', 'font-semibold' => ($d['type'] ?? '') === 'primary'])>{{ $d['name'] }}</td>
                                <td class="py-1.5 pr-3">{{ ucfirst($d['type'] ?? '') }}</td>
                                <td class="py-1.5">{{ $C::CERTAINTY[$d['certainty'] ?? ''] ?? '' }}</td>
                            </tr>
                        @endforeach
                    </tbody>
                </table>
            </section>
        @endif

        @if (! empty($record->prescriptions))
            <section class="mt-6">
                <h2 class="text-sm font-semibold uppercase tracking-wide text-slate-500">Prescription</h2>
                <table class="mt-2 w-full text-left text-sm">
                    <thead class="text-xs text-slate-500"><tr><th class="py-1 pr-3 font-medium">Medicine</th><th class="py-1 pr-3 font-medium">Dose</th><th class="py-1 pr-3 font-medium">Frequency</th><th class="py-1 pr-3 font-medium">Route</th><th class="py-1 pr-3 font-medium">Duration</th><th class="py-1 pr-3 font-medium">Instructions</th><th class="py-1 font-medium">Supply</th></tr></thead>
                    <tbody class="divide-y divide-slate-100">
                        @foreach ($record->prescriptions as $rx)
                            <tr>
                                <td class="py-1.5 pr-3 font-medium">{{ $rx['drug'] }}</td>
                                <td class="py-1.5 pr-3">{{ $rx['dose'] ?? '' }}</td>
                                <td class="py-1.5 pr-3">{{ $C::FREQUENCIES[$rx['frequency'] ?? ''][0] ?? '' }}</td>
                                <td class="py-1.5 pr-3">{{ $C::ROUTES[$rx['route'] ?? ''] ?? '' }}</td>
                                <td class="py-1.5 pr-3">{{ $rx['duration'] ?? '' }}</td>
                                <td class="py-1.5 pr-3">{{ $rx['instructions'] ?? '' }}</td>
                                <td class="py-1.5 text-xs">{{ (int) ($rx['dispensed'] ?? 0) > 0 ? 'Dispensed '.$rx['dispensed'].' '.($rx['unit'] ?? '') : (! empty($rx['medicine_id']) ? 'Not dispensed (stock)' : 'Outside prescription') }}</td>
                            </tr>
                        @endforeach
                    </tbody>
                </table>
            </section>
        @endif

        @php
            $plan = array_filter([
                'Medication notes' => $record->plan_medication,
                'Psychological & social' => $record->plan_psychological,
                'Referrals' => $record->plan_referrals,
                'Other plan' => $record->plan_other,
                'Advice given to the patient' => $record->patient_advice,
                'Follow-up' => trim(($record->follow_up_on?->format('D j M Y') ?? '').' '.($record->follow_up_note ?? '').($record->plan_sent_at ? ' (plan sent to patient '.$record->plan_sent_at->format('j M').')' : '')),
            ], fn ($v) => filled($v));
        @endphp
        @if ($plan)
            <section class="mt-6">
                <h2 class="text-sm font-semibold uppercase tracking-wide text-slate-500">Management plan</h2>
                <dl class="mt-2 space-y-3 text-sm">
                    @foreach ($plan as $title => $text)
                        <div><dt class="font-medium text-slate-900">{{ $title }}</dt><dd class="whitespace-pre-line text-slate-700">{{ $text }}</dd></div>
                    @endforeach
                </dl>
            </section>
        @endif

        <footer class="mt-10 flex justify-between border-t border-slate-200 pt-4 text-xs text-slate-500">
            <span>Confidential medical record</span>
            <span>Printed {{ now()->format('j M Y, g:i a') }} by {{ auth()->user()->name }}</span>
        </footer>
    </main>

    @if ($previous->isNotEmpty() && $previousRoute)
        <section class="no-print mx-auto mb-10 max-w-4xl">
            <h2 class="mb-2 text-sm font-semibold text-slate-600">Earlier records</h2>
            <div class="grid gap-2 sm:grid-cols-2">
                @foreach ($previous as $p)
                    <a href="{{ route($previousRoute, $p->appointment_id) }}" class="rounded-xl border border-slate-200 bg-white p-3 text-sm hover:border-brand-300">
                        <span class="font-medium">{{ $p->created_at->format('j M Y') }}</span> · {{ $p->doctor?->display_name ?? '—' }}
                        @if ($p->diagnosisSummary())<span class="block text-xs text-slate-600">{{ \Illuminate\Support\Str::limit($p->diagnosisSummary(), 100) }}</span>@endif
                    </a>
                @endforeach
            </div>
        </section>
    @endif
</body>
</html>
