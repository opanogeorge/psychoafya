@extends('layouts.portal')

@section('title', 'My patients')

@section('content')
    <div class="max-w-6xl space-y-5">
        <form method="GET" class="flex flex-wrap gap-2">
            <input name="q" value="{{ request('q') }}" class="input max-w-sm" placeholder="Name, phone or reference">
            <button class="btn-primary">Search</button>
            @if (request('q'))<a href="{{ route('doctor.patients.index') }}" class="btn-secondary">Clear</a>@endif
        </form>

        <section class="overflow-hidden rounded-2xl border border-slate-200 bg-white">
            <div class="overflow-x-auto">
                <table class="w-full text-left text-sm">
                    <thead class="bg-slate-50 text-xs uppercase tracking-wide text-slate-500">
                        <tr><th class="px-5 py-3 font-medium">Patient</th><th class="px-3 py-3 font-medium">Last visit</th><th class="px-3 py-3 font-medium">Visits</th><th class="px-3 py-3 font-medium">Notes</th><th class="px-5 py-3"></th></tr>
                    </thead>
                    <tbody class="divide-y divide-slate-100">
                        @forelse ($rows as $row)
                            @php $a = $latest[$row->last_id] ?? null; @endphp
                            @continue(! $a)
                            <tr>
                                <td class="px-5 py-3">
                                    <span class="font-semibold text-slate-900">{{ $a->full_name }}</span>
                                    <span class="block text-xs text-slate-500">{{ $a->phone }}{{ $a->ageLabel() ? ' · '.$a->ageLabel() : '' }}{{ $a->user_id ? ' · has account' : '' }}</span>
                                </td>
                                <td class="px-3 py-3 text-slate-700">{{ ($a->confirmed_for ?? $a->preferred_date)?->format('j M Y') }}<span class="block text-xs text-slate-500">{{ $a->service?->name }} · {{ $a->status_label }}</span></td>
                                <td class="px-3 py-3 text-slate-700">{{ $row->visits }}<span class="block text-xs text-slate-500">{{ $row->seen }} seen</span></td>
                                <td class="px-3 py-3">
                                    @if ($a->clinicalRecord)
                                        <span class="rounded-full px-2 py-0.5 text-xs font-medium {{ $a->clinicalRecord->isSigned() ? 'bg-emerald-50 text-emerald-700' : 'bg-violet-50 text-violet-700' }}">{{ $a->clinicalRecord->isSigned() ? 'Signed' : 'Draft' }}</span>
                                    @else
                                        <span class="text-xs text-slate-400">—</span>
                                    @endif
                                </td>
                                <td class="px-5 py-3 text-right"><a href="{{ route('doctor.appointments.show', $a) }}" class="font-medium text-brand-700 hover:underline">Open</a></td>
                            </tr>
                        @empty
                            <tr><td colspan="5" class="px-6 py-12 text-center text-slate-500">{{ request('q') ? 'No patients match.' : 'Patients you are booked with will appear here.' }}</td></tr>
                        @endforelse
                    </tbody>
                </table>
            </div>
        </section>
        {{ $rows->links() }}
    </div>
@endsection
