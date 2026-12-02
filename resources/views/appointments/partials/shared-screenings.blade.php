{{-- Self-assessment results the patient chose to share. Expects $screenings (collection). --}}
@if ($screenings->isNotEmpty())
    <section class="card overflow-hidden">
        <div class="flex items-center justify-between gap-3 border-b border-slate-100 px-6 py-4">
            <h3 class="flex items-center gap-2 font-sans text-base font-semibold text-slate-900"><x-icon name="activity" class="size-5 text-brand-600" /> Shared self-assessments</h3>
            <span class="text-xs text-slate-500">Patient-reported · not a diagnosis</span>
        </div>
        <ul class="divide-y divide-slate-100">
            @foreach ($screenings as $sc)
                @php $def = \App\Support\ScreeningTools::get($sc->tool); @endphp
                <li class="px-6 py-4">
                    <details>
                        <summary class="flex cursor-pointer list-none flex-wrap items-center justify-between gap-2">
                            <span>
                                <span class="font-medium text-slate-900">{{ $sc->tool_name }}</span>
                                <span class="text-xs text-slate-500">· {{ $sc->created_at->format('j M Y') }}</span>
                                @if ($sc->risk_flag) <span class="ml-1 rounded bg-rose-100 px-1.5 py-0.5 text-[11px] font-semibold text-rose-700">Self-harm item positive</span> @endif
                                @if ($sc->help_requested_at) <span class="ml-1 rounded bg-amber-100 px-1.5 py-0.5 text-[11px] font-semibold text-amber-800">Asked to be contacted</span> @endif
                            </span>
                            <span class="rounded-full px-2.5 py-1 text-xs font-medium {{ \App\Support\ScreeningTools::toneClasses($sc->band_tone)['pill'] }}">{{ $sc->band_label }} · {{ $sc->score }}/{{ $def['max'] ?? '' }}</span>
                        </summary>
                        <div class="mt-3 space-y-2 text-sm">
                            @if ($def)
                                <ol class="space-y-1 text-slate-600">
                                    @foreach ($def['items'] as $i => $q)
                                        <li class="flex justify-between gap-3"><span>{{ $i + 1 }}. {{ $q }}</span><span class="shrink-0 font-medium text-slate-800">{{ $def['options'][$sc->answers[$i] ?? 0] ?? '—' }}</span></li>
                                    @endforeach
                                </ol>
                            @endif
                            @if ($sc->reflection)
                                <p class="rounded-lg bg-slate-50 p-3 text-slate-700"><span class="block text-xs font-medium text-slate-500">Patient’s own words</span>{{ $sc->reflection }}</p>
                            @endif
                        </div>
                    </details>
                </li>
            @endforeach
        </ul>
    </section>
@endif
