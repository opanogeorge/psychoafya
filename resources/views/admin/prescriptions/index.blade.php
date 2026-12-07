@extends('layouts.portal')

@section('title', 'One-time prescriptions')

@section('actions')
    <a href="{{ route('rx.verify') }}" target="_blank" class="btn-secondary btn-sm">Pharmacist verification page</a>
@endsection

@section('content')
    <div class="max-w-6xl space-y-5">
        <form method="GET" class="card flex flex-wrap items-end gap-3 p-4">
            <div class="min-w-64 flex-1"><label for="q" class="label">Search</label><input id="q" name="q" value="{{ request('q') }}" class="input" placeholder="Code, patient, reference or pharmacy"></div>
            <div>
                <label for="state" class="label">Status</label>
                <select id="state" name="state" class="input">
                    @foreach (['' => 'All', 'valid' => 'Valid', 'dispensed' => 'Dispensed', 'expired' => 'Expired', 'cancelled' => 'Cancelled'] as $k => $l)<option value="{{ $k }}" @selected(request('state', '') === $k)>{{ $l }}</option>@endforeach
                </select>
            </div>
            <button class="btn-primary">Filter</button>
        </form>

        <section class="card overflow-hidden">
            <div class="overflow-x-auto">
                <table class="w-full text-left text-sm">
                    <thead class="bg-slate-50 text-xs uppercase tracking-wide text-slate-500">
                        <tr><th class="px-5 py-3 font-medium">Code</th><th class="px-3 py-3 font-medium">Patient</th><th class="px-3 py-3 font-medium">Prescriber</th><th class="px-3 py-3 font-medium">Issued / valid until</th><th class="px-3 py-3 font-medium">Status</th><th class="px-5 py-3"></th></tr>
                    </thead>
                    <tbody class="divide-y divide-slate-100">
                        @forelse ($rxs as $rx)
                            @php [$label, $pill] = \App\Models\Prescription::statePill($rx->state); @endphp
                            <tr class="align-top">
                                <td class="px-5 py-3 font-mono font-semibold">{{ $rx->code }}<span class="block text-[11px] font-sans font-normal text-slate-500">{{ count($rx->dispensableItems()) }} item(s) · checked {{ $rx->views }}×</span></td>
                                <td class="px-3 py-3"><a href="{{ route('admin.appointments.show', $rx->appointment_id) }}" class="font-medium text-slate-900 hover:text-brand-700">{{ $rx->appointment?->full_name }}</a><span class="block text-xs text-slate-500">{{ $rx->appointment?->reference }}</span></td>
                                <td class="px-3 py-3 text-slate-700">{{ $rx->prescriber?->display_name ?? '—' }}</td>
                                <td class="px-3 py-3 text-xs text-slate-600">{{ $rx->issued_at->format('j M Y') }}<br>{{ $rx->expires_at->format('j M Y') }}</td>
                                <td class="px-3 py-3">
                                    <span class="inline-flex rounded-full px-2 py-0.5 text-xs font-medium ring-1 ring-inset {{ $pill }}">{{ $label }}</span>
                                    @if ($rx->status === 'dispensed')<span class="mt-1 block text-xs text-slate-500">{{ $rx->dispensed_at->format('j M, g:i a') }} · {{ $rx->pharmacist_name }}, {{ $rx->pharmacy_name }}{{ $rx->pharmacy_contact ? ' · '.$rx->pharmacy_contact : '' }}</span>@endif
                                    @if ($rx->status === 'valid' && $rx->partner_pharmacy_id && ($ps = $rx->pharmacyState()))<span class="mt-1 block text-xs text-slate-500">→ {{ $rx->pharmacy?->name }}, {{ $rx->pharmacy?->town }} · {{ $ps[0] }}</span>@endif
                                    @if ($rx->status === 'cancelled' && $rx->cancel_reason)<span class="mt-1 block text-xs text-slate-500">{{ $rx->cancel_reason }}</span>@endif
                                </td>
                                <td class="px-5 py-3 text-right">
                                    <a href="{{ route('rx.print.auth', $rx) }}" target="_blank" class="text-sm font-medium text-brand-700 hover:underline">Print</a>
                                    @if ($rx->isValid())
                                        <details class="mt-1 text-left">
                                            <summary class="cursor-pointer text-xs font-medium text-rose-600">Cancel…</summary>
                                            <form method="POST" action="{{ route('admin.prescriptions.cancel', $rx) }}" class="mt-2 flex gap-2" data-confirm="Cancel {{ $rx->code }}? Pharmacies will see it is not valid.">
                                                @csrf
                                                <input name="reason" required maxlength="255" class="input px-2 py-1 text-xs" placeholder="Reason">
                                                <button class="btn-secondary btn-sm">Cancel</button>
                                            </form>
                                        </details>
                                    @endif
                                </td>
                            </tr>
                        @empty
                            <tr><td colspan="6" class="px-6 py-10 text-center text-sm text-slate-500">No prescriptions yet. They are issued when a clinician signs a clerking with medicines.</td></tr>
                        @endforelse
                    </tbody>
                </table>
            </div>
            @if ($rxs->hasPages())<div class="border-t border-slate-100 px-5 py-3">{{ $rxs->links() }}</div>@endif
        </section>
    </div>
@endsection
