@extends('layouts.app')

@section('title', 'Our team')
@section('description', 'Meet the psychiatrists and clinical psychologists at '.config('psychoafia.name').'.')

@section('content')
    @include('partials.page-header', [
        'eyebrow' => 'Our team',
        'title' => 'Experienced, caring clinicians',
        'intro' => 'Our psychiatrists and psychologists work together to give you joined-up, evidence-based care.',
    ])

    <section class="py-20">
        <div class="container-site">
            @if ($doctors->isEmpty())
                <p class="text-slate-600">Team profiles will appear here soon.</p>
            @else
                <div class="grid gap-6 sm:grid-cols-2 lg:grid-cols-3 xl:grid-cols-4">
                    @foreach ($doctors as $doctor)
                        @include('team.partials.card', ['doctor' => $doctor])
                    @endforeach
                </div>
            @endif

            <div class="mt-16 rounded-2xl border border-slate-200 bg-white p-7 text-center sm:p-10">
                <h2 class="text-2xl font-medium">Are you a psychiatrist, psychologist or counsellor?</h2>
                <p class="mx-auto mt-2 max-w-xl text-slate-600">We’re always glad to hear from registered clinicians who share our approach.</p>
                <a href="{{ route('register.doctor') }}" class="btn-secondary mt-6">Join as a clinician</a>
            </div>
        </div>
    </section>
@endsection
