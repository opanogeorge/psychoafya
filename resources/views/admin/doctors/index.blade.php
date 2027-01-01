@extends('layouts.portal')

@section('title', 'Doctors')

@section('actions')
    @can('doctors.manage')
        <a href="{{ route('admin.doctors.create') }}" class="btn-primary btn-sm"><x-icon name="plus" class="size-4" /> Add doctor</a>
    @endcan
@endsection

@section('content')
    <form method="GET" class="card mb-5 grid gap-3 p-4 sm:grid-cols-[1fr_auto_auto_auto]">
        <div class="relative">
            <x-icon name="search" class="pointer-events-none absolute left-3.5 top-1/2 size-4 -translate-y-1/2 text-slate-400" />
            <input name="q" value="{{ request('q') }}" placeholder="Search name or email" class="input pl-10">
        </div>
        <select name="status" class="input">
            <option value="">All statuses</option>
            @foreach (\App\Models\User::STATUSES as $key => $label)
                <option value="{{ $key }}" @selected(request('status') === $key)>{{ $label }}</option>
            @endforeach
        </select>
        @if (config('psychoafia.licenses.enabled'))
            <select name="license" class="input">
                <option value="">All licences</option>
                @foreach (['expired' => 'Expired', 'expiring' => 'Expiring soon', 'unverified' => 'Awaiting verification', 'missing' => 'No licence', 'rejected' => 'Rejected'] as $key => $label)
                    <option value="{{ $key }}" @selected(request('license') === $key)>{{ $label }}</option>
                @endforeach
            </select>
        @endif
        <button class="btn-primary">Filter</button>
    </form>

    <div class="card overflow-hidden">
        <div class="overflow-x-auto">
            <table class="min-w-full divide-y divide-slate-200 text-sm">
                <thead class="bg-slate-50 text-left text-xs font-semibold uppercase tracking-wider text-slate-500">
                    <tr>
                        <th class="px-5 py-3">Doctor</th>
                        <th class="px-5 py-3">Registration</th>
                        <th class="px-5 py-3">Services</th>
                        <th class="px-5 py-3">Upcoming</th>
                        <th class="px-5 py-3">Status</th>
                        <th class="px-5 py-3"></th>
                    </tr>
                </thead>
                <tbody class="divide-y divide-slate-100 bg-white">
                    @forelse ($doctors as $doctor)
                        <tr @class(['bg-amber-50/40' => $doctor->status === 'pending'])>
                            <td class="px-5 py-4">
                                <div class="flex items-center gap-3">
                                    <x-avatar :user="$doctor" />
                                    <div>
                                        <p class="font-medium text-slate-900">{{ $doctor->display_name }}</p>
                                        <p class="text-slate-500">{{ $doctor->doctorProfile?->specialty }}</p>
                                        <p class="text-xs text-slate-400">{{ $doctor->email }}
                                            @if ($doctor->email_verified_at)
                                                <span class="ml-1 text-brand-600" title="Email confirmed">✓</span>
                                            @else
                                                <span class="ml-1 rounded bg-amber-50 px-1.5 py-0.5 text-[10px] font-medium text-amber-700">email not confirmed</span>
                                            @endif
                                        </p>
                                    </div>
                                </div>
                            </td>
                            <td class="px-5 py-4 text-slate-600">
                                {{ $doctor->doctorProfile?->registration_number ?: '—' }}
                                <p class="text-xs text-slate-400">{{ $doctor->doctorProfile?->qualifications }}</p>
                                @if (config('psychoafia.licenses.enabled'))
                                    @php
                                        $lState = \App\Services\LicenseTracker::state($doctor);
                                        [$lLabel, $lClass] = \App\Services\LicenseTracker::pill($lState);
                                        $lRenewal = \App\Services\LicenseTracker::renewalPending($doctor);
                                    @endphp
                                    <a href="{{ route('admin.doctors.edit', $doctor) }}#licence" class="mt-1 inline-flex rounded-full px-2 py-0.5 text-[11px] font-medium ring-1 ring-inset {{ $lClass }}">{{ $lLabel }}{{ in_array($lState, ['valid', 'expiring', 'expired'], true) && $doctor->doctorProfile?->license_expires_on ? ' · '.$doctor->doctorProfile->license_expires_on->format('j M Y') : '' }}</a>
                                    @if ($gUntil = \App\Services\LicenseTracker::graceUntil($doctor))
                                        <span class="mt-1 inline-flex rounded-full bg-violet-50 px-2 py-0.5 text-[11px] font-medium text-violet-700 ring-1 ring-inset ring-violet-600/20">Allowed to work until {{ $gUntil->format('j M') }}</span>
                                    @endif
                                    @if ($lRenewal)<a href="{{ route('admin.doctors.edit', $doctor) }}#licence" class="mt-1 inline-flex rounded-full bg-sky-50 px-2 py-0.5 text-[11px] font-medium text-sky-700 ring-1 ring-inset ring-sky-600/20">Renewal to verify</a>@endif
                                @endif
                            </td>
                            <td class="max-w-56 px-5 py-4 text-xs text-slate-600">{{ $doctor->services->pluck('name')->implode(', ') ?: '—' }}</td>
                            <td class="px-5 py-4 text-slate-600">{{ $doctor->upcoming_count }}</td>
                            <td class="px-5 py-4">
                                <span @class([
                                    'inline-flex rounded-full px-2.5 py-1 text-xs font-medium ring-1 ring-inset',
                                    'bg-amber-50 text-amber-800 ring-amber-200' => $doctor->status === 'pending',
                                    'bg-brand-50 text-brand-800 ring-brand-200' => $doctor->status === 'active',
                                    'bg-rose-50 text-rose-700 ring-rose-200' => $doctor->status === 'suspended',
                                ])>{{ \App\Models\User::STATUSES[$doctor->status] ?? $doctor->status }}</span>
                                @if ($doctor->status === 'active')
                                    <p class="mt-1 text-xs text-slate-500">{{ $doctor->doctorProfile?->is_public ? 'On website' : 'Hidden from website' }}</p>
                                @endif
                            </td>
                            <td class="whitespace-nowrap px-5 py-4 text-right">
                                @if (config('psychoafia.licenses.enabled') && auth()->user()->can('doctors.approve') && \App\Services\LicenseTracker::latestUpload($doctor)?->status === 'unverified')
                                    <a href="{{ route('admin.doctors.edit', $doctor) }}#licence" class="btn-secondary btn-sm mr-1"><x-icon name="shield-check" class="size-4" /> Verify licence</a>
                                @endif
                                @if ($doctor->status === 'pending' && auth()->user()->can('doctors.approve'))
                                    <form method="POST" action="{{ route('admin.doctors.status', $doctor) }}" class="inline">
                                        @csrf @method('PATCH')
                                        <input type="hidden" name="status" value="active">
                                        <button class="btn-primary btn-sm"><x-icon name="check" class="size-4" /> Approve</button>
                                    </form>
                                @endif
                                @can('doctors.manage')
                                    <a href="{{ route('admin.doctors.edit', $doctor) }}" class="btn-ghost btn-sm"><x-icon name="pencil" class="size-4" /> Edit</a>
                                @endcan
                            </td>
                        </tr>
                    @empty
                        <tr><td colspan="6" class="px-5 py-14 text-center text-slate-500">No doctors yet. Clinicians can sign up at <a href="{{ route('register.doctor') }}" class="text-brand-700 underline" target="_blank">{{ route('register.doctor') }}</a>, or add one yourself.</td></tr>
                    @endforelse
                </tbody>
            </table>
        </div>
    </div>

    <div class="mt-5">{{ $doctors->links() }}</div>
@endsection
