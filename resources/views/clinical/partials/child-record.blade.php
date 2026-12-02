{{-- Print view of a child & adolescent clerking: every answered field, section by section. --}}
@php $CF = \App\Support\ClerkingForms::class; @endphp
@foreach ($CF::child() as $letter => $sec)
    @php
        $rows = [];
        foreach ($sec[1] as $raw) {
            $f = $CF::field($raw);
            if (in_array($f['type'], ['info', 'heading'], true)) continue;
            $v = $CF::display($f, $record);
            if ($f['type'] === 'radio') { $v = $f['choices'][$v] ?? null; }
            elseif ($f['type'] === 'checks') { $v = collect((array) $v)->map(fn ($k) => $f['choices'][$k] ?? $k)->implode(' · '); }
            elseif ($f['type'] === 'date' && $v) { $v = \Illuminate\Support\Carbon::parse($v)->format('j M Y'); }
            elseif ($f['type'] === 'milestones') { $v = collect($f['choices'])->map(fn ($l, $k) => filled($v[$k] ?? null) ? $l.': '.$v[$k] : null)->filter()->implode("\n"); }
            elseif ($f['type'] === 'grid') {
                $v = collect($f['choices'])->map(fn ($l, $k) => filled($v[$k]['v'] ?? null) || filled($v[$k]['d'] ?? null)
                    ? ['label' => $l, 'v' => $f['options'][$v[$k]['v'] ?? ''] ?? '', 'd' => $v[$k]['d'] ?? '', 'hot' => in_array($v[$k]['v'] ?? '', ['present', 'yes', 'high'], true)]
                    : null)->filter()->values()->all();
            }
            if (filled($v)) $rows[] = ['f' => $f, 'v' => $v];
        }
    @endphp

    @if ($letter === 'A')
        <section class="mt-6">
            <h2 class="text-sm font-semibold uppercase tracking-wide text-slate-500">A · {{ $sec[0] }}</h2>
            <dl class="mt-2 grid gap-x-6 gap-y-2 text-sm sm:grid-cols-3">
                <div><dt class="text-xs text-slate-500">Child’s name</dt><dd class="font-medium">{{ $appointment->full_name }}</dd></div>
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
                    @if ($r['f']['type'] === 'grid')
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
                @if ($letter === 'L' && $record->risk_level)
                    <p><span class="font-medium">Overall risk:</span> {{ \App\Support\Clinical::RISK_LEVELS[$record->risk_level][0] }}</p>
                @endif
            </div>
        </section>
    @endif
@endforeach
