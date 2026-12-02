@extends('layouts.portal')

@section('title', 'Medicine stock')

@section('content')
    <div class="max-w-5xl space-y-6">
        <form method="GET" class="card flex flex-wrap items-end gap-3 p-4">
            <div class="min-w-56 flex-1"><label for="q" class="label">Search</label><input id="q" name="q" value="{{ request('q') }}" class="input" placeholder="Medicine name"></div>
            <div>
                <label for="category" class="label">Category</label>
                <select id="category" name="category" class="input">
                    <option value="">All</option>
                    @foreach ($categories as $c)<option @selected(request('category') === $c)>{{ $c }}</option>@endforeach
                </select>
            </div>
            <label class="flex items-center gap-2 pb-3 text-sm text-slate-700"><input type="checkbox" name="available" value="1" class="size-4 accent-brand-700" @checked(request()->boolean('available'))> In stock only</label>
            <button class="btn-primary">Show</button>
        </form>

        <p class="text-sm text-slate-500">These are the medicines the clinic can give. When you sign a clerking, the quantities you prescribe “from clinic stock” are withdrawn. If there isn’t enough, the medicine is still printed on the patient’s plan as <em>get from a pharmacy</em>.</p>

        @forelse ($medicines->groupBy(fn ($m) => $m->category ?: 'Other') as $cat => $items)
            <section class="card overflow-hidden">
                <h2 class="border-b border-slate-100 bg-slate-50 px-5 py-2.5 text-xs font-semibold uppercase tracking-wide text-slate-500">{{ $cat }}</h2>
                <ul class="divide-y divide-slate-100">
                    @foreach ($items as $m)
                        @php
                            $avail = (int) $m->available;
                            $status = $avail <= 0 ? 'out' : ($avail <= $m->reorder_level ? 'low' : 'ok');
                            [$pl, $pc] = \App\Models\Medicine::statusPill($status);
                        @endphp
                        <li class="flex flex-wrap items-center justify-between gap-3 px-5 py-3 text-sm">
                            <div>
                                <p class="font-medium text-slate-900">{{ $m->display_name }}</p>
                                <p class="text-xs text-slate-500">{{ \App\Models\Medicine::FORMS[$m->form] ?? $m->form }}{{ $m->generic_name ? ' · '.$m->generic_name : '' }}</p>
                            </div>
                            <div class="flex items-center gap-3">
                                <span class="text-right"><span class="block text-lg font-semibold tabular-nums text-slate-900">{{ number_format($avail) }}</span><span class="block text-[11px] text-slate-500">{{ $m->unit_label }} available</span></span>
                                <span class="inline-flex rounded-full px-2 py-0.5 text-xs font-medium ring-1 ring-inset {{ $pc }}">{{ $pl }}</span>
                            </div>
                        </li>
                    @endforeach
                </ul>
            </section>
        @empty
            <div class="card p-10 text-center text-sm text-slate-500">No medicines in the clinic inventory yet.</div>
        @endforelse
    </div>
@endsection
