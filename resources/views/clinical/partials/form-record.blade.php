{{-- Print view of a form rendered from its definition (child & adolescent, forensic…): every answered field, section by section. --}}
@php $CF = \App\Support\ClerkingForms::class; @endphp
@foreach ($CF::definitions($record->form_type) as $letter => $sec)
    @php
        $rows = [];
        foreach ($sec[1] as $raw) {
            $f = $CF::field($raw);
            if (in_array($f['type'], ['info', 'heading', 'note'], true)) continue;
            if ($f['key'] === 'certify') continue;
            $v = $CF::display($f, $record);
            if ($f['type'] === 'radio') { $v = $f['choices'][$v] ?? null; }
            elseif ($f['type'] === 'checks') { $v = collect((array) $v)->map(fn ($k) => $f['choices'][$k] ?? $k)->implode(' · '); }
            elseif ($f['type'] === 'date' && $v) { $v = \Illuminate\Support\Carbon::parse($v)->format('j M Y'); }
            elseif ($f['type'] === 'milestones') { $v = collect($f['choices'])->map(fn ($l, $k) => filled($v[$k] ?? null) ? $l.': '.$v[$k] : null)->filter()->implode("\n"); }
            elseif ($f['type'] === 'scale') {
                $res = $CF::scaleResult($f, $v, $appointment->sex());
                $v = $res['score'] === null ? null : [
                    'summary' => $CF::scaleSummary($f, $v, $appointment->sex()),
                    'hot' => in_array($res['band'][1] ?? '', ['rose', 'amber'], true),
                    'flags' => $res['flags'],
                    'rows' => collect($CF::scaleItems($f))->map(fn ($it, $row) => ['q' => $it[0], 'a' => isset($v['items'][$row]) && $v['items'][$row] !== null ? ($it[1][$v['items'][$row]] ?? '').' ('.$v['items'][$row].')' : '—'])->values()->all(),
                ];
            }
            elseif ($f['type'] === 'grid') {
                $v = collect($f['choices'])->map(fn ($l, $k) => filled($v[$k]['v'] ?? null) || filled($v[$k]['d'] ?? null)
                    ? ['label' => $l, 'v' => $f['options'][$v[$k]['v'] ?? ''] ?? '', 'd' => $v[$k]['d'] ?? '', 'hot' => in_array($v[$k]['v'] ?? '', ['present', 'yes', 'high', 'impaired'], true)]
                    : null)->filter()->values()->all();
            }
            if (filled($v)) $rows[] = ['f' => $f, 'v' => $v];
        }
    @endphp

    @if ($letter === 'A')
        <section class="mt-6">
            <h2 class="text-sm font-semibold uppercase tracking-wide text-slate-500">A · {{ $sec[0] }}</h2>
            <dl class="mt-2 grid gap-x-6 gap-y-2 text-sm sm:grid-cols-3">
                <div><dt class="text-xs text-slate-500">{{ \App\Support\ClerkingForms::isChildForm($record->form_type) ? 'Child’s name' : 'Patient’s name' }}</dt><dd class="font-medium">{{ $appointment->full_name }}</dd></div>
                <div><dt class="text-xs text-slate-500">Date of birth / age</dt><dd class="font-medium">{{ $appointment->dob()?->format('j M Y') ?? '—' }}{{ $appointment->ageLabel() ? ' · '.$appointment->ageLabel() : '' }}</dd></div>
                <div><dt class="text-xs text-slate-500">Sex</dt><dd class="font-medium">{{ $appointment->sex() ?? '—' }}</dd></div>
                @foreach ($rows as $r)
                    <div @class(['sm:col-span-3' => $r['f']['wide']])><dt class="text-xs text-slate-500">{{ $r['f']['label'] }}</dt><dd class="whitespace-pre-line">{{ $r['v'] }}</dd></div>
                @endforeach
            </dl>
        </section>
    @elseif ($rows)
        <section class="mt-6 break-inside-avoid-page">
            <h2 class="text-sm font-semibold uppercase tracking-wide text-slate-500">{{ $letter }} · {{ $sec[0] }}</h2>
            <div class="mt-2 space-y-3 text-sm">
                @foreach ($rows as $r)
                    @if ($r['f']['type'] === 'scale')
                        <div>
                            <p @class(['font-semibold', 'text-rose-700' => $r['v']['hot'], 'text-slate-900' => ! $r['v']['hot']])>{{ $r['v']['summary'] }}</p>
                            @foreach ($r['v']['flags'] as $flag)<p class="text-xs font-medium text-rose-700">{{ $flag }}</p>@endforeach
                            <table class="mt-1 w-full text-left text-xs">
                                <tbody class="divide-y divide-slate-100">
                                    @foreach ($r['v']['rows'] as $i => $row)
                                        <tr><td class="w-6 py-1 align-top text-slate-400">{{ $i + 1 }}.</td><td class="py-1 pr-3 text-slate-700">{{ $row['q'] }}</td><td class="whitespace-nowrap py-1 text-right font-medium">{{ $row['a'] }}</td></tr>
                                    @endforeach
                                </tbody>
                            </table>
                        </div>
                    @elseif ($r['f']['type'] === 'grid')
                        <table class="w-full text-left text-sm">
                            <thead class="text-xs text-slate-500"><tr><th class="py-1 pr-3 font-medium">{{ $r['f']['label'] }}</th><th class="py-1 pr-3 font-medium"></th><th class="py-1 font-medium">{{ $r['f']['detail'] ?? '' }}</th></tr></thead>
                            <tbody class="divide-y divide-slate-100">
                                @foreach ($r['v'] as $g)
                                    <tr><td class="py-1.5 pr-3">{{ $g['label'] }}</td><td @class(['py-1.5 pr-3 font-medium', 'text-rose-700' => $g['hot']])>{{ $g['v'] }}</td><td class="py-1.5 text-slate-700">{{ $g['d'] }}</td></tr>
                                @endforeach
                            </tbody>
                        </table>
                    @else
                        <div><p class="font-medium text-slate-900">{{ $r['f']['label'] }}</p><p class="whitespace-pre-line text-slate-700">{{ $r['v'] }}</p></div>
                    @endif
                @endforeach
                @if (collect($sec[1])->contains(fn ($r) => $CF::field($r)['key'] === 'risk') && $record->risk_level)
                    <p><span class="font-medium">Overall risk:</span> {{ \App\Support\Clinical::RISK_LEVELS[$record->risk_level][0] }}</p>
                @endif
            </div>
        </section>
    @endif
@endforeach

@if ($record->form_type === 'forensic')
    <section class="mt-8 rounded-xl border border-slate-300 p-4 text-sm break-inside-avoid-page">
        <p class="text-xs leading-relaxed text-slate-600">I certify that I conducted the assessment documented above and that this record accurately reflects the information available to me, my clinical observations and my professional opinion. I have identified relevant limitations and sources of information where applicable.</p>
        <dl class="mt-3 grid gap-3 sm:grid-cols-3">
            <div><dt class="text-xs text-slate-500">Assessing psychiatrist</dt><dd class="font-medium">{{ $record->signer?->display_name ?? $record->doctor?->display_name ?? '—' }}</dd></div>
            <div><dt class="text-xs text-slate-500">Registration no.</dt><dd class="font-medium">{{ ($record->signer ?? $record->doctor)?->doctorProfile?->registration_number ?: '—' }}</dd></div>
            <div><dt class="text-xs text-slate-500">Electronic signature</dt><dd class="font-medium">{{ $record->isSigned() ? $record->signed_at->format('j M Y, g:i a').' · staff ID '.$record->signed_by : 'Not signed (draft)' }}</dd></div>
        </dl>
        <p class="mt-3 text-[11px] text-slate-500">Fitness to plead and criminal responsibility are distinct forensic questions. This is a reasoned clinical opinion based on the evidence available; the court retains responsibility for legal determinations.</p>
    </section>
@endif
