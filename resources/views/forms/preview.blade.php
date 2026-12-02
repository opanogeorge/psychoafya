@extends('layouts.portal')

@section('title', 'Preview: '.(\App\Support\ClerkingForms::types()[$type] ?? $type))
@section('subtitle', 'Example patient – nothing on this page is saved')

@section('actions')
    <a href="{{ route($routePrefix.'.forms.index') }}" class="btn-secondary btn-sm">&larr; All forms</a>
    <a href="{{ route($routePrefix.'.forms.show', [$type, 'print' => 1]) }}" target="_blank" class="btn-secondary btn-sm"><x-icon name="printer" class="size-4" /> Print blank</a>
    <button type="button" class="btn-primary btn-sm" data-preview-try><x-icon name="pencil" class="size-4" /> <span>Try filling it in</span></button>
@endsection

@section('content')
    @php
        // Same variables the real clerking page provides.
        $C = \App\Support\Clinical::class;
        $locked = false;
        $mse = [];
        $risk = [];
        $diagnoses = [];
        $triage = null;
        $pp = null;
        $outline = \App\Support\ClerkingForms::outline($type);
        [$short, $pill] = \App\Support\ClerkingForms::style($type);
    @endphp

    <div class="grid gap-6 xl:grid-cols-[220px_minmax(0,1fr)]">
        {{-- Section index --}}
        <aside class="hidden xl:block">
            <nav class="sticky top-24 space-y-1 text-sm">
                <p class="mb-2 px-2 text-xs font-semibold uppercase tracking-wide text-slate-400">Sections</p>
                @foreach ($outline as $letter => $sec)
                    <a href="#sec-{{ \App\Support\ClerkingForms::definitions($type) ? $letter : ['A' => 'history', 'B' => 'mse', 'C' => 'risk', 'D' => 'exam', 'E' => 'formulation', 'F' => 'plan'][$letter] }}" class="flex gap-2 rounded-lg px-2 py-1.5 text-slate-600 hover:bg-white hover:text-brand-700">
                        <span class="w-4 shrink-0 font-semibold text-slate-400">{{ $letter }}</span><span class="truncate">{{ $sec[0] }}</span>
                    </a>
                @endforeach
            </nav>
        </aside>

        <div class="min-w-0 space-y-6">
            <section class="card flex flex-wrap items-center justify-between gap-4 p-5">
                <div>
                    <h2 class="text-xl font-medium">{{ $appointment->full_name }}</h2>
                    <p class="mt-1 text-sm text-slate-500">EXAMPLE · {{ $appointment->ageLabel() }} · {{ $appointment->sex() }} · {{ today()->format('D j M Y') }}</p>
                    <span class="pill mt-2 {{ $pill }}">{{ (\App\Support\ClerkingForms::types()[$type] ?? $type) }}</span>
                </div>
                <p class="max-w-sm rounded-xl bg-sky-50 px-4 py-3 text-sm text-sky-900" data-preview-note>This is read-only. Click <strong>Try filling it in</strong> to type and tick things – nothing is saved.</p>
            </section>

            <form onsubmit="return false" autocomplete="off">
                <fieldset disabled class="space-y-6" data-preview-fieldset>
                    <input type="hidden" name="form_type" value="{{ $type }}">
                    @if (\App\Support\ClerkingForms::definitions($type))
                        @include('doctor.clerking.form-sections')
                    @else
                        @include('doctor.clerking.adult-sections')
                        @include('doctor.clerking.diagnosis')
                        @include('doctor.clerking.plan')
                    @endif
                </fieldset>
            </form>
        </div>
    </div>
@endsection
