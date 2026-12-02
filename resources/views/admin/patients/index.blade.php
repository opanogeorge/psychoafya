@extends('layouts.portal')

@section('title', 'Patients')

@section('content')
    <form method="GET" class="card mb-5 grid gap-3 p-4 sm:grid-cols-[1fr_auto_auto]">
        <div class="relative">
            <x-icon name="search" class="pointer-events-none absolute left-3.5 top-1/2 size-4 -translate-y-1/2 text-slate-400" />
            <input name="q" value="{{ request('q') }}" placeholder="Search name, email or phone" class="input pl-10">
        </div>
        <select name="status" class="input">
            <option value="">All</option>
            <option value="active" @selected(request('status') === 'active')>Active</option>
            <option value="suspended" @selected(request('status') === 'suspended')>Suspended</option>
        </select>
        <button class="btn-primary">Filter</button>
    </form>

    <div class="card overflow-hidden">
        <div class="overflow-x-auto">
            <table class="min-w-full divide-y divide-slate-200 text-sm">
                <thead class="bg-slate-50 text-left text-xs font-semibold uppercase tracking-wider text-slate-500">
                    <tr>
                        <th class="px-5 py-3">Patient</th>
                        <th class="px-5 py-3">Phone</th>
                        <th class="px-5 py-3">Age / gender</th>
                        <th class="px-5 py-3">Appointments</th>
                        <th class="px-5 py-3">Joined</th>
                        <th class="px-5 py-3"></th>
                    </tr>
                </thead>
                <tbody class="divide-y divide-slate-100 bg-white">
                    @forelse ($patients as $patient)
                        <tr class="hover:bg-slate-50">
                            <td class="px-5 py-4">
                                <div class="flex items-center gap-3">
                                    <x-avatar :user="$patient" size="size-9" text="text-xs" />
                                    <div>
                                        <p class="font-medium text-slate-900">{{ $patient->name }}
                                            @if ($patient->status === 'suspended') <span class="ml-1 rounded-full bg-rose-50 px-2 py-0.5 text-xs text-rose-700">Suspended</span> @endif
                                        </p>
                                        <p class="text-slate-500">{{ $patient->email }}
                                            @unless ($patient->email_verified_at)
                                                <span class="ml-1 rounded bg-amber-50 px-1.5 py-0.5 text-[10px] font-medium text-amber-700">not activated</span>
                                            @endunless
                                        </p>
                                    </div>
                                </div>
                            </td>
                            <td class="px-5 py-4 text-slate-600">{{ $patient->phone ?: '—' }}</td>
                            <td class="px-5 py-4 text-slate-600">{{ $patient->patientProfile?->age ?? '—' }} {{ $patient->patientProfile?->gender ? '· '.$patient->patientProfile->gender : '' }}</td>
                            <td class="px-5 py-4 text-slate-600">{{ $patient->appointments_count }}</td>
                            <td class="px-5 py-4 text-slate-600">{{ $patient->created_at->format('j M Y') }}</td>
                            <td class="px-5 py-4 text-right"><a href="{{ route('admin.patients.show', $patient) }}" class="font-medium text-brand-700 hover:underline">View</a></td>
                        </tr>
                    @empty
                        <tr><td colspan="6" class="px-5 py-14 text-center text-slate-500">No patient accounts yet.</td></tr>
                    @endforelse
                </tbody>
            </table>
        </div>
    </div>

    <div class="mt-5">{{ $patients->links() }}</div>
@endsection
