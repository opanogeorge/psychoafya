<a href="{{ route('patient.appointments.show', $a) }}" class="flex flex-wrap items-center gap-4 border-b border-slate-100 px-6 py-4 last:border-0 hover:bg-slate-50">
    <span class="grid w-14 shrink-0 place-items-center rounded-xl bg-brand-50 py-2 text-center text-brand-800">
        @php $date = $a->confirmed_for ?? $a->preferred_date; @endphp
        <span class="block text-[11px] font-semibold uppercase">{{ $date->format('M') }}</span>
        <span class="block font-serif text-xl leading-none">{{ $date->format('j') }}</span>
    </span>
    <span class="min-w-0 flex-1">
        <span class="block font-medium text-slate-900">{{ $a->service?->name ?? 'Consultation' }} <x-express-badge :appointment="$a" /></span>
        <span class="block text-sm text-slate-500">
            @if ($a->confirmed_for)
                {{ $a->confirmed_for->format('D j M, g:i a') }}
            @else
                Requested for {{ $a->preferred_date->format('D j M') }} · {{ strtolower(\Illuminate\Support\Str::before($a->time_label, ' (')) }}
            @endif
            · {{ $a->mode === 'telepsychiatry' ? 'Video' : 'In person' }}
            @if ($a->doctor) · {{ $a->doctor->display_name }} @endif
        </span>
    </span>
    @if ($a->needsPayment() && $a->status !== 'cancelled')
        <span class="inline-flex items-center gap-1.5 rounded-full bg-amber-100 px-3 py-1 text-xs font-semibold text-amber-800"><x-icon name="wallet" class="size-3.5" /> {{ $a->isDraft() ? 'Pay to send request' : 'Payment due' }}</span>
    @endif
    @if ($a->canJoinNow())
        <span class="inline-flex items-center gap-1.5 rounded-full bg-sky-600 px-3 py-1 text-xs font-semibold text-white"><x-icon name="video" class="size-3.5" /> Join now</span>
    @endif
    <x-status-pill :appointment="$a" />
</a>
