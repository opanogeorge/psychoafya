@extends('layouts.portal')

@section('title', $supplier->name)

@section('actions')
    <a href="{{ route('admin.inventory.suppliers.index') }}" class="btn-secondary btn-sm">&larr; Suppliers</a>
    @if ($supplier->phone)<a href="tel:{{ $supplier->phone }}" class="btn-secondary btn-sm"><x-icon name="phone" class="size-4" /> Call</a>@endif
    @if ($supplier->email)<a href="mailto:{{ $supplier->email }}" class="btn-secondary btn-sm"><x-icon name="mail" class="size-4" /> Email</a>@endif
@endsection

@section('content')
    <div class="grid gap-6 xl:grid-cols-[minmax(0,1fr)_380px]">
        <div class="space-y-6">
            <div class="grid grid-cols-2 gap-3 sm:grid-cols-4">
                @foreach ([
                    ['Deliveries', number_format((int) $totals->n)],
                    ['Medicines supplied', number_format((int) $totals->items)],
                    ['Value supplied', config('psychoafia.currency').' '.number_format((float) $totals->value)],
                    ['Last delivery', $totals->last ? \Illuminate\Support\Carbon::parse($totals->last)->format('j M Y') : '—'],
                ] as [$label, $value])
                    <div class="card p-4"><span class="block truncate text-lg font-semibold text-slate-900">{{ $value }}</span><span class="text-xs text-slate-500">{{ $label }}</span></div>
                @endforeach
            </div>

            <section class="card overflow-hidden">
                <div class="border-b border-slate-100 px-6 py-4"><h3 class="font-sans text-base font-semibold text-slate-900">Deliveries from this supplier</h3></div>
                <div class="overflow-x-auto">
                    <table class="w-full text-left text-sm">
                        <thead class="bg-slate-50 text-xs uppercase tracking-wide text-slate-500">
                            <tr><th class="px-6 py-2.5 font-medium">Date</th><th class="px-3 py-2.5 font-medium">Medicine</th><th class="px-3 py-2.5 font-medium">Batch / expiry</th><th class="px-3 py-2.5 text-right font-medium">Qty</th><th class="px-3 py-2.5 text-right font-medium">Value</th><th class="px-3 py-2.5 font-medium">Invoice</th><th class="px-6 py-2.5 font-medium">By</th></tr>
                        </thead>
                        <tbody class="divide-y divide-slate-100">
                            @forelse ($deliveries as $d)
                                <tr>
                                    <td class="whitespace-nowrap px-6 py-2.5 text-xs text-slate-600">{{ $d->created_at->format('j M Y') }}</td>
                                    <td class="px-3 py-2.5"><a href="{{ route('admin.inventory.show', $d->medicine_id) }}" class="font-medium text-slate-900 hover:text-brand-700">{{ $d->medicine?->display_name }}</a>@if ($d->type === 'opening')<span class="ml-1 text-[11px] text-sky-700">opening</span>@endif</td>
                                    <td class="px-3 py-2.5 text-xs text-slate-600">{{ $d->batch?->label }}</td>
                                    <td class="px-3 py-2.5 text-right font-semibold tabular-nums">{{ number_format($d->quantity) }}</td>
                                    <td class="px-3 py-2.5 text-right tabular-nums">{{ $d->batch?->unit_cost !== null ? number_format($d->quantity * $d->batch->unit_cost) : '—' }}</td>
                                    <td class="px-3 py-2.5 text-xs text-slate-600">{{ $d->reference ?: '—' }}</td>
                                    <td class="px-6 py-2.5 text-xs text-slate-600">{{ $d->user?->name ?? '—' }}</td>
                                </tr>
                            @empty
                                <tr><td colspan="7" class="px-6 py-8 text-center text-sm text-slate-500">No deliveries recorded yet. Choose this supplier when adding stock to a medicine.</td></tr>
                            @endforelse
                        </tbody>
                    </table>
                </div>
                @if ($deliveries->hasPages())<div class="border-t border-slate-100 px-6 py-3">{{ $deliveries->links() }}</div>@endif
            </section>
        </div>

        <aside class="space-y-4 self-start">
            <form method="POST" action="{{ route('admin.inventory.suppliers.update', $supplier) }}" class="card space-y-4 p-5">
                @csrf @method('PUT')
                <h2 class="font-sans text-base font-semibold text-slate-900">Supplier details</h2>
                @include('admin.inventory.suppliers.fields', ['s' => $supplier])
                <label class="flex items-center gap-2 text-sm text-slate-700"><input type="checkbox" name="is_active" value="1" class="size-4 accent-brand-700" @checked($supplier->is_active)> Active – offered when receiving stock</label>
                <button class="btn-primary w-full" data-loading-text="Saving…">Save</button>
            </form>
            <form method="POST" action="{{ route('admin.inventory.suppliers.destroy', $supplier) }}" data-confirm="{{ $totals->n ? 'This supplier has deliveries, so it will be deactivated instead of deleted. Continue?' : 'Delete this supplier?' }}" class="text-center">
                @csrf @method('DELETE')
                <button class="text-sm font-medium text-rose-600 hover:underline">{{ $totals->n ? 'Deactivate supplier' : 'Delete supplier' }}</button>
            </form>
        </aside>
    </div>
@endsection
