@extends('layouts.portal')

@section('title', $tool['name'])

@section('actions')
    <a href="{{ route(\App\Support\ScreeningTools::sectionRoute($key)) }}" class="btn-secondary btn-sm">&larr; Back</a>
@endsection

@section('content')
    <form method="POST" action="{{ route('patient.screening.store', $key) }}" class="max-w-3xl space-y-6" data-screening-form>
        @csrf

        <div class="card p-6 sm:p-8">
            <p class="text-sm font-medium text-brand-700">{{ $tool['short'] }}</p>
            <h2 class="mt-1 text-2xl font-medium">{{ $tool['stem'] }}</h2>
            <p class="mt-2 text-sm text-slate-500">There are no right or wrong answers. Choose what fits best for the <strong>last two weeks</strong>.</p>
            <div class="mt-5 h-2 overflow-hidden rounded-full bg-slate-100"><div class="h-full w-0 rounded-full bg-brand-500 transition-all" data-progress></div></div>
            <p class="mt-1.5 text-right text-xs text-slate-500"><span data-answered>0</span> of {{ count($tool['items']) }} answered</p>
            @error('answers') <p class="field-error">{{ $message }}</p> @enderror
            @error('answers.*') <p class="field-error">{{ $message }}</p> @enderror
        </div>

        @foreach ($tool['items'] as $i => $question)
            <fieldset class="card p-6" data-question>
                <legend class="sr-only">Question {{ $i + 1 }}</legend>
                <p class="font-medium text-slate-900"><span class="mr-2 text-brand-600">{{ $i + 1 }}.</span>{{ $question }}</p>
                <div class="mt-4 grid gap-2 sm:grid-cols-2 {{ count($tool['options']) > 4 ? 'lg:grid-cols-3' : 'lg:grid-cols-4' }}">
                    @foreach ($tool['options'] as $value => $label)
                        <label class="flex cursor-pointer items-center gap-3 rounded-xl border border-slate-200 bg-white px-3.5 py-3 text-sm text-slate-700 transition hover:border-brand-300 has-[:checked]:border-brand-600 has-[:checked]:bg-brand-50 has-[:checked]:font-medium has-[:checked]:text-brand-900">
                            <input type="radio" name="answers[{{ $i }}]" value="{{ $value }}" class="accent-brand-700" required @checked((string) old("answers.$i") === (string) $value)>
                            {{ $label }}
                        </label>
                    @endforeach
                </div>
            </fieldset>
        @endforeach

        @if (! empty($tool['reflection']))
            <div class="card p-6">
                <label for="reflection" class="font-medium text-slate-900">Anything else you’d like to share about how you’ve been feeling? <span class="font-normal text-slate-400">(optional)</span></label>
                <p class="mt-1 text-sm text-slate-500">In your own words, for example what has been on your mind, or what you’d like to feel better about.</p>
                <textarea id="reflection" name="reflection" rows="4" maxlength="1500" class="input mt-3">{{ old('reflection') }}</textarea>
            </div>
        @endif

        <div class="card space-y-4 p-6">
            @if ($aiAvailable)
                <label class="flex items-start gap-3 rounded-xl border border-violet-200 bg-violet-50/60 p-4 text-sm text-slate-700">
                    <input type="checkbox" name="use_ai" value="1" class="mt-0.5 size-4 accent-violet-700" @checked(old('use_ai', true))>
                    <span>
                        <span class="flex items-center gap-1.5 font-medium text-violet-900"><x-icon name="sparkles" class="size-4" /> Write my summary with AI</span>
                        <span class="mt-0.5 block text-xs text-slate-600">Your answers{{ ! empty($tool['reflection']) ? ' and anything you wrote above' : '' }} (not your name or contact details) are sent securely to an AI service to write a personal summary. Untick to get the standard summary instead.</span>
                    </span>
                </label>
            @endif
            <button class="btn-primary w-full py-3.5 text-base" data-loading-text="Preparing your summary…">See my summary</button>
            <p class="text-center text-xs text-slate-500">{{ config('psychoafia.screening.disclaimer') }}</p>
        </div>
    </form>
@endsection
