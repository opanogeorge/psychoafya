@extends('layouts.portal')

@section('title', $medicine->display_name)

@section('actions')
    <a href="{{ route('admin.inventory.index') }}" class="btn-secondary btn-sm">&larr; Inventory</a>
    <a href="{{ route('admin.inventory.logs', ['medicine' => $medicine->id, 'from' => today()->subYear()->toDateString()]) }}" class="btn-secondary btn-sm">Full log</a>
    @can('inventory.manage')
        <a href="{{ route('admin.inventory.edit', $medicine) }}" class="btn-secondary btn-sm"><x-icon name="pencil" class="size-4" /> Edit</a>
    @endcan
@endsection

@section('content')
    @php
        [$pl, $pc] = \App\Models\Medicine::statusPill($medicine->stock_status);
        $usableBatches = $batches->filter(fn ($b) => $b->quantity > 0);
        $tab = $errors->has('reason') || old('_form') === 'adjust' ? 'adjust' : 'receive';
    @endphp

    @if (session('error'))
        <div class="mb-6 rounded-2xl border border-rose-200 bg-rose-50 p-4 text-sm text-rose-800">{{ session('error') }}</div>
    @endif

    <div class="grid gap-6 xl:grid-cols-[minmax(0,1fr)_380px]">
        <div class="space-y-6">
            <section class="card p-6">
                <div class="flex flex-wrap items-start justify-between gap-4">
                    <div>
                        <h2 class="text-2xl font-medium">{{ $medicine->display_name }}</h2>
                        <p class="mt-1 text-sm text-slate-500">
                            {{ \App\Models\Medicine::FORMS[$medicine->form] ?? $medicine->form }}{{ $medicine->category ? ' · '.$medicine->category : '' }}{{ $medicine->generic_name ? ' · '.$medicine->generic_name : '' }}{{ $medicine->code ? ' · Code '.$medicine->code : '' }}
                        </p>
                        @unless ($medicine->is_active)<p class="mt-1 text-xs font-medium text-rose-600">Inactive – not offered when prescribing</p>@endunless
                    </div>
                    <span class="inline-flex rounded-full px-3 py-1 text-sm font-medium ring-1 ring-inset {{ $pc }}">{{ $pl }}</span>
                </div>
                <dl class="mt-6 grid grid-cols-2 gap-4 border-t border-slate-100 pt-5 text-sm sm:grid-cols-4">
                    <div><dt class="text-slate-500">On hand</dt><dd class="text-2xl font-semibold tabular-nums text-slate-900">{{ number_format($medicine->stock_on_hand) }}</dd><dd class="text-xs text-slate-500">{{ $medicine->unit_label }}</dd></div>
                    <div><dt class="text-slate-500">Usable (not expired)</dt><dd class="text-2xl font-semibold tabular-nums text-slate-900">{{ number_format((int) $medicine->available) }}</dd></div>
                    <div><dt class="text-slate-500">Reorder level</dt><dd class="text-2xl font-semibold tabular-nums text-slate-900">{{ number_format($medicine->reorder_level) }}</dd></div>
                    <div><dt class="text-slate-500">Stock value</dt><dd class="text-2xl font-semibold tabular-nums text-slate-900">{{ $medicine->unit_cost !== null ? number_format($medicine->unit_cost * max(0, $medicine->stock_on_hand)) : '—' }}</dd><dd class="text-xs text-slate-500">{{ config('psychoafia.currency') }}{{ $medicine->unit_cost !== null ? ' @ '.number_format($medicine->unit_cost, 2) : '' }}</dd></div>
                </dl>
            </section>

            <section class="card overflow-hidden">
                <div class="border-b border-slate-100 px-6 py-4"><h3 class="font-sans text-base font-semibold text-slate-900">Batches</h3><p class="text-xs text-slate-500">Dispensing takes from the batch that expires first. Expired batches are never dispensed.</p></div>
                <table class="w-full text-left text-sm">
                    <thead class="bg-slate-50 text-xs uppercase tracking-wide text-slate-500"><tr><th class="px-6 py-2.5 font-medium">Batch</th><th class="px-3 py-2.5 font-medium">Expiry</th><th class="px-3 py-2.5 font-medium">Supplier</th><th class="px-3 py-2.5 text-right font-medium">Cost</th><th class="px-6 py-2.5 text-right font-medium">Remaining</th></tr></thead>
                    <tbody class="divide-y divide-slate-100">
                        @forelse ($batches as $b)
                            <tr @class(['text-slate-400' => $b->quantity <= 0])>
                                <td class="px-6 py-2.5 font-mono text-xs">{{ $b->batch_no ?: '—' }}</td>
                                <td class="px-3 py-2.5">
                                    {{ $b->expiry_date?->format('j M Y') ?? '—' }}
                                    @if ($b->quantity > 0 && $b->isExpired())<span class="ml-1 rounded bg-rose-100 px-1.5 py-0.5 text-[11px] font-semibold text-rose-700">Expired</span>
                                    @elseif ($b->quantity > 0 && $b->expiresSoon())<span class="ml-1 rounded bg-orange-100 px-1.5 py-0.5 text-[11px] font-semibold text-orange-700">Expires soon</span>@endif
                                </td>
                                <td class="px-3 py-2.5 text-slate-600">@if ($b->supplier_id)<a href="{{ route('admin.inventory.suppliers.show', $b->supplier_id) }}" class="hover:text-brand-700 hover:underline">{{ $b->supplier }}</a>@else{{ $b->supplier ?: '—' }}@endif</td>
                                <td class="px-3 py-2.5 text-right tabular-nums">{{ $b->unit_cost !== null ? number_format($b->unit_cost, 2) : '—' }}</td>
                                <td class="px-6 py-2.5 text-right font-semibold tabular-nums">{{ number_format($b->quantity) }}</td>
                            </tr>
                        @empty
                            <tr><td colspan="5" class="px-6 py-6 text-center text-slate-500">No stock recorded yet. Enter the opening stock on the right.</td></tr>
                        @endforelse
                    </tbody>
                </table>
            </section>

            <section class="card overflow-hidden">
                <div class="border-b border-slate-100 px-6 py-4"><h3 class="font-sans text-base font-semibold text-slate-900">Stock movements</h3></div>
                @include('admin.inventory.partials.movements', ['movements' => $movements, 'showMedicine' => false, 'reversed' => \App\Models\StockMovement::where('medicine_id', $medicine->id)->where('reference', 'like', 'reversal:%')->pluck('reference')->map(fn ($r) => (int) substr($r, 9))->all()])
                @if ($movements->hasPages())<div class="border-t border-slate-100 px-6 py-3">{{ $movements->links() }}</div>@endif
            </section>
        </div>

        <aside class="space-y-6 self-start">
            @canany(['inventory.manage', 'inventory.adjust'])
            <section class="card p-2" data-tabs>
                <div class="grid grid-cols-2 gap-1 rounded-xl bg-slate-100 p-1 text-sm font-medium">
                    @can('inventory.manage')<button type="button" data-tab="receive" @class(['rounded-lg px-3 py-2', 'bg-white shadow-sm text-slate-900' => $tab === 'receive', 'text-slate-600' => $tab !== 'receive'])>Add stock</button>@endcan
                    @can('inventory.adjust')<button type="button" data-tab="adjust" @class(['rounded-lg px-3 py-2', 'bg-white shadow-sm text-slate-900' => $tab === 'adjust', 'text-slate-600' => $tab !== 'adjust'])>Adjust</button>@endcan
                </div>

                @can('inventory.manage')
                <form method="POST" action="{{ route('admin.inventory.receive', $medicine) }}" data-tab-panel="receive" @class(['space-y-4 p-4', 'hidden' => $tab !== 'receive'])>
                    @csrf
                    <div>
                        <span class="label">Type</span>
                        <div class="grid grid-cols-2 gap-2 text-sm">
                            <label class="flex cursor-pointer items-center gap-2 rounded-xl border border-slate-200 p-2.5 has-[:checked]:border-brand-500 has-[:checked]:bg-brand-50"><input type="radio" name="type" value="receipt" class="accent-brand-700" @checked(old('type', $hasOpening ? 'receipt' : 'opening') === 'receipt')> Delivery</label>
                            <label class="flex cursor-pointer items-center gap-2 rounded-xl border border-slate-200 p-2.5 has-[:checked]:border-brand-500 has-[:checked]:bg-brand-50"><input type="radio" name="type" value="opening" class="accent-brand-700" @checked(old('type', $hasOpening ? 'receipt' : 'opening') === 'opening')> Opening stock</label>
                        </div>
                    </div>
                    <div class="grid grid-cols-2 gap-3">
                        <div class="col-span-2">
                            <label for="r_quantity" class="label">Quantity ({{ $medicine->unit_label }}) <span class="text-rose-600">*</span></label>
                            <input id="r_quantity" type="number" min="1" name="quantity" value="{{ old('_form') !== 'adjust' ? old('quantity') : '' }}" class="input @error('quantity') input-error @enderror" required>
                        </div>
                        <div><label for="batch_no" class="label">Batch no.</label><input id="batch_no" name="batch_no" value="{{ old('batch_no') }}" class="input"></div>
                        <div><label for="expiry_date" class="label">Expiry</label><input id="expiry_date" type="date" name="expiry_date" value="{{ old('expiry_date') }}" min="{{ today()->toDateString() }}" class="input @error('expiry_date') input-error @enderror"></div>
                        <div><label for="r_unit_cost" class="label">Unit cost</label><input id="r_unit_cost" type="number" step="0.01" min="0" name="unit_cost" value="{{ old('unit_cost', $medicine->unit_cost) }}" class="input"></div>
                        <div class="col-span-2"><div class="flex items-center justify-between"><label for="supplier" class="label">Supplier</label><a href="{{ route('admin.inventory.suppliers.index') }}" target="_blank" class="mb-1.5 text-xs font-medium text-brand-700 hover:underline">Manage</a></div>
                        <div class="relative" data-combo="supplier-list" data-combo-add="supplier">
                            <input id="supplier" name="supplier" value="{{ old('supplier') }}" autocomplete="off" class="input pr-9" placeholder="Search or add…" data-combo-input>
                            <x-icon name="search" class="pointer-events-none absolute right-3 top-1/2 size-4 -translate-y-1/2 text-slate-400" />
                            <div class="absolute inset-x-0 top-full z-30 mt-1 hidden max-h-60 overflow-y-auto rounded-xl border border-slate-200 bg-white p-1 shadow-xl" data-combo-panel></div>
                        </div>
                        <script type="application/json" id="supplier-list">@json(\App\Models\Supplier::names())</script></div>
                        <div class="col-span-2"><label for="r_reference" class="label">Invoice / delivery note no.</label><input id="r_reference" name="reference" value="{{ old('reference') }}" class="input"></div>
                    </div>
                    @error('expiry_date') <p class="field-error">{{ $message }}</p> @enderror
                    <button class="btn-primary w-full" data-loading-text="Saving…"><x-icon name="plus" class="size-4" /> Add to stock</button>
                </form>
                @endcan

                @can('inventory.adjust')
                <form method="POST" action="{{ route('admin.inventory.adjust', $medicine) }}" data-tab-panel="adjust" @class(['space-y-4 p-4', 'hidden' => $tab !== 'adjust'])>
                    @csrf
                    <input type="hidden" name="_form" value="adjust">
                    <div>
                        <label for="a_type" class="label">Adjustment</label>
                        <select id="a_type" name="type" class="input">
                            @foreach (\App\Models\StockMovement::ADJUSTMENTS as $k => $l)<option value="{{ $k }}" @selected(old('type') === $k)>{{ $l }}</option>@endforeach
                        </select>
                    </div>
                    <div class="grid grid-cols-2 gap-3">
                        <div>
                            <label for="a_quantity" class="label">Quantity</label>
                            <input id="a_quantity" type="number" min="1" name="quantity" value="{{ old('_form') === 'adjust' ? old('quantity') : '' }}" class="input @error('quantity') input-error @enderror" required>
                        </div>
                        <div>
                            <label for="batch_id" class="label">Batch</label>
                            <select id="batch_id" name="batch_id" class="input">
                                <option value="">Automatic</option>
                                @foreach ($batches as $b)<option value="{{ $b->id }}" @selected((string) old('batch_id') === (string) $b->id)>{{ $b->label }} ({{ $b->quantity }})</option>@endforeach
                            </select>
                        </div>
                    </div>
                    @if (old('_form') === 'adjust') @error('quantity') <p class="field-error">{{ $message }}</p> @enderror @endif
                    <div>
                        <label for="a_reason" class="label">Reason <span class="text-rose-600">*</span></label>
                        <input id="a_reason" name="reason" value="{{ old('reason') }}" class="input @error('reason') input-error @enderror" placeholder="e.g. Monthly stock count 30 Nov" required>
                        @error('reason') <p class="field-error">{{ $message }}</p> @enderror
                    </div>
                    <div><label for="a_reference" class="label">Reference</label><input id="a_reference" name="reference" value="{{ old('reference') }}" class="input" placeholder="Count sheet, incident no."></div>
                    <p class="text-xs text-slate-500">Automatic: removals take the earliest-expiring batch; <em>Expired</em> takes only expired batches; additions create a new batch line.</p>
                    <button class="btn-primary w-full" data-loading-text="Saving…">Save adjustment</button>
                </form>
                @endcan
            </section>
            @endcanany

            @if ($medicine->notes)
                <section class="card p-5 text-sm"><h3 class="font-medium text-slate-900">Notes</h3><p class="mt-2 whitespace-pre-line text-slate-700">{{ $medicine->notes }}</p></section>
            @endif
        </aside>
    </div>
@endsection
