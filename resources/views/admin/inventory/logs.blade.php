@extends('layouts.portal')

@section('title', 'Stock log')

@section('actions')
    <a href="{{ route('admin.inventory.logs', array_merge(request()->query(), ['export' => 'csv'])) }}" class="btn-secondary btn-sm">Export CSV</a>
@endsection

@section('content')
    @if (session('error'))
        <div class="mb-6 rounded-2xl border border-rose-200 bg-rose-50 p-4 text-sm text-rose-800">{{ session('error') }}</div>
    @endif
    <div class="space-y-6">
        <form method="GET" class="card flex flex-wrap items-end gap-3 p-4">
            <div><label for="from" class="label">From</label><input id="from" type="date" name="from" value="{{ $from->toDateString() }}" class="input"></div>
            <div><label for="to" class="label">To</label><input id="to" type="date" name="to" value="{{ $to->toDateString() }}" class="input"></div>
            <div>
                <label for="type" class="label">Type</label>
                <select id="type" name="type" class="input">
                    <option value="">All</option>
                    @foreach (\App\Models\StockMovement::TYPES as $k => [$l])<option value="{{ $k }}" @selected(request('type') === $k)>{{ $l }}</option>@endforeach
                </select>
            </div>
            <div class="min-w-48">
                <label for="medicine" class="label">Medicine</label>
                <select id="medicine" name="medicine" class="input">
                    <option value="">All</option>
                    @foreach ($medicineOptions as $m)<option value="{{ $m->id }}" @selected((string) request('medicine') === (string) $m->id)>{{ $m->display_name }}</option>@endforeach
                </select>
            </div>
            <div>
                <label for="user" class="label">By</label>
                <select id="user" name="user" class="input">
                    <option value="">Anyone</option>
                    @foreach ($users as $u)<option value="{{ $u->id }}" @selected((string) request('user') === (string) $u->id)>{{ $u->name }}</option>@endforeach
                </select>
            </div>
            <button class="btn-primary">Show</button>
        </form>

        @if ($totals->isNotEmpty())
            <div class="flex flex-wrap gap-2">
                @foreach ($totals as $type => $t)
                    <a href="{{ route('admin.inventory.logs', array_merge(request()->query(), ['type' => $type])) }}" class="inline-flex items-center gap-2 rounded-full px-3 py-1.5 text-xs font-medium ring-1 ring-inset {{ \App\Models\StockMovement::TYPES[$type][2] ?? '' }}">
                        {{ \App\Models\StockMovement::TYPES[$type][0] ?? $type }} <span class="tabular-nums">{{ $t->q > 0 ? '+' : '' }}{{ number_format($t->q) }}</span> <span class="opacity-60">({{ $t->n }})</span>
                    </a>
                @endforeach
            </div>
        @endif

        <section class="card overflow-hidden">
            @include('admin.inventory.partials.movements', ['movements' => $movements, 'showMedicine' => true, 'reversed' => $reversed])
            @if ($movements->hasPages())<div class="border-t border-slate-100 px-6 py-3">{{ $movements->links() }}</div>@endif
        </section>
    </div>
@endsection
