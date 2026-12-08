@extends('layouts.portal')

@section('title', 'Clerking forms')
@section('subtitle', 'Preview, print, create and edit the forms doctors use to clerk patients')

@section('content')
    @php
        $CF = \App\Support\ClerkingForms::class;
        $canManage = $routePrefix === 'admin' && auth()->user()->can('forms.manage');
        $rows = $CF::rows();
    @endphp
    <div class="max-w-5xl space-y-6">
        @if ($canManage)
            <div class="flex flex-wrap items-center justify-between gap-3 rounded-2xl border border-brand-100 bg-brand-50/60 px-5 py-4">
                <div>
                    <p class="font-semibold text-slate-900">Form builder</p>
                    <p class="text-sm text-slate-600">Build a new form from scratch, or duplicate any form below and change it. Built-in forms can be hidden but never deleted.</p>
                </div>
                <a href="{{ route('admin.forms.create') }}" class="btn-primary"><x-icon name="plus" class="size-4" /> New form</a>
            </div>
        @endif

        <div class="grid gap-4 sm:grid-cols-2">
            @foreach ($CF::types() as $type => $name)
                @php
                    [$short, $pill, $chip] = $CF::style($type);
                    $services = $usage[$type];
                    $isAdultDefault = $type === $CF::adultDefault();
                    $row = $rows[$type] ?? null;
                    $isSystem = $CF::isSystem($type);
                    $isActive = $row?->is_active ?? true;
                @endphp
                @continue(! $isActive && ! $canManage)
                <article class="card card-hover flex flex-col p-6 {{ $isActive ? '' : 'opacity-75' }}">
                    <div class="flex items-start justify-between gap-3">
                        <span class="grid size-11 place-items-center rounded-xl {{ $chip }}"><x-icon name="clipboard-check" class="size-5" /></span>
                        <div class="flex flex-wrap justify-end gap-1.5">
                            @if (! $isActive)<span class="pill bg-slate-100 text-slate-600 ring-slate-500/20">Hidden</span>@endif
                            @if ($canManage)
                                <span class="pill {{ $isSystem ? 'bg-slate-100 text-slate-600 ring-slate-500/20' : 'bg-emerald-50 text-emerald-700 ring-emerald-600/20' }}">{{ $isSystem ? 'Built-in' : 'Custom' }}</span>
                            @endif
                            <span class="pill {{ $pill }}">{{ $short }}</span>
                        </div>
                    </div>
                    <h2 class="mt-4 font-sans text-base font-semibold text-slate-900">{{ $name }}</h2>
                    @if ($row?->description)<p class="mt-1 text-sm text-slate-600">{{ $row->description }}</p>@endif
                    <p class="mt-1 text-sm text-slate-500">{{ $counts[$type]['sections'] }} sections · {{ $counts[$type]['fields'] }} fields · used in {{ number_format($counts[$type]['used']) }} {{ \Illuminate\Support\Str::plural('record', $counts[$type]['used']) }}</p>

                    <div class="mt-4 flex-1 text-sm">
                        <p class="text-xs font-semibold uppercase tracking-wide text-slate-400">Used for</p>
                        <ul class="mt-1.5 space-y-1 text-slate-700">
                            @if ($type === $CF::childDefault())
                                <li>• Patients aged {{ $CF::childMaxAge() }} and under, on services set to <em>Automatic</em>{{ $auto->isNotEmpty() ? ' ('.$auto->count().' '.\Illuminate\Support\Str::plural('service', $auto->count()).')' : '' }}</li>
                            @elseif ($isAdultDefault)
                                <li>• Adults on services set to <em>Automatic</em>{{ $auto->isNotEmpty() ? ' ('.$auto->count().' '.\Illuminate\Support\Str::plural('service', $auto->count()).')' : '' }}</li>
                            @endif
                            @foreach ($services as $svc)
                                <li>• {{ $svc->name }}{{ $svc->clerking_form === $type ? ' (default)' : '' }}{{ $svc->is_active ? '' : ' (inactive)' }}</li>
                            @endforeach
                            @if ($services->isEmpty() && $type !== $CF::childDefault() && ! $isAdultDefault)
                                <li class="text-slate-400">Not assigned to a service – doctors can still choose it on a draft.</li>
                            @endif
                        </ul>
                    </div>

                    <div class="mt-5 flex flex-wrap gap-2 border-t border-slate-100 pt-4">
                        <a href="{{ route($routePrefix.'.forms.show', $type) }}" class="btn-primary btn-sm"><x-icon name="file-text" class="size-4" /> Preview</a>
                        <a href="{{ route($routePrefix.'.forms.show', [$type, 'print' => 1]) }}" target="_blank" class="btn-secondary btn-sm"><x-icon name="printer" class="size-4" /> Print blank</a>
                        @if ($canManage)
                            @unless ($isSystem)
                                <a href="{{ route('admin.forms.edit', $type) }}" class="btn-secondary btn-sm"><x-icon name="pencil" class="size-4" /> Edit</a>
                            @endunless
                            <form method="POST" action="{{ route('admin.forms.duplicate', $type) }}">
                                @csrf
                                <button class="btn-ghost btn-sm" title="Copy this form into a new custom form you can edit">Duplicate</button>
                            </form>
                            @if ($row)
                                <form method="POST" action="{{ route('admin.forms.toggle', $type) }}">
                                    @csrf @method('PATCH')
                                    <button class="btn-ghost btn-sm">{{ $isActive ? 'Hide' : 'Show' }}</button>
                                </form>
                            @endif
                            @if ($isSystem)
                                <span class="ml-auto self-center text-xs text-slate-400" title="Built-in forms can be hidden or duplicated, but not edited or deleted">Built-in – can’t be deleted</span>
                            @else
                                <form method="POST" action="{{ route('admin.forms.destroy', $type) }}" class="ml-auto" data-confirm="Delete “{{ $name }}”? If patient records already use it, it will be hidden instead so those records still open.">
                                    @csrf @method('DELETE')
                                    <button class="btn-ghost btn-sm text-rose-600 hover:bg-rose-50">Delete</button>
                                </form>
                            @endif
                        @endif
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
