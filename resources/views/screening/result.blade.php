@extends('layouts.app')

@section('title', 'Your '.$tool['short'].' result')

@section('content')
    @php
        $band = $r['band'];
        $tone = $band['tone'] ?? 'slate';
        $pct = $tool['max'] ? min(100, round($r['score'] / $tool['max'] * 100)) : 0;
        $better = $tool['higher_is_better'] ?? false;
    @endphp
    <section class="py-10 lg:py-12">
        <div class="container-site max-w-3xl space-y-5">
            <a href="{{ route('screening.public') }}" class="text-sm font-medium text-brand-700 hover:underline">&larr; All screenings</a>
            @if (session('status'))<p class="rounded-xl bg-emerald-50 px-4 py-3 text-sm text-emerald-800">{{ session('status') }}</p>@endif

            @if ($r['risk'])
                <section class="rounded-2xl border-2 border-rose-200 bg-rose-50 p-6 text-rose-950" role="alert">
                    <h2 class="flex items-center gap-2 font-sans text-lg font-semibold text-rose-950"><x-icon name="alert" class="size-5" /> Please reach out for support now</h2>
                    <p class="mt-2 text-sm leading-relaxed">Some of your answers suggest you may be having thoughts of harming yourself. You deserve support and you don’t have to face this alone. If you might act on these thoughts or you’re not safe right now, call one of these numbers or go to the nearest hospital emergency department.</p>
                    <div class="mt-4 grid gap-2 sm:grid-cols-3">
                        @foreach (config('psychoafia.crisis_lines') as $line)
                            <a href="tel:{{ $line['tel'] }}" class="rounded-xl bg-white px-4 py-3 text-center shadow-sm ring-1 ring-rose-200 hover:ring-rose-400">
                                <span class="block text-lg font-semibold">{{ $line['number'] }}</span>
                                <span class="block text-xs text-rose-800">{{ $line['name'] }} · {{ $line['note'] }}</span>
                            </a>
                        @endforeach
                    </div>
                </section>
            @endif

            <section class="card p-6 sm:p-8">
                <p class="text-sm text-slate-500">{{ $tool['short'] }}</p>
                <div class="mt-2 flex flex-wrap items-end justify-between gap-4">
                    <h1 class="text-3xl font-medium">{{ $band['label'] ?? 'Your result' }}</h1>
                    <p class="text-sm text-slate-500"><span class="text-2xl font-semibold text-slate-900">{{ $r['score'] }}</span> / {{ $tool['max'] }}</p>
                </div>
                <div class="mt-4 h-3 overflow-hidden rounded-full bg-slate-100"><div class="h-full rounded-full {{ \App\Support\ScreeningTools::toneClasses($tone)['bar'] }}" style="width: {{ max(3, $pct) }}%"></div></div>
                <p class="mt-1.5 text-xs text-slate-500">{{ $better ? 'Higher scores mean better wellbeing.' : 'Higher scores mean more symptoms.' }}</p>
                <div class="mt-5 space-y-3 leading-relaxed text-slate-700">
                    @foreach (preg_split('/\R{2,}/', $r['summary']) as $p)<p>{{ $p }}</p>@endforeach
                </div>
                <p class="mt-5 rounded-xl bg-slate-50 p-3 text-xs text-slate-500">This is a screening, not a diagnosis. Only a clinician can assess you properly. Your answers were not saved.</p>
            </section>

            <section class="card grid gap-5 p-6 sm:grid-cols-2 sm:p-8">
                <div>
                    <h2 class="text-xl font-medium">Talk to a professional</h2>
                    <p class="mt-1 text-sm text-slate-600">Book an assessment with one of our psychiatrists or psychologists – in person or by video.</p>
                    <div class="mt-4 flex flex-wrap gap-2">
                        <a href="{{ route('appointments.create') }}" class="btn-primary">Book an appointment</a>
                        @if (config('psychoafia.facilities.enabled', true))<a href="{{ route('clinics.index') }}" class="btn-secondary">Clinics near me</a>@endif
                    </div>
                    @if (Route::has('register') && ! auth()->check())
                        <p class="mt-4 text-xs text-slate-500"><a href="{{ route('register') }}" class="font-medium text-brand-700 underline">Create a free account</a> to save your results and see how you change over time.</p>
                    @endif
                </div>
                <div class="rounded-xl bg-brand-50/60 p-4">
                    @if (session('public_screening.callback'))
                        <p class="flex items-center gap-2 text-sm font-medium text-brand-900"><x-icon name="check" class="size-4" /> We’ll call you soon.</p>
                    @else
                        <h3 class="font-sans text-sm font-semibold text-slate-900">Prefer we call you?</h3>
                        <form method="POST" action="{{ route('screening.public.callback') }}" class="mt-3 space-y-2">
                            @csrf
                            <input name="name" value="{{ old('name') }}" required maxlength="120" class="input" placeholder="Your name" aria-label="Your name">
                            @error('name')<p class="field-error">{{ $message }}</p>@enderror
                            <input name="phone" value="{{ old('phone') }}" required maxlength="30" class="input" placeholder="Phone number" aria-label="Phone number">
                            @error('phone')<p class="field-error">{{ $message }}</p>@enderror
                            <button class="btn-primary w-full">Request a call back</button>
                            <p class="text-[11px] text-slate-500">We’ll share this result with our team so they can help.</p>
                        </form>
                    @endif
                </div>
            </section>
        </div>
    </section>
@endsection
