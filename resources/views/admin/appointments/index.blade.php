@extends('layouts.portal')

@section('title', 'Appointments')

@section('actions')
    @include('partials.triage-button')
@endsection

@section('content')
    {{-- Status tabs --}}
    <div class="mb-5 flex flex-wrap gap-2">
        <a href="{{ route('admin.appointments.index', request()->except('status', 'page')) }}"
           @class(['rounded-full px-4 py-1.5 text-sm font-medium', 'bg-brand-700 text-white' => ! request('status'), 'bg-white text-slate-600 ring-1 ring-slate-200 hover:bg-slate-50' => request('status')])>All</a>
        @foreach (\App\Models\Appointment::STATUSES as $key => $label)
            <a href="{{ route('admin.appointments.index', array_merge(request()->except('page'), ['status' => $key])) }}"
               @class(['rounded-full px-4 py-1.5 text-sm font-medium', 'bg-brand-700 text-white' => request('status') === $key, 'bg-white text-slate-600 ring-1 ring-slate-200 hover:bg-slate-50' => request('status') !== $key])>{{ $label }}</a>
        @endforeach
    </div>

    <form method="GET" class="card mb-5 grid gap-3 p-4 md:grid-cols-[1fr_auto_auto_auto_auto_auto]">
        <input type="hidden" name="status" value="{{ request('status') }}">
        <div class="relative">
            <x-icon name="search" class="pointer-events-none absolute left-3.5 top-1/2 size-4 -translate-y-1/2 text-slate-400" />
            <input name="q" value="{{ request('q') }}" placeholder="Search name, phone, email or reference" class="input pl-10">
        </div>
        <select name="service" class="input">
            <option value="">All services</option>
            @foreach ($services as $s)
                <option value="{{ $s->id }}" @selected(request('service') == $s->id)>{{ $s->name }}</option>
            @endforeach
        </select>
        <select name="mode" class="input">
            <option value="">Any type</option>
            @foreach (config('psychoafia.modes') as $key => $label)
                <option value="{{ $key }}" @selected(request('mode') === $key)>{{ $key === 'telepsychiatry' ? 'Video' : 'In person' }}</option>
            @endforeach
        </select>
        <select name="doctor" class="input">
            <option value="">Any clinician</option>
            <option value="none" @selected(request('doctor') === 'none')>Unassigned</option>
            @foreach ($doctors as $doc)
                <option value="{{ $doc->id }}" @selected(request('doctor') == $doc->id)>{{ $doc->display_name }}</option>
            @endforeach
        </select>
        @can('payments.view')
            <select name="payment" class="input">
                <option value="">Any payment</option>
                <option value="draft" @selected(request('payment') === 'draft')>Not submitted – awaiting payment</option>
                @foreach (\App\Models\Appointment::PAYMENT_STATUSES as $k => $l)
                    <option value="{{ $k }}" @selected(request('payment') === $k)>{{ $l }}</option>
                @endforeach
            </select>
        @endcan
        @if (config('psychoafia.express.enabled'))
            <label class="flex items-center gap-2 rounded-xl border border-slate-300 bg-white px-3 text-sm text-slate-700">
                <input type="checkbox" name="express" value="1" class="size-4 accent-amber-500" @checked(request()->boolean('express'))> <x-icon name="zap" class="size-4 text-amber-500" /> Express only
            </label>
        @endif
        <button class="btn-primary">Filter</button>
    </form>

    <div class="card overflow-hidden">
        <div class="overflow-x-auto">
            <table class="min-w-full divide-y divide-slate-200 text-sm">
                <thead class="bg-slate-50 text-left text-xs font-semibold uppercase tracking-wider text-slate-500">
                    <tr>
                        <th class="px-5 py-3">Reference</th>
                        <th class="px-5 py-3">Patient</th>
                        <th class="px-5 py-3">Service</th>
                        <th class="px-5 py-3">Preferred</th>
                        <th class="px-5 py-3">Clinician</th>
                        <th class="px-5 py-3">Confirmed for</th>
                        <th class="px-5 py-3">Status</th>
                        <th class="px-5 py-3"></th>
                    </tr>
                </thead>
                <tbody class="divide-y divide-slate-100 bg-white">
                    @forelse ($appointments as $a)
                        <tr @class(['hover:bg-slate-50', 'bg-amber-50/50' => $a->is_express && $a->status === 'pending'])>
                            <td class="whitespace-nowrap px-5 py-4 font-mono text-xs text-slate-600">{{ $a->reference }}</td>
                            <td class="px-5 py-4">
                                <p class="font-medium text-slate-900">{{ $a->full_name }} <x-express-badge :appointment="$a" /> <x-triage-badge :appointment="$a" /></p>
                                <p class="text-slate-500">{{ $a->phone }}</p>
                            </td>
                            <td class="px-5 py-4">
                                <p class="text-slate-700">{{ $a->service?->name ?? 'Not sure yet' }}</p>
                                <p class="text-xs text-slate-500">
                                    @if ($a->isRemote())
                                        <span class="font-medium text-sky-700">Video</span>@if ($a->status === 'confirmed' && ! $a->hasMeeting()) <span class="text-amber-700">· no link yet</span>@endif
                                    @else
                                        In person
                                    @endif
                                    {{ $a->is_first_visit ? ' · New patient' : '' }}
                                </p>
                            </td>
                            <td class="whitespace-nowrap px-5 py-4 text-slate-700">{{ $a->preferred_date->format('D j M Y') }}<br><span class="text-xs text-slate-500">{{ $a->session_name }}</span>@if ($a->overbooked)<span class="ml-1 rounded bg-amber-100 px-1.5 py-0.5 text-[10px] font-semibold uppercase text-amber-800">Overbooked</span>@endif</td>
                            <td class="px-5 py-4 text-slate-700">{!! $a->doctor ? e($a->doctor->display_name) : '<span class="text-amber-700">Unassigned</span>' !!}</td>
                            <td class="whitespace-nowrap px-5 py-4 text-slate-700">{{ $a->confirmed_for?->format('D j M, g:i a') ?? '—' }}</td>
                            <td class="px-5 py-4">
                                <x-status-pill :appointment="$a" />
                                @if ($a->amount_due !== null && $a->payment_status !== 'not_required')
                                    <span class="mt-1 block w-max rounded-full px-2 py-0.5 text-[11px] font-medium ring-1 ring-inset {{ $a->payment_classes }}">{{ $a->payment_label }}</span>
                                @endif
                            </td>
                            <td class="px-5 py-4 text-right"><a href="{{ route('admin.appointments.show', $a) }}" class="font-medium text-brand-700 hover:underline">Open</a></td>
                        </tr>
                    @empty
                        <tr><td colspan="8" class="px-5 py-14 text-center text-slate-500">No appointments match your filters.</td></tr>
                    @endforelse
                </tbody>
            </table>
        </div>
    </div>

    <div class="mt-5">{{ $appointments->links() }}</div>
@endsection
