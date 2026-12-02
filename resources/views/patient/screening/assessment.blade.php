@extends('layouts.portal')

@section('title', 'Self-assessment')

@section('content')
    <div class="max-w-5xl space-y-8">
        <div class="rounded-2xl bg-gradient-to-br from-brand-700 to-brand-900 p-7 text-white sm:p-8">
            <span class="inline-flex items-center gap-2 rounded-full bg-white/10 px-3 py-1 text-xs font-medium text-brand-100"><x-icon name="sparkles" class="size-3.5" /> Wellness check-in</span>
            <h2 class="mt-4 text-3xl font-medium text-white">How have you really been?</h2>
            <p class="mt-2 max-w-2xl text-brand-100">Reflect on the main areas of your life and get a private summary with practical ideas.
                @if (\App\Services\AiAssistant::enabled())
                    You can choose a personal summary written with AI, or the standard summary.
                @endif
                It’s <strong class="text-white">not a diagnosis</strong>.</p>
        </div>

        <div class="grid gap-4">
            @foreach ($tools as $key => $tool)
                @php $last = $lastByTool[$key] ?? null; @endphp
                <div class="card flex flex-col gap-5 p-6 sm:flex-row sm:items-center">
                    <span class="grid size-14 shrink-0 place-items-center rounded-2xl bg-gradient-to-br from-brand-500 to-brand-700 text-white"><x-icon :name="$tool['icon']" class="size-7" /></span>
                    <div class="flex-1">
                        <div class="flex flex-wrap items-center gap-2">
                            <h3 class="text-xl font-medium text-slate-900">{{ $tool['name'] }}</h3>
                            @if (\App\Services\AiAssistant::enabled())
                                <span class="inline-flex items-center gap-1 rounded-full bg-violet-50 px-2.5 py-0.5 text-xs font-medium text-violet-700"><x-icon name="sparkles" class="size-3" /> AI summary available</span>
                            @else
                                <span class="inline-flex items-center gap-1 rounded-full bg-slate-100 px-2.5 py-0.5 text-xs font-medium text-slate-600">Standard summary</span>
                            @endif
                        </div>
                        <p class="mt-1 text-sm text-slate-600">{{ $tool['about'] }}</p>
                        <p class="mt-2 text-xs text-slate-400">About {{ $tool['minutes'] }} minutes · {{ count($tool['items']) }} questions{{ ! empty($tool['reflection']) ? ' · optional “in your own words”' : '' }}</p>
                        @if ($last)
                            <a href="{{ route('patient.screening.show', $last) }}" class="mt-2 inline-block text-xs text-slate-500 hover:text-brand-700">Last time: {{ $last->band_label }} · {{ $last->created_at->diffForHumans() }}</a>
                        @endif
                    </div>
                    <a href="{{ route('patient.screening.create', $key) }}" class="btn-primary shrink-0">{{ $last ? 'Check in again' : 'Start' }} <x-icon name="arrow-right" class="size-4" /></a>
                </div>
            @endforeach
        </div>

        <div class="grid gap-4 sm:grid-cols-3">
            @foreach ([['clock', 'A few minutes', 'Answer simple questions about the last two weeks.'], ['sparkles', 'Your summary', 'See what’s going well, what needs care, and practical ideas.'], ['shield-check', 'Private', 'Only you see it, unless you choose to share it with your clinician.']] as [$icon, $title, $text])
                <div class="rounded-2xl border border-slate-200 bg-white p-5">
                    <x-icon :name="$icon" class="size-5 text-brand-600" />
                    <p class="mt-2 font-medium text-slate-900">{{ $title }}</p>
                    <p class="mt-1 text-sm text-slate-600">{{ $text }}</p>
                </div>
            @endforeach
        </div>

        @include('patient.screening.history', ['history' => $history, 'emptyText' => 'No check-ins yet. Your summaries will appear here.'])

        @if ($otherTabHasTools)
            <a href="{{ route('patient.screening.index') }}" class="card flex items-center justify-between gap-4 p-5 text-sm hover:border-brand-300">
                <span><span class="font-medium text-slate-900">Looking for a specific check?</span> <span class="text-slate-500">Try the mood, anxiety and wellbeing screening tools.</span></span>
                <span class="flex items-center gap-1 font-semibold text-brand-700">Screening <x-icon name="arrow-right" class="size-4" /></span>
            </a>
        @endif

        <p class="text-xs text-slate-500">{{ config('psychoafia.screening.disclaimer') }}</p>
    </div>
@endsection
