@extends('layouts.portal')

@section('title', 'Search')
@section('subtitle', $term !== '' ? 'Results for “'.$term.'”' : 'Find a patient or an appointment')

@section('content')
    <div class="mx-auto max-w-5xl space-y-6">
        @if (mb_strlen($term) < 2)
            <div class="card p-10 text-center text-slate-500">Type at least two letters of a name, phone number, email or booking reference in the search box at the top.</div>
        @else
            @can('patients.view')
                <section class="card overflow-hidden">
                    <div class="flex items-center justify-between border-b border-slate-100 px-6 py-4">
                        <h2 class="font-sans text-base font-semibold text-slate-900">Patients <span class="text-slate-400">· {{ $patients->count() }}</span></h2>
                        <a href="{{ route('admin.patients.index', ['q' => $term]) }}" class="text-sm font-semibold text-brand-700 hover:underline">See all matches</a>
                    </div>
                    <ul class="divide-y divide-slate-100">
                        @forelse ($patients as $p)
                            <li>
                                <a href="{{ route('admin.patients.show', $p) }}" class="flex items-center gap-4 px-6 py-3.5 hover:bg-slate-50">
                                    <x-avatar :user="$p" size="size-9" text="text-xs" />
                                    <span class="min-w-0 flex-1">
                                        <span class="block truncate font-medium text-slate-900">{{ $p->name }}</span>
                                        <span class="block truncate text-sm text-slate-500">{{ collect([$p->phone, $p->email])->filter()->implode(' · ') }}</span>
                                    </span>
                                    <x-icon name="chevron-right" class="size-4 text-slate-400" />
                                </a>
                            </li>
                        @empty
                            <li class="px-6 py-8 text-center text-sm text-slate-500">No patient matches.</li>
                        @endforelse
                    </ul>
                </section>
            @endcan

            @can('appointments.view')
                <section class="card overflow-hidden">
                    <div class="flex items-center justify-between border-b border-slate-100 px-6 py-4">
                        <h2 class="font-sans text-base font-semibold text-slate-900">Appointments <span class="text-slate-400">· {{ $appointments->count() }}</span></h2>
                        <a href="{{ route('admin.appointments.index', ['q' => $term]) }}" class="text-sm font-semibold text-brand-700 hover:underline">See all matches</a>
                    </div>
                    <ul class="divide-y divide-slate-100">
                        @forelse ($appointments as $a)
                            <li>
                                <a href="{{ route('admin.appointments.show', $a) }}" class="flex items-center justify-between gap-4 px-6 py-3.5 hover:bg-slate-50">
                                    <span class="min-w-0">
                                        <span class="block truncate font-medium text-slate-900">{{ $a->full_name }} <span class="font-normal text-slate-400">· {{ $a->reference }}</span></span>
                                        <span class="block truncate text-sm text-slate-500">{{ $a->service?->name ?? 'General' }} · {{ $a->doctor?->display_name ?? 'Unassigned' }}</span>
                                    </span>
                                    <span class="shrink-0 text-right text-sm">
                                        <span class="block font-medium text-slate-700">{{ ($a->confirmed_for ?? $a->preferred_date)?->format('D j M Y') }}</span>
                                        <span class="block text-slate-500">{{ $a->status_label }}</span>
                                    </span>
                                </a>
                            </li>
                        @empty
                            <li class="px-6 py-8 text-center text-sm text-slate-500">No appointment matches.</li>
                        @endforelse
                    </ul>
                </section>
            @endcan
        @endif
    </div>
@endsection
