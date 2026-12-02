@extends('layouts.portal')

@section('title', 'Medicine inventory')

@section('actions')
    <a href="{{ route('admin.inventory.index', array_merge(request()->query(), ['export' => 'csv'])) }}" class="btn-secondary btn-sm">Export CSV</a>
    @can('inventory.manage')
        <a href="{{ route('admin.inventory.categories.index') }}" class="btn-secondary btn-sm"><x-icon name="layers" class="size-4" /> Categories</a>
        <a href="{{ route('admin.inventory.suppliers.index') }}" class="btn-secondary btn-sm"><x-icon name="truck" class="size-4" /> Suppliers</a>
        <a href="{{ route('admin.inventory.create') }}" class="btn-primary btn-sm"><x-icon name="plus" class="size-4" /> Add medicine</a>
    @endcan
@endsection

@section('content')
    <div class="space-y-6">
        <div class="grid grid-cols-2 gap-3 lg:grid-cols-5">
            @foreach ([
                ['Medicines', number_format($stats['items']), 'pill', 'bg-brand-50 text-brand-700', route('admin.inventory.index')],
                ['Low stock', $stats['low'], 'activity', 'bg-amber-50 text-amber-700', route('admin.inventory.index', ['stock' => 'low'])],
                ['Out of stock', $stats['out'], 'x', 'bg-rose-50 text-rose-700', route('admin.inventory.index', ['stock' => 'out'])],
                ['Expiring ≤ 90 days', $stats['expiring'], 'calendar', 'bg-orange-50 text-orange-700', route('admin.inventory.index', ['stock' => 'expiring'])],
                ['Stock value', config('psychoafia.currency').' '.number_format($stats['value']), 'wallet', 'bg-emerald-50 text-emerald-700', null],
            ] as [$label, $value, $icon, $tone, $link])
                <a @if ($link) href="{{ $link }}" @endif class="card flex items-center gap-3 p-4 {{ $link ? 'hover:border-brand-300' : '' }}">
                    <span class="grid size-10 shrink-0 place-items-center rounded-xl {{ $tone }}"><x-icon :name="$icon" class="size-5" /></span>
                    <span class="min-w-0"><span class="block truncate text-xl font-semibold text-slate-900">{{ $value }}</span><span class="block text-xs text-slate-500">{{ $label }}</span></span>
                </a>
            @endforeach
        </div>

        @if ($stats['expired'] > 0)
            <div class="flex items-start gap-3 rounded-2xl border border-rose-200 bg-rose-50 p-4 text-sm text-rose-800">
                <x-icon name="activity" class="size-5 shrink-0" />
                <p><strong>{{ number_format($stats['expired']) }} expired units</strong> are still counted in stock. They are never dispensed — open the medicine and use <em>Adjust → Expired</em> to remove them.</p>
            </div>
        @endif

        <form method="GET" class="card flex flex-wrap items-end gap-3 p-4">
            <div class="min-w-56 flex-1">
                <label for="q" class="label">Search</label>
                <input id="q" name="q" value="{{ request('q') }}" class="input" placeholder="Name, generic name or code">
            </div>
            <div class="w-56">
                <label for="category" class="label">Category</label>
                <div class="relative" data-combo="filter-categories">
                    <input id="category" name="category" value="{{ request('category') }}" autocomplete="off" class="input pr-9" placeholder="All categories" data-combo-input>
                    <x-icon name="search" class="pointer-events-none absolute right-3 top-1/2 size-4 -translate-y-1/2 text-slate-400" />
                    <div class="absolute inset-x-0 top-full z-30 mt-1 hidden max-h-64 overflow-y-auto rounded-xl border border-slate-200 bg-white p-1 shadow-xl" data-combo-panel></div>
                </div>
                <script type="application/json" id="filter-categories">@json($categories->values())</script>
            </div>
            <div>
                <label for="stock" class="label">Stock</label>
                <select id="stock" name="stock" class="input">
                    @foreach (['' => 'All', 'low' => 'Low stock', 'out' => 'Out of stock', 'expiring' => 'Expiring ≤ 90 days'] as $k => $l)<option value="{{ $k }}" @selected(request('stock', '') === $k)>{{ $l }}</option>@endforeach
                </select>
            </div>
            <div>
                <label for="status" class="label">Show</label>
                <select id="status" name="status" class="input">
                    @foreach (['active' => 'Active', 'inactive' => 'Inactive', 'all' => 'All'] as $k => $l)<option value="{{ $k }}" @selected(request('status', 'active') === $k)>{{ $l }}</option>@endforeach
                </select>
            </div>
            <button class="btn-primary">Filter</button>
        </form>

        <section class="card overflow-hidden">
            <div class="overflow-x-auto">
                <table class="w-full text-left text-sm">
                    <thead class="bg-slate-50 text-xs uppercase tracking-wide text-slate-500">
                        <tr>
                            <th class="px-5 py-3 font-medium">Medicine</th>
                            <th class="px-3 py-3 font-medium">Category</th>
                            <th class="px-3 py-3 text-right font-medium">On hand</th>
                            <th class="px-3 py-3 text-right font-medium">Usable</th>
                            <th class="px-3 py-3 text-right font-medium">Reorder at</th>
                            <th class="px-3 py-3 font-medium">Status</th>
                            <th class="px-3 py-3 font-medium">Next expiry</th>
                            <th class="px-5 py-3"></th>
                        </tr>
                    </thead>
                    <tbody class="divide-y divide-slate-100">
                        @forelse ($medicines as $m)
                            @php
                                [$pl, $pc] = \App\Models\Medicine::statusPill($m->stock_status);
                                $exp = $m->next_expiry ? \Illuminate\Support\Carbon::parse($m->next_expiry) : null;
                            @endphp
                            <tr @class(['hover:bg-slate-50/60', 'opacity-60' => ! $m->is_active])>
                                <td class="px-5 py-3">
                                    <a href="{{ route('admin.inventory.show', $m) }}" class="font-medium text-slate-900 hover:text-brand-700">{{ $m->display_name }}</a>
                                    <p class="text-xs text-slate-500">{{ \App\Models\Medicine::FORMS[$m->form] ?? $m->form }}{{ $m->generic_name ? ' · '.$m->generic_name : '' }}{{ $m->code ? ' · '.$m->code : '' }}{{ $m->is_active ? '' : ' · inactive' }}</p>
                                </td>
                                <td class="px-3 py-3 text-slate-600">{{ $m->category ?? '—' }}</td>
                                <td class="px-3 py-3 text-right font-semibold tabular-nums text-slate-900">{{ number_format($m->stock_on_hand) }} <span class="text-xs font-normal text-slate-500">{{ $m->unit_label }}</span></td>
                                <td class="px-3 py-3 text-right tabular-nums">{{ number_format((int) $m->available) }}@if ((int) $m->available < $m->stock_on_hand)<span class="block text-[11px] text-rose-600">{{ number_format($m->stock_on_hand - (int) $m->available) }} expired</span>@endif</td>
                                <td class="px-3 py-3 text-right tabular-nums text-slate-500">{{ number_format($m->reorder_level) }}</td>
                                <td class="px-3 py-3"><span class="inline-flex rounded-full px-2 py-0.5 text-xs font-medium ring-1 ring-inset {{ $pc }}">{{ $pl }}</span></td>
                                <td @class(['px-3 py-3 text-xs', 'font-semibold text-rose-700' => $exp && $exp->lt(today()), 'font-semibold text-orange-700' => $exp && ! $exp->lt(today()) && $exp->lte(today()->addDays(90)), 'text-slate-600' => ! $exp || $exp->gt(today()->addDays(90))])>{{ $exp?->format('j M Y') ?? '—' }}</td>
                                <td class="px-5 py-3 text-right"><a href="{{ route('admin.inventory.show', $m) }}" class="text-sm font-medium text-brand-700 hover:underline">Open</a></td>
                            </tr>
                        @empty
                            <tr><td colspan="8" class="px-6 py-10 text-center text-sm text-slate-500">
                                No medicines yet. @can('inventory.manage')<a href="{{ route('admin.inventory.create') }}" class="font-medium text-brand-700 hover:underline">Add your first medicine</a> with its opening stock.@endcan
                            </td></tr>
                        @endforelse
                    </tbody>
                </table>
            </div>
            @if ($medicines->hasPages())<div class="border-t border-slate-100 px-5 py-3">{{ $medicines->links() }}</div>@endif
        </section>
    </div>
@endsection
