@extends('layouts.portal')

@section('title', $patient->name)

@section('actions')
    <a href="{{ route('admin.patients.index') }}" class="btn-secondary btn-sm">&larr; Patients</a>
@endsection

@section('content')
    @php $pp = $patient->patientProfile; @endphp
    <div class="grid gap-6 xl:grid-cols-[1fr_1.6fr]">
        <div class="space-y-6">
            <section class="card p-6">
                <div class="flex items-center gap-4">
                    <x-avatar :user="$patient" size="size-16" text="text-lg" />
                    <div>
                        <h2 class="text-xl font-medium">{{ $patient->name }}</h2>
                        <p class="text-sm text-slate-500">Patient since {{ $patient->created_at->format('M Y') }}</p>
                    </div>
                </div>
                <dl class="mt-6 space-y-3 text-sm">
                    <div class="flex justify-between gap-4"><dt class="text-slate-500">Email</dt><dd class="text-right font-medium text-slate-900">{{ $patient->email }}</dd></div>
                    <div class="flex justify-between gap-4"><dt class="text-slate-500">Phone</dt><dd class="text-right font-medium text-slate-900">{{ $patient->phone ?: '—' }}</dd></div>
                    <div class="flex justify-between gap-4"><dt class="text-slate-500">Date of birth</dt><dd class="text-right font-medium text-slate-900">{{ $pp?->date_of_birth?->format('j M Y') ?? '—' }} {{ $pp?->age ? "({$pp->age})" : '' }}</dd></div>
                    <div class="flex justify-between gap-4"><dt class="text-slate-500">Gender</dt><dd class="text-right font-medium text-slate-900">{{ $pp?->gender ?: '—' }}</dd></div>
                    <div class="flex justify-between gap-4"><dt class="text-slate-500">Address</dt><dd class="text-right font-medium text-slate-900">{{ $pp?->address ?: '—' }}</dd></div>
                    <div class="flex justify-between gap-4"><dt class="text-slate-500">Insurance</dt><dd class="text-right font-medium text-slate-900">{{ $pp?->insurance_provider ?: '—' }}</dd></div>
                    <div class="flex justify-between gap-4"><dt class="text-slate-500">Emergency contact</dt>
                        <dd class="text-right font-medium text-slate-900">
                            @if ($pp?->emergency_contact_name)
                                {{ $pp->emergency_contact_name }}{{ $pp->emergency_contact_relationship ? ' ('.$pp->emergency_contact_relationship.')' : '' }}<br>{{ $pp->emergency_contact_phone }}
                            @else — @endif
                        </dd>
                    </div>
                </dl>
            </section>

            @include('admin.partials.email-status', ['account' => $patient, 'permission' => 'patients.manage'])

            @include('admin.audit.recent', ['filter' => ['patient_id' => $patient->id], 'where' => fn ($q) => $q->where('patient_id', $patient->id)->orWhere('patient_phone', \App\Services\Sms::normalize($patient->phone) ?? '__none__')])

            @can('patients.manage')
            <form method="POST" action="{{ route('admin.patients.status', $patient) }}" class="card p-6"
                  data-confirm="{{ $patient->status === 'active' ? 'Suspend this account? The patient will not be able to sign in.' : 'Re-activate this account?' }}">
                @csrf @method('PATCH')
                <h3 class="font-sans text-base font-semibold text-slate-900">Account access</h3>
                <p class="mt-1 text-sm text-slate-500">Currently <strong>{{ strtolower(\App\Models\User::STATUSES[$patient->status] ?? $patient->status) }}</strong>.</p>
                <input type="hidden" name="status" value="{{ $patient->status === 'active' ? 'suspended' : 'active' }}">
                <button @class(['btn-sm mt-4', 'btn-danger' => $patient->status === 'active', 'btn-primary' => $patient->status !== 'active'])>
                    {{ $patient->status === 'active' ? 'Suspend account' : 'Re-activate account' }}
                </button>
            </form>
            @endcan
        </div>

        <div class="space-y-6 self-start">
        @include('appointments.partials.shared-screenings', ['screenings' => $screenings])

        <section class="card">
            <div class="border-b border-slate-100 px-6 py-4">
                <h3 class="font-sans text-base font-semibold text-slate-900">Appointments ({{ $appointments->count() }})</h3>
            </div>
            <ul class="divide-y divide-slate-100">
                @forelse ($appointments as $a)
                    <li>
                        <a href="{{ route('admin.appointments.show', $a) }}" class="flex items-center justify-between gap-4 px-6 py-4 hover:bg-slate-50">
                            <span>
                                <span class="block font-medium text-slate-900">{{ $a->service?->name ?? 'Consultation' }}</span>
                                <span class="block text-sm text-slate-500">{{ ($a->confirmed_for ?? $a->preferred_date)->format('D j M Y') }} · {{ $a->doctor?->display_name ?? 'Unassigned' }}</span>
                            </span>
                            <x-status-pill :appointment="$a" />
                        </a>
                    </li>
                @empty
                    <li class="px-6 py-10 text-center text-sm text-slate-500">No appointments yet.</li>
                @endforelse
            </ul>
        </section>
        </div>
    </div>
@endsection
