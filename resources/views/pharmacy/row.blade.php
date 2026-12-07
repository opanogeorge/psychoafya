{{-- One prescription in the pharmacy's lists. --}}
@php
    $ps = $rx->status === 'valid' && ! $rx->isExpired() ? $rx->pharmacyState() : null;
    [$stateLabel, $statePill] = $ps ?? \App\Models\Prescription::statePill($rx->state);
@endphp
<li>
    <a href="{{ route('pharmacy.prescriptions.show', $rx) }}" class="flex flex-wrap items-center gap-x-4 gap-y-1 px-5 py-4 transition hover:bg-slate-50">
        <span class="w-32 font-mono text-sm font-semibold text-slate-900">{{ $rx->code }}</span>
        <span class="min-w-40 flex-1">
            <span class="block text-sm font-medium text-slate-900">{{ $rx->appointment?->full_name }}</span>
            <span class="block text-xs text-slate-500">{{ count($rx->dispensableItems()) }} item(s) · {{ $rx->prescriber?->display_name ?? '—' }} · sent {{ $rx->sent_at?->diffForHumans() }}</span>
        </span>
        <span class="inline-flex rounded-full px-2 py-0.5 text-xs font-medium ring-1 ring-inset {{ $statePill }}">{{ $stateLabel }}</span>
    </a>
</li>
