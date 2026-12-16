@extends('layouts.app')

@section('title', 'Free mental health screening')
@section('description', 'Free, confidential self-screening for mood, anxiety and wellbeing. No account needed.')

@section('content')
    @include('partials.page-header', [
        'eyebrow' => 'Free screening',
        'title' => 'Check in with yourself – free',
        'intro' => 'Short, confidential questionnaires used by clinicians worldwide. No account needed, and your answers are not saved.',
    ])

    <section class="py-10 lg:py-12">
        <div class="container-site">
            @include('screening.cards', ['tools' => $tools])
            <p class="mx-auto mt-8 max-w-2xl text-center text-xs text-slate-500">{{ config('psychoafia.screening.disclaimer') }}</p>
        </div>
    </section>
@endsection
