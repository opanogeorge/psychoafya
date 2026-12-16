@extends('layouts.app')

@section('title', $type ? $types[$type][0] : 'Our specialists')
@section('description', 'Meet the psychiatrists and clinical psychologists at '.config('psychoafia.name').'.')

@section('content')
    @include('partials.page-header', [
        'eyebrow' => 'Our specialists',
        'title' => $type ? 'Our '.strtolower($types[$type][0]) : 'Experienced, caring clinicians',
        'intro' => $type ? $types[$type][2] : 'Our psychiatrists and psychologists work together to give you joined-up, evidence-based care.',
    ])

    <section class="py-12 lg:py-14">
        <div class="container-site">
            <nav class="mb-8 flex flex-wrap gap-2 text-sm" aria-label="Specialists">
                @foreach (['' => 'All specialists'] + collect($types)->map(fn ($t) => $t[0])->all() as $k => $l)
                    <a href="{{ route('team.index', $k ? ['type' => $k] : []) }}" class="rounded-full px-4 py-2 font-medium ring-1 ring-inset {{ (string) $type === (string) $k ? 'bg-brand-700 text-white ring-brand-700' : 'bg-white text-slate-700 ring-slate-200 hover:bg-brand-50' }}">{{ $l }}</a>
                @endforeach
            </nav>
            @if ($doctors->isEmpty())
                <p class="text-slate-600">{{ $type ? 'No '.strtolower($types[$type][0]).' are listed yet.' : 'Team profiles will appear here soon.' }}</p>
            @else
                <div class="grid gap-6 sm:grid-cols-2 lg:grid-cols-3 xl:grid-cols-4">
                    @foreach ($doctors as $doctor)
                        @include('team.partials.card', ['doctor' => $doctor])
                    @endforeach
                </div>
            @endif

            <div class="mt-10 rounded-2xl border border-slate-200 bg-white p-7 text-center sm:p-10">
                <h2 class="text-2xl font-medium">Are you a psychiatrist, psychologist or counsellor?</h2>
                <p class="mx-auto mt-2 max-w-xl text-slate-600">We’re always glad to hear from registered clinicians who share our approach.</p>
                <a href="{{ route('register.doctor') }}" class="btn-secondary mt-6">Join as a clinician</a>
            </div>
        </div>
    </section>
@endsection
