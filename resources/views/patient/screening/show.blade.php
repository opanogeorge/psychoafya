@extends('layouts.portal')

@section('title', $tool['name'].' – your summary')

@section('actions')
    <a href="{{ route(\App\Support\ScreeningTools::sectionRoute($screening->tool)) }}" class="btn-secondary btn-sm">&larr; Back</a>
@endsection

@section('content')
    @php
        $tone = $band['tone'] ?? 'slate';
        $pct = $tool['max'] ? min(100, round($screening->score / $tool['max'] * 100)) : 0;
        $better = $tool['higher_is_better'] ?? false;
    @endphp

    <div class="grid max-w-6xl gap-6 xl:grid-cols-[1.6fr_1fr]">
        <div class="space-y-6">
            @if ($screening->risk_flag)
                @include('patient.screening.crisis', ['screening' => $screening])
            @endif

            {{-- Result --}}
            <section class="card p-6 sm:p-8">
                <p class="text-sm text-slate-500">{{ $tool['short'] }} · {{ $screening->created_at->format('j M Y, g:i a') }}</p>
                <div class="mt-3 flex flex-wrap items-end justify-between gap-4">
                    <h2 class="text-3xl font-medium">{{ $band['label'] ?? $screening->band }}</h2>
                    <p class="text-sm text-slate-500"><span class="text-2xl font-semibold text-slate-900">{{ $screening->score }}</span> / {{ $tool['max'] }}</p>
                </div>
                <div class="mt-4 h-3 overflow-hidden rounded-full bg-slate-100">
                    <div class="h-full rounded-full {{ \App\Support\ScreeningTools::toneClasses($tone)['bar'] }}" style="width: {{ max(3, $pct) }}%"></div>
                </div>
                <p class="mt-1.5 text-xs text-slate-500">{{ $better ? 'Higher scores mean better wellbeing.' : 'Higher scores mean more symptoms.' }}</p>

                @if ($previous)
                    @php
                        $diff = $screening->score - $previous->score;
                        $improved = $better ? $diff > 0 : $diff < 0;
                    @endphp
                    <p class="mt-4 rounded-xl bg-slate-50 p-3 text-sm text-slate-600">
                        Last time ({{ $previous->created_at->format('j M') }}): {{ $previous->score }}.
                        @if ($diff === 0) About the same. @elseif ($improved) <span class="font-medium text-emerald-700">That’s an improvement.</span> @else <span class="font-medium text-amber-700">A little harder than last time.</span> @endif
                    </p>
                @endif
            </section>

            {{-- Summary --}}
            <section class="card p-6 sm:p-8">
                @if ($screening->ai_summary)
                    <h3 class="flex items-center gap-2 font-sans text-base font-semibold text-slate-900"><x-icon name="sparkles" class="size-5 text-violet-600" /> Your personal summary</h3>
                    <div class="prose-site mt-4 text-slate-700">
                        @foreach (preg_split('/\R{2,}/', $screening->ai_summary) as $p)
                            <p>{!! nl2br(e(trim($p))) !!}</p>
                        @endforeach
                    </div>
                    <p class="mt-2 text-xs text-slate-400">Written by AI from your answers. It can make mistakes, so please talk to a clinician about anything that worries you.</p>
                    <details class="mt-5 rounded-xl bg-slate-50 p-4 text-sm">
                        <summary class="cursor-pointer font-medium text-slate-700">Standard summary</summary>
                        <div class="mt-3 space-y-2 text-slate-600">
                            @foreach (preg_split('/\R{2,}/', $screening->summary) as $p) <p>{{ $p }}</p> @endforeach
                        </div>
                    </details>
                @else
                    <h3 class="font-sans text-base font-semibold text-slate-900">Your summary</h3>
                    <div class="prose-site mt-4 text-slate-700">
                        @foreach (preg_split('/\R{2,}/', $screening->summary) as $p) <p>{{ $p }}</p> @endforeach
                    </div>
                @endif
            </section>

            {{-- Answers --}}
            <details class="card p-6">
                <summary class="cursor-pointer font-sans text-base font-semibold text-slate-900">Your answers</summary>
                <ol class="mt-4 space-y-3 text-sm">
                    @foreach ($tool['items'] as $i => $q)
                        <li class="flex justify-between gap-4 border-b border-slate-100 pb-3 last:border-0">
                            <span class="text-slate-600">{{ $i + 1 }}. {{ $q }}</span>
                            <span class="shrink-0 font-medium text-slate-900">{{ $tool['options'][$screening->answers[$i] ?? 0] ?? '—' }}</span>
                        </li>
                    @endforeach
                </ol>
                @if ($screening->reflection)
                    <p class="mt-4 rounded-xl bg-slate-50 p-4 text-sm text-slate-700"><span class="block text-xs font-medium text-slate-500">In your words</span>{{ $screening->reflection }}</p>
                @endif
            </details>
        </div>

        <aside class="space-y-6 xl:sticky xl:top-24 xl:self-start">
            <div class="card p-6">
                <h3 class="font-sans text-base font-semibold text-slate-900">What next?</h3>
                <div class="mt-4 space-y-2">
                    <a href="{{ route('appointments.create', ['screening_id' => $screening->id]) }}" class="btn-primary w-full"><x-icon name="calendar" class="size-4" /> Book a consultation</a>
                    @if (config('psychoafia.telepsychiatry.enabled'))
                        <a href="{{ route('appointments.create', ['mode' => 'telepsychiatry', 'screening_id' => $screening->id]) }}" class="btn-secondary w-full"><x-icon name="video" class="size-4" /> Talk to someone by video</a>
                    @endif
                    <a href="{{ route(\App\Support\ScreeningTools::sectionRoute($screening->tool)) }}" class="btn-ghost w-full">{{ \App\Support\ScreeningTools::section($screening->tool) === 'assessment' ? 'Back to self-assessment' : 'Try another screening' }}</a>
                </div>
            </div>

            @if (config('psychoafia.screening.allow_share'))
                <form method="POST" action="{{ route('patient.screening.share', $screening) }}" class="card p-6">
                    @csrf
                    <h3 class="font-sans text-base font-semibold text-slate-900">Share with the clinic</h3>
                    <p class="mt-1 text-sm text-slate-500">
                        @if ($screening->shared_at)
                            Shared {{ $screening->shared_at->format('j M Y') }}. Your clinician can see this result.
                        @else
                            Private to you. Sharing helps your clinician prepare for your appointment.
                        @endif
                    </p>
                    <button class="{{ $screening->shared_at ? 'btn-ghost' : 'btn-secondary' }} btn-sm mt-3">{{ $screening->shared_at ? 'Stop sharing' : 'Share this result' }}</button>
                </form>
            @endif

            @unless ($screening->risk_flag)
                <div class="rounded-2xl border border-slate-200 bg-white p-5 text-sm text-slate-600">
                    <p class="font-semibold text-slate-900">Need to talk to someone now?</p>
                    <ul class="mt-2 space-y-1">
                        @foreach (config('psychoafia.crisis_lines') as $line)
                            <li><a href="tel:{{ $line['tel'] }}" class="font-semibold text-slate-900 underline">{{ $line['number'] }}</a> – {{ $line['name'] }}</li>
                        @endforeach
                    </ul>
                </div>
            @endunless

            <p class="px-1 text-xs text-slate-500">{{ config('psychoafia.screening.disclaimer') }}</p>

            <form method="POST" action="{{ route('patient.screening.destroy', $screening) }}" data-confirm="Delete this result permanently?" class="px-1">
                @csrf @method('DELETE')
                <button class="text-xs text-slate-400 hover:text-rose-600">Delete this result</button>
            </form>
        </aside>
    </div>
@endsection
