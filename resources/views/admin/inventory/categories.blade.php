@extends('layouts.portal')

@section('title', 'Medicine categories')

@section('actions')
    <a href="{{ route('admin.inventory.index') }}" class="btn-secondary btn-sm">&larr; Inventory</a>
@endsection

@section('content')
    <div class="grid max-w-5xl gap-6 lg:grid-cols-[minmax(0,1fr)_320px]">
        <section class="card overflow-hidden">
            <div class="flex flex-wrap items-center justify-between gap-3 border-b border-slate-100 px-5 py-4">
                <div class="relative min-w-56 flex-1">
                    <x-icon name="search" class="pointer-events-none absolute left-3.5 top-1/2 size-4 -translate-y-1/2 text-slate-400" />
                    <input type="search" class="input py-2 pl-10" placeholder="Search categories…" autocomplete="off" data-list-filter="#category-rows" aria-label="Search categories">
                </div>
                <span class="text-sm text-slate-500"><span data-list-count>{{ $categories->count() }}</span> of {{ $categories->count() }}</span>
            </div>

            <ul id="category-rows" class="divide-y divide-slate-100">
                @forelse ($categories as $c)
                    <li data-filter-text="{{ strtolower($c->name.' '.$c->description) }}">
                        <details class="group" @if ($errors->any() && (int) old('_category') === $c->id) open @endif>
                            <summary class="flex cursor-pointer list-none items-center justify-between gap-3 px-5 py-3 hover:bg-slate-50">
                                <span class="min-w-0">
                                    <span @class(['block font-medium', 'text-slate-900' => $c->is_active, 'text-slate-400 line-through' => ! $c->is_active])>{{ $c->name }}</span>
                                    @if ($c->description)<span class="block truncate text-xs text-slate-500">{{ $c->description }}</span>@endif
                                </span>
                                <span class="flex shrink-0 items-center gap-3">
                                    <a href="{{ route('admin.inventory.index', ['category' => $c->name, 'status' => 'all']) }}" class="rounded-full bg-slate-100 px-2.5 py-0.5 text-xs text-slate-600 hover:bg-brand-50 hover:text-brand-700" onclick="event.stopPropagation()">{{ $c->medicines_count }} {{ \Illuminate\Support\Str::plural('medicine', $c->medicines_count) }}</a>
                                    @unless ($c->is_active)<span class="text-xs text-slate-400">Hidden</span>@endunless
                                    <x-icon name="pencil" class="size-4 text-slate-400 group-open:text-brand-600" />
                                </span>
                            </summary>
                            <div class="flex flex-wrap items-end gap-3 bg-slate-50 px-5 py-4">
                                <form method="POST" action="{{ route('admin.inventory.categories.update', $c) }}" class="flex flex-1 flex-wrap items-end gap-3">
                                    @csrf @method('PUT')
                                    <input type="hidden" name="_category" value="{{ $c->id }}">
                                    <div class="min-w-40 flex-1"><label class="label text-xs">Name</label><input name="name" value="{{ (int) old('_category') === $c->id ? old('name') : $c->name }}" class="input py-2" required maxlength="60"></div>
                                    <div class="min-w-40 flex-1"><label class="label text-xs">Description</label><input name="description" value="{{ (int) old('_category') === $c->id ? old('description') : $c->description }}" class="input py-2"></div>
                                    <label class="flex items-center gap-2 pb-2.5 text-sm text-slate-700"><input type="checkbox" name="is_active" value="1" class="size-4 accent-brand-700" @checked($c->is_active)> Show</label>
                                    <button class="btn-primary btn-sm">Save</button>
                                </form>
                                <form method="POST" action="{{ route('admin.inventory.categories.destroy', $c) }}" data-confirm="{{ $c->medicines_count ? 'This category is in use, so it will be hidden instead of deleted. Continue?' : 'Delete “'.$c->name.'”?' }}">
                                    @csrf @method('DELETE')
                                    <button class="btn-ghost btn-sm text-rose-600">{{ $c->medicines_count ? 'Hide' : 'Delete' }}</button>
                                </form>
                                @if ((int) old('_category') === $c->id) @error('name') <p class="field-error w-full">{{ $message }}</p> @enderror @endif
                            </div>
                        </details>
                    </li>
                @empty
                    <li class="px-5 py-10 text-center text-sm text-slate-500">No categories yet – add one on the right.</li>
                @endforelse
                <li class="hidden px-5 py-8 text-center text-sm text-slate-500" data-list-empty>No category matches your search.</li>
            </ul>
        </section>

        <aside class="self-start">
            <form method="POST" action="{{ route('admin.inventory.categories.store') }}" class="card space-y-4 p-5">
                @csrf
                <h2 class="flex items-center gap-2 font-sans text-base font-semibold text-slate-900"><span class="grid size-7 place-items-center rounded-lg bg-brand-50 text-brand-700"><x-icon name="plus" class="size-4" /></span> Add category</h2>
                <div>
                    <label for="new_name" class="label">Name</label>
                    <input id="new_name" name="name" value="{{ old('_category') ? '' : old('name') }}" class="input @if (! old('_category')) @error('name') input-error @enderror @endif" required maxlength="60" placeholder="e.g. Antiepileptic">
                    @if (! old('_category')) @error('name') <p class="field-error">{{ $message }}</p> @enderror @endif
                </div>
                <div>
                    <label for="new_description" class="label">Description <span class="font-normal text-slate-400">(optional)</span></label>
                    <input id="new_description" name="description" value="{{ old('_category') ? '' : old('description') }}" class="input">
                </div>
                <button class="btn-primary w-full" data-loading-text="Adding…"><x-icon name="plus" class="size-4" /> Add category</button>
                <p class="text-xs text-slate-500">New categories typed on a medicine are also added here automatically.</p>
            </form>
        </aside>
    </div>
@endsection
