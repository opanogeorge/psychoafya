@extends('layouts.app')

@section('title', $tool['short'].' – free screening')

@section('content')
    <section class="py-10 lg:py-12">
        <div class="container-site max-w-3xl">
            <a href="{{ route('screening.public') }}" class="text-sm font-medium text-brand-700 hover:underline">&larr; All screenings</a>
            <form method="POST" action="{{ route('screening.public.store', $key) }}" class="mt-4 space-y-5" data-screening-form>
                @csrf
                <div class="card p-6 sm:p-8">
                    <p class="text-sm font-medium text-brand-700">{{ $tool['short'] }} · free &amp; confidential</p>
                    <h1 class="mt-1 text-2xl font-medium sm:text-3xl">{{ $tool['stem'] }}</h1>
                    <p class="mt-2 text-sm text-slate-500">There are no right or wrong answers. Choose what fits best for the <strong>last two weeks</strong>. Your answers are not saved.</p>
                    <div class="mt-5 h-2 overflow-hidden rounded-full bg-slate-100"><div class="h-full w-0 rounded-full bg-brand-500 transition-all" data-progress></div></div>
                    <p class="mt-1.5 text-right text-xs text-slate-500"><span data-answered>0</span> of {{ count($tool['items']) }} answered</p>
                    @error('answers') <p class="field-error">{{ $message }}</p> @enderror
                    @error('answers.*') <p class="field-error">{{ $message }}</p> @enderror
                </div>

                @foreach ($tool['items'] as $i => $question)
                    <fieldset class="card p-5 sm:p-6" data-question>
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

                <div class="card space-y-3 p-6">
                    <button class="btn-primary w-full py-3.5 text-base" data-loading-text="Working out your result…">See my result</button>
                    <p class="text-center text-xs text-slate-500">{{ config('psychoafia.screening.disclaimer') }}</p>
                </div>
            </form>
        </div>
    </section>
@endsection
