@extends('layouts.portal')

@section('title', 'Suppliers')

@section('actions')
    <a href="{{ route('admin.inventory.index') }}" class="btn-secondary btn-sm">&larr; Inventory</a>
@endsection

@section('content')
    <div class="grid gap-6 xl:grid-cols-[minmax(0,1fr)_360px]">
        <section class="card overflow-hidden">
            <div class="flex flex-wrap items-center gap-3 border-b border-slate-100 px-5 py-4">
                <div class="relative min-w-56 flex-1">
                    <x-icon name="search" class="pointer-events-none absolute left-3.5 top-1/2 size-4 -translate-y-1/2 text-slate-400" />
                    <input type="search" class="input py-2 pl-10" placeholder="Search name, contact, phone, email, KRA PIN…" autocomplete="off" data-list-filter="#supplier-rows" aria-label="Search suppliers">
                </div>
                <div class="flex gap-1 rounded-xl bg-slate-100 p-1 text-xs font-medium">
                    @foreach (['active' => 'Active', 'inactive' => 'Inactive', 'all' => 'All'] as $k => $l)
                        <a href="{{ route('admin.inventory.suppliers.index', ['show' => $k]) }}" @class(['rounded-lg px-3 py-1.5', 'bg-white text-slate-900 shadow-sm' => request('show', 'active') === $k, 'text-slate-600' => request('show', 'active') !== $k])>{{ $l }}</a>
                    @endforeach
                </div>
                <span class="text-sm text-slate-500"><span data-list-count>{{ $suppliers->count() }}</span> of {{ $suppliers->count() }}</span>
            </div>

            <ul id="supplier-rows" class="divide-y divide-slate-100">
                @forelse ($suppliers as $s)
                    <li data-filter-text="{{ strtolower(implode(' ', [$s->name, $s->contact_person, $s->phone, $s->email, $s->kra_pin, $s->address])) }}">
                        <a href="{{ route('admin.inventory.suppliers.show', $s) }}" class="flex flex-wrap items-center justify-between gap-3 px-5 py-3.5 hover:bg-slate-50">
                            <span class="flex min-w-0 items-center gap-3">
                                <span class="grid size-10 shrink-0 place-items-center rounded-xl bg-brand-50 font-semibold text-brand-700">{{ mb_strtoupper(mb_substr($s->name, 0, 1)) }}</span>
                                <span class="min-w-0">
                                    <span @class(['block truncate font-medium', 'text-slate-900' => $s->is_active, 'text-slate-400' => ! $s->is_active])>{{ $s->name }}{{ $s->is_active ? '' : ' · inactive' }}</span>
                                    <span class="block truncate text-xs text-slate-500">{{ collect([$s->contact_person, $s->phone, $s->email])->filter()->implode(' · ') ?: 'No contact details' }}</span>
                                </span>
                            </span>
                            <span class="text-right text-xs text-slate-500">
                                <span class="block font-medium text-slate-700">{{ $s->deliveries }} {{ \Illuminate\Support\Str::plural('delivery', $s->deliveries) }}</span>
                                {{ $s->last_delivery ? 'Last '.\Illuminate\Support\Carbon::parse($s->last_delivery)->format('j M Y') : 'None yet' }}
                            </span>
                        </a>
                    </li>
                @empty
                    <li class="px-5 py-10 text-center text-sm text-slate-500">No suppliers yet – add your first on the right.</li>
                @endforelse
                <li class="hidden px-5 py-8 text-center text-sm text-slate-500" data-list-empty>No supplier matches your search.</li>
            </ul>
        </section>

        <aside class="self-start">
            <form method="POST" action="{{ route('admin.inventory.suppliers.store') }}" class="card space-y-4 p-5">
                @csrf
                <h2 class="flex items-center gap-2 font-sans text-base font-semibold text-slate-900"><span class="grid size-7 place-items-center rounded-lg bg-brand-50 text-brand-700"><x-icon name="plus" class="size-4" /></span> Add supplier</h2>
                @include('admin.inventory.suppliers.fields', ['s' => new \App\Models\Supplier()])
                <button class="btn-primary w-full" data-loading-text="Adding…"><x-icon name="plus" class="size-4" /> Add supplier</button>
                <p class="text-xs text-slate-500">Suppliers typed when receiving stock are also added here automatically.</p>
            </form>
        </aside>
    </div>
@endsection
