@extends('layouts.portal')

@section('title', $pharmacy->name)

@section('actions')
    <a href="{{ route('admin.pharmacies.index') }}" class="btn-secondary btn-sm">All pharmacies</a>
@endsection

@section('content')
    <div class="grid max-w-6xl gap-6 lg:grid-cols-[minmax(0,1fr)_340px]">
        <div class="space-y-5">
            <section class="card p-6">
                <div class="flex flex-wrap items-start justify-between gap-3">
                    <div>
                        <h2 class="text-xl font-semibold text-slate-900">{{ $pharmacy->name }}</h2>
                        <p class="text-sm text-slate-600">{{ $pharmacy->location }}{{ $pharmacy->address ? ' · '.$pharmacy->address : '' }}</p>
                    </div>
                    <span class="inline-flex rounded-full px-2.5 py-1 text-xs font-medium ring-1 ring-inset {{ $pharmacy->status_classes }}">{{ $pharmacy->status_label }}</span>
                </div>
                <dl class="mt-5 grid gap-4 text-sm sm:grid-cols-2">
                    <div><dt class="text-slate-500">Premises licence</dt><dd class="font-medium text-slate-900"><span class="font-mono">{{ $pharmacy->licence_no }}</span> · <span class="{{ $pharmacy->licenceExpired() ? 'text-rose-600' : '' }}">{{ $pharmacy->licence_expires_on ? ($pharmacy->licenceExpired() ? 'expired ' : 'valid to ').$pharmacy->licence_expires_on->format('j M Y') : 'no date' }}</span></dd></div>
                    <div><dt class="text-slate-500">Licence copy</dt><dd>@if ($pharmacy->licence_path)<a href="{{ route('admin.pharmacies.licence', $pharmacy) }}" target="_blank" class="font-medium text-brand-700 hover:underline">Open copy</a>@else — @endif</dd></div>
                    <div><dt class="text-slate-500">Pharmacist in charge</dt><dd class="font-medium text-slate-900">{{ $pharmacy->pharmacist_name }}{{ $pharmacy->pharmacist_reg_no ? ' · PPB '.$pharmacy->pharmacist_reg_no : '' }}</dd></div>
                    <div><dt class="text-slate-500">Contact</dt><dd class="font-medium text-slate-900">{{ $pharmacy->phone }}{{ $pharmacy->email ? ' · '.$pharmacy->email : '' }}</dd></div>
                    <div><dt class="text-slate-500">Opening hours</dt><dd class="font-medium text-slate-900">{{ $pharmacy->opening_hours ?: '—' }}</dd></div>
                    <div><dt class="text-slate-500">Delivers</dt><dd class="font-medium text-slate-900">{{ $pharmacy->delivers ? 'Yes' : 'No' }}</dd></div>
                    <div><dt class="text-slate-500">Applied</dt><dd class="font-medium text-slate-900">{{ $pharmacy->created_at->format('j M Y, g:i a') }}</dd></div>
                    <div><dt class="text-slate-500">Sign-in</dt><dd class="font-medium text-slate-900">{{ $pharmacy->user?->email ?? 'No account' }}</dd></div>
                </dl>
                <p class="mt-4 rounded-xl bg-slate-50 p-3 text-xs text-slate-600">Before approving, check the premises licence and the pharmacist's registration on the Pharmacy and Poisons Board register.</p>
            </section>

            <section class="card overflow-hidden">
                <h3 class="border-b border-slate-100 px-6 py-4 font-sans text-base font-semibold text-slate-900">Recent prescriptions sent here</h3>
                <ul class="divide-y divide-slate-100 text-sm">
                    @forelse ($recent as $rx)
                        @php [$l, $pill] = $rx->status === 'valid' && ! $rx->isExpired() ? $rx->pharmacyState() : \App\Models\Prescription::statePill($rx->state); @endphp
                        <li class="flex flex-wrap items-center justify-between gap-2 px-6 py-3">
                            <span><span class="font-mono font-medium">{{ $rx->code }}</span> · <a href="{{ route('admin.appointments.show', $rx->appointment_id) }}" class="text-brand-700 hover:underline">{{ $rx->appointment?->full_name }}</a> <span class="text-xs text-slate-500">{{ $rx->sent_at?->format('j M Y') }}</span></span>
                            <span class="inline-flex rounded-full px-2 py-0.5 text-xs font-medium ring-1 ring-inset {{ $pill }}">{{ $l }}</span>
                        </li>
                    @empty
                        <li class="px-6 py-8 text-center text-slate-500">None yet.</li>
                    @endforelse
                </ul>
            </section>
        </div>

        <aside class="space-y-5">
            @can('pharmacies.manage')
                <section class="card p-5">
                    <h3 class="font-sans text-sm font-semibold text-slate-900">Decision</h3>
                    @if ($pharmacy->reviewed_at)
                        <p class="mt-1 text-xs text-slate-500">Last: {{ strtolower($pharmacy->status_label) }} by {{ $pharmacy->reviewer?->name ?? '—' }}, {{ $pharmacy->reviewed_at->format('j M Y') }}{{ $pharmacy->review_note ? ' – '.$pharmacy->review_note : '' }}</p>
                    @endif
                    <div class="mt-4 space-y-3">
                        @if ($pharmacy->status !== 'approved')
                            <form method="POST" action="{{ route('admin.pharmacies.review', $pharmacy) }}">@csrf @method('PATCH')
                                <input type="hidden" name="status" value="approved">
                                <button class="btn-primary w-full"><x-icon name="check" class="size-4" /> {{ $pharmacy->status === 'pending' ? 'Approve pharmacy' : 'Re-activate' }}</button>
                            </form>
                        @endif
                        @foreach (array_filter(['rejected' => $pharmacy->status === 'pending' ? 'Reject application' : null, 'suspended' => $pharmacy->status === 'approved' ? 'Suspend' : null]) as $st => $label)
                            <details>
                                <summary class="cursor-pointer text-sm font-medium text-rose-600">{{ $label }}…</summary>
                                <form method="POST" action="{{ route('admin.pharmacies.review', $pharmacy) }}" class="mt-2 space-y-2">@csrf @method('PATCH')
                                    <input type="hidden" name="status" value="{{ $st }}">
                                    <input name="note" required maxlength="255" class="input text-sm" placeholder="Reason (emailed to the pharmacy)">
                                    @error('note') <p class="field-error">{{ $message }}</p> @enderror
                                    <button class="btn-secondary btn-sm w-full">{{ $label }}</button>
                                </form>
                            </details>
                        @endforeach
                    </div>
                    <p class="mt-4 text-xs text-slate-500">Approving activates the pharmacy's sign-in and lets clinicians send prescriptions to it. Suspending stops both.</p>
                </section>
            @endcan
        </aside>
    </div>
@endsection
