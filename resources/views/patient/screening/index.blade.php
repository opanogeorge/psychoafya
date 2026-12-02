@extends('layouts.portal')

@section('title', 'Screening')

@section('content')
    <div class="max-w-5xl space-y-8">
        <div class="rounded-2xl border border-slate-200 bg-white p-7 sm:p-8">
            <span class="inline-flex items-center gap-2 rounded-full bg-brand-50 px-3 py-1 text-xs font-medium text-brand-700"><x-icon name="activity" class="size-3.5" /> Screening tools</span>
            <h2 class="mt-4 text-3xl font-medium">Screen yourself</h2>
            <p class="mt-2 max-w-2xl text-slate-600">Short questionnaires used by health professionals worldwide to check for common symptoms. You’ll get your score and what it suggests. It is <strong class="text-slate-900">not a diagnosis</strong>, but it can help you decide whether to speak to a clinician.</p>
        </div>

        <div class="grid gap-4 md:grid-cols-3">
            @foreach ($tools as $key => $tool)
                @php $last = $lastByTool[$key] ?? null; @endphp
                <div class="card flex flex-col p-6">
                    <span class="grid size-11 place-items-center rounded-xl bg-brand-50 text-brand-700"><x-icon :name="$tool['icon']" /></span>
                    <h3 class="mt-4 text-lg font-medium text-slate-900">{{ $tool['name'] }}</h3>
                    <p class="text-xs font-medium text-brand-700">{{ $tool['short'] }} · {{ count($tool['items']) }} questions</p>
                    <p class="mt-2 flex-1 text-sm text-slate-600">{{ $tool['about'] }}</p>
                    @if ($last)
                        <a href="{{ route('patient.screening.show', $last) }}" class="mt-3 text-xs text-slate-500 hover:text-brand-700">Last: {{ $last->band_label }} ({{ $last->score }}) · {{ $last->created_at->diffForHumans() }}</a>
                    @endif
                    <a href="{{ route('patient.screening.create', $key) }}" class="btn-secondary mt-4">{{ $last ? 'Screen again' : 'Start' }} · {{ $tool['minutes'] }} min</a>
                </div>
            @endforeach
        </div>

        @include('patient.screening.history', ['history' => $history, 'emptyText' => 'No screening results yet.'])

        @if ($otherTabHasTools)
            <a href="{{ route('patient.assessment.index') }}" class="card flex items-center justify-between gap-4 p-5 text-sm hover:border-brand-300">
                <span><span class="font-medium text-slate-900">Want a broader check-in?</span> <span class="text-slate-500">The wellness self-assessment looks at sleep, stress, relationships and more.</span></span>
                <span class="flex items-center gap-1 font-semibold text-brand-700">Self-assessment <x-icon name="arrow-right" class="size-4" /></span>
            </a>
        @endif

        <p class="text-xs text-slate-500">PHQ-9 and GAD-7 were developed by Drs Robert L. Spitzer, Janet B.W. Williams, Kurt Kroenke and colleagues. WHO-5 © World Health Organization. Free to use.</p>
        <p class="text-xs text-slate-500">{{ config('psychoafia.screening.disclaimer') }}</p>
    </div>
@endsection
