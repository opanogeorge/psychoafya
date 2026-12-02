@extends('layouts.portal')

@section('title', 'My appointments')

@section('content')
    <div class="mb-5 flex flex-wrap gap-2">
        @php $filters = ['' => 'All', 'today' => 'Today', 'upcoming' => 'Upcoming']; @endphp
        @foreach ($filters as $key => $label)
            <a href="{{ route('doctor.appointments.index', $key ? ['when' => $key] : []) }}"
               @class(['rounded-full px-4 py-1.5 text-sm font-medium', 'bg-brand-700 text-white' => request('when', '') === $key && ! request('status'), 'bg-white text-slate-600 ring-1 ring-slate-200 hover:bg-slate-50' => ! (request('when', '') === $key && ! request('status'))])>{{ $label }}</a>
        @endforeach
        @foreach (\App\Models\Appointment::STATUSES as $key => $label)
            <a href="{{ route('doctor.appointments.index', ['status' => $key]) }}"
               @class(['rounded-full px-4 py-1.5 text-sm font-medium', 'bg-brand-700 text-white' => request('status') === $key, 'bg-white text-slate-600 ring-1 ring-slate-200 hover:bg-slate-50' => request('status') !== $key])>{{ $label }}</a>
        @endforeach
    </div>

    <form method="GET" class="card mb-5 flex gap-3 p-4">
        <input type="hidden" name="status" value="{{ request('status') }}">
        <input type="hidden" name="when" value="{{ request('when') }}">
        <div class="relative flex-1">
            <x-icon name="search" class="pointer-events-none absolute left-3.5 top-1/2 size-4 -translate-y-1/2 text-slate-400" />
            <input name="q" value="{{ request('q') }}" placeholder="Search patient name, phone or reference" class="input pl-10">
        </div>
        <button class="btn-primary">Search</button>
    </form>

    <div class="card overflow-hidden">
        <div class="overflow-x-auto">
            <table class="min-w-full divide-y divide-slate-200 text-sm">
                <thead class="bg-slate-50 text-left text-xs font-semibold uppercase tracking-wider text-slate-500">
                    <tr>
                        <th class="px-5 py-3">When</th>
                        <th class="px-5 py-3">Patient</th>
                        <th class="px-5 py-3">Service</th>
                        <th class="px-5 py-3">Status</th>
                        <th class="px-5 py-3"></th>
                    </tr>
                </thead>
                <tbody class="divide-y divide-slate-100 bg-white">
                    @forelse ($appointments as $a)
                        <tr class="hover:bg-slate-50">
                            <td class="whitespace-nowrap px-5 py-4">
                                @if ($a->confirmed_for)
                                    <span class="font-medium text-slate-900">{{ $a->confirmed_for->format('D j M') }}</span><br>
                                    <span class="text-slate-500">{{ $a->confirmed_for->format('g:i a') }}</span>
                                @else
                                    <span class="text-slate-700">{{ $a->preferred_date->format('D j M') }}</span><br>
                                    <span class="text-xs text-amber-700">Requested · {{ $a->session_name }}</span>
                                @endif
                            </td>
                            <td class="px-5 py-4">
                                <p class="font-medium text-slate-900">{{ $a->full_name }} <x-express-badge :appointment="$a" /> <x-triage-badge :appointment="$a" /></p>
                                <p class="text-slate-500">{{ $a->phone }}</p>
                            </td>
                            <td class="px-5 py-4">
                                <p class="text-slate-700">{{ $a->service?->name ?? 'Consultation' }}</p>
                                <p class="text-xs text-slate-500">{{ $a->mode === 'telepsychiatry' ? 'Video' : 'In person' }}{{ $a->is_first_visit ? ' · New patient' : '' }}</p>
                            </td>
                            <td class="px-5 py-4"><x-status-pill :appointment="$a" /></td>
                            <td class="px-5 py-4 text-right"><a href="{{ route('doctor.appointments.show', $a) }}" class="font-medium text-brand-700 hover:underline">Open</a></td>
                        </tr>
                    @empty
                        <tr><td colspan="5" class="px-5 py-14 text-center text-slate-500">No appointments found.</td></tr>
                    @endforelse
                </tbody>
            </table>
        </div>
    </div>

    <div class="mt-5">{{ $appointments->links() }}</div>
@endsection
