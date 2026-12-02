@extends('layouts.portal')

@section('title', 'Clerking forms')
@section('subtitle', 'Preview each form exactly as doctors see it, or print a blank copy')

@section('content')
    @php $CF = \App\Support\ClerkingForms::class; @endphp
    <div class="max-w-5xl space-y-6">
        <div class="grid gap-4 sm:grid-cols-2">
            @foreach ($CF::TYPES as $type => $name)
                @php
                    [$short, $pill, $chip] = $CF::STYLE[$type];
                    $services = $usage[$type];
                    $isAdultDefault = $type === $CF::adultDefault();
                @endphp
                <article class="card card-hover flex flex-col p-6">
                    <div class="flex items-start justify-between gap-3">
                        <span class="grid size-11 place-items-center rounded-xl {{ $chip }}"><x-icon name="clipboard-check" class="size-5" /></span>
                        <span class="pill {{ $pill }}">{{ $short }}</span>
                    </div>
                    <h2 class="mt-4 font-sans text-base font-semibold text-slate-900">{{ $name }}</h2>
                    <p class="mt-1 text-sm text-slate-500">{{ $counts[$type]['sections'] }} sections · {{ $counts[$type]['fields'] }} fields · used in {{ number_format($counts[$type]['used']) }} {{ \Illuminate\Support\Str::plural('record', $counts[$type]['used']) }}</p>

                    <div class="mt-4 flex-1 text-sm">
                        <p class="text-xs font-semibold uppercase tracking-wide text-slate-400">Used for</p>
                        <ul class="mt-1.5 space-y-1 text-slate-700">
                            @if ($type === 'child')
                                <li>• Patients aged {{ $CF::childMaxAge() }} and under, on services set to <em>Automatic</em>{{ $auto->isNotEmpty() ? ' ('.$auto->count().' '.\Illuminate\Support\Str::plural('service', $auto->count()).')' : '' }}</li>
                            @elseif ($isAdultDefault)
                                <li>• Adults on services set to <em>Automatic</em>{{ $auto->isNotEmpty() ? ' ('.$auto->count().' '.\Illuminate\Support\Str::plural('service', $auto->count()).')' : '' }}</li>
                            @endif
                            @foreach ($services as $svc)
                                <li>• {{ $svc->name }}{{ $svc->is_active ? '' : ' (inactive)' }}</li>
                            @endforeach
                            @if ($services->isEmpty() && $type !== 'child' && ! $isAdultDefault)
                                <li class="text-slate-400">Not assigned to a service – doctors can still choose it on a draft.</li>
                            @endif
                        </ul>
                    </div>

                    <div class="mt-5 flex flex-wrap gap-2 border-t border-slate-100 pt-4">
                        <a href="{{ route($routePrefix.'.forms.show', $type) }}" class="btn-primary btn-sm"><x-icon name="file-text" class="size-4" /> Preview</a>
                        <a href="{{ route($routePrefix.'.forms.show', [$type, 'print' => 1]) }}" target="_blank" class="btn-secondary btn-sm"><x-icon name="printer" class="size-4" /> Print blank</a>
                    </div>
                </article>
            @endforeach
        </div>

        @if ($routePrefix === 'admin')
            <p class="text-sm text-slate-500">
                Choose which form each service uses under <a href="{{ route('admin.services.index') }}" class="font-medium text-brand-700 hover:underline">Services</a>,
                and the default for adults under <a href="{{ route('admin.settings.edit', 'booking') }}" class="font-medium text-brand-700 hover:underline">Booking &amp; accounts → Clinical forms</a>.
            </p>
        @endif
    </div>
@endsection
