{{-- Stock movement rows. $movements (paginator/collection), $showMedicine (bool), $reversed (ids already reversed) --}}
<div class="overflow-x-auto">
    <table class="w-full text-left text-sm">
        <thead class="bg-slate-50 text-xs uppercase tracking-wide text-slate-500">
            <tr>
                <th class="px-6 py-2.5 font-medium">When</th>
                @if ($showMedicine)<th class="px-3 py-2.5 font-medium">Medicine</th>@endif
                <th class="px-3 py-2.5 font-medium">Type</th>
                <th class="px-3 py-2.5 text-right font-medium">Qty</th>
                <th class="px-3 py-2.5 text-right font-medium">Balance</th>
                <th class="px-3 py-2.5 font-medium">Details</th>
                <th class="px-6 py-2.5 font-medium">By</th>
            </tr>
        </thead>
        <tbody class="divide-y divide-slate-100">
            @forelse ($movements as $mv)
                <tr class="align-top">
                    <td class="whitespace-nowrap px-6 py-2.5 text-xs text-slate-600">{{ $mv->created_at->format('j M Y') }}<span class="block text-slate-400">{{ $mv->created_at->format('g:i a') }}</span></td>
                    @if ($showMedicine)<td class="px-3 py-2.5"><a href="{{ route('admin.inventory.show', $mv->medicine_id) }}" class="font-medium text-slate-900 hover:text-brand-700">{{ $mv->medicine?->display_name ?? '—' }}</a></td>@endif
                    <td class="px-3 py-2.5"><span class="inline-flex whitespace-nowrap rounded-full px-2 py-0.5 text-xs font-medium ring-1 ring-inset {{ $mv->type_classes }}">{{ $mv->type_label }}</span></td>
                    <td @class(['px-3 py-2.5 text-right font-semibold tabular-nums', 'text-emerald-700' => $mv->quantity > 0, 'text-rose-700' => $mv->quantity < 0])>{{ $mv->quantity > 0 ? '+' : '' }}{{ number_format($mv->quantity) }}</td>
                    <td class="px-3 py-2.5 text-right tabular-nums text-slate-600">{{ number_format($mv->balance_after) }}</td>
                    <td class="max-w-sm px-3 py-2.5 text-xs text-slate-600">
                        @if ($mv->reason)<span class="block text-slate-800">{{ $mv->reason }}</span>@endif
                        @if ($mv->appointment)
                            <a href="{{ route('admin.appointments.show', $mv->appointment) }}" class="text-brand-700 hover:underline">{{ $mv->appointment->reference }} · {{ $mv->appointment->full_name }}</a>
                        @elseif ($mv->reference && ! str_starts_with($mv->reference, 'reversal:'))
                            <span class="block">Ref: {{ $mv->reference }}</span>
                        @endif
                        @if ($mv->batch)<span class="block text-slate-400">Batch {{ $mv->batch->label }}</span>@endif
                        @if ($mv->type === 'dispense' && in_array($mv->id, $reversed, true))
                            <span class="mt-1 inline-block rounded bg-amber-50 px-1.5 py-0.5 text-[11px] font-medium text-amber-800">Reversed</span>
                        @elseif ($mv->type === 'dispense' && auth()->user()->can('inventory.adjust'))
                            <details class="mt-1">
                                <summary class="cursor-pointer text-[11px] font-medium text-amber-700">Reverse (dispensed in error)</summary>
                                <form method="POST" action="{{ route('admin.inventory.reverse', $mv) }}" class="mt-2 flex gap-2" data-confirm="Return {{ abs($mv->quantity) }} to stock?">
                                    @csrf
                                    <input name="reason" required placeholder="Reason" class="input px-2 py-1 text-xs">
                                    <button class="btn-secondary btn-sm">Reverse</button>
                                </form>
                            </details>
                        @endif
                    </td>
                    <td class="px-6 py-2.5 text-xs text-slate-600">{{ $mv->user?->name ?? 'System' }}</td>
                </tr>
            @empty
                <tr><td colspan="{{ $showMedicine ? 7 : 6 }}" class="px-6 py-8 text-center text-sm text-slate-500">No stock movements.</td></tr>
            @endforelse
        </tbody>
    </table>
</div>
