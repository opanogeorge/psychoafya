@extends('layouts.portal')

@section('title', $medicine->exists ? 'Edit '.$medicine->display_name : 'Add medicine')

@section('actions')
    <a href="{{ $medicine->exists ? route('admin.inventory.show', $medicine) : route('admin.inventory.index') }}" class="btn-secondary btn-sm">&larr; Back</a>
@endsection

@section('content')
    <form method="POST" action="{{ $medicine->exists ? route('admin.inventory.update', $medicine) : route('admin.inventory.store') }}" class="max-w-4xl space-y-6">
        @csrf
        @if ($medicine->exists) @method('PUT') @endif

        @if ($errors->any())
            <div class="rounded-2xl border border-rose-200 bg-rose-50 p-4 text-sm text-rose-800">
                <ul class="list-disc pl-5">@foreach ($errors->all() as $e)<li>{{ $e }}</li>@endforeach</ul>
            </div>
        @endif

        <section class="card p-6">
            <h2 class="font-sans text-base font-semibold text-slate-900">Medicine details</h2>
            <div class="mt-4 grid gap-4 sm:grid-cols-2 lg:grid-cols-3">
                <div class="lg:col-span-2" data-suggest="drug-list">
                    <label for="name" class="label">Name <span class="text-rose-600">*</span></label>
                    <div class="relative">
                        <input id="name" name="name" value="{{ old('name', $medicine->name) }}" required autocomplete="off" class="input" placeholder="e.g. Sertraline" data-suggest-input>
                        <div class="absolute inset-x-0 top-full z-30 mt-1 hidden max-h-56 overflow-y-auto rounded-xl border border-slate-200 bg-white p-1 shadow-xl" data-suggest-panel></div>
                    </div>
                    <script type="application/json" id="drug-list">@json(\App\Support\Clinical::DRUGS)</script>
                </div>
                <div>
                    <label for="strength" class="label">Strength</label>
                    <input id="strength" name="strength" value="{{ old('strength', $medicine->strength) }}" class="input" placeholder="e.g. 50 mg, 5 mg/ml">
                </div>
                <div>
                    <label for="generic_name" class="label">Generic name / brand</label>
                    <input id="generic_name" name="generic_name" value="{{ old('generic_name', $medicine->generic_name) }}" class="input">
                </div>
                <div>
                    <label for="form" class="label">Form</label>
                    <select id="form" name="form" class="input">
                        @foreach (\App\Models\Medicine::FORMS as $k => $l)<option value="{{ $k }}" @selected(old('form', $medicine->form) === $k)>{{ $l }}</option>@endforeach
                    </select>
                </div>
                <div>
                    <label for="unit" class="label">Counted in</label>
                    <select id="unit" name="unit" class="input">
                        @foreach (\App\Models\Medicine::UNITS as $k => $l)<option value="{{ $k }}" @selected(old('unit', $medicine->unit) === $k)>{{ ucfirst($l) }}</option>@endforeach
                    </select>
                </div>
                <div>
                    <div class="flex items-center justify-between">
                        <label for="category" class="label">Category</label>
                        <a href="{{ route('admin.inventory.categories.index') }}" target="_blank" class="mb-1.5 text-xs font-medium text-brand-700 hover:underline">Manage</a>
                    </div>
                    <div class="relative" data-combo="category-list" data-combo-add="category">
                        <input id="category" name="category" value="{{ old('category', $medicine->category) }}" autocomplete="off" class="input pr-9" placeholder="Search or add…" data-combo-input>
                        <x-icon name="search" class="pointer-events-none absolute right-3 top-1/2 size-4 -translate-y-1/2 text-slate-400" />
                        <div class="absolute inset-x-0 top-full z-30 mt-1 hidden max-h-64 overflow-y-auto rounded-xl border border-slate-200 bg-white p-1 shadow-xl" data-combo-panel></div>
                    </div>
                    <script type="application/json" id="category-list">@json(\App\Models\MedicineCategory::names())</script>
                </div>
                <div>
                    <label for="code" class="label">Code / barcode</label>
                    <input id="code" name="code" value="{{ old('code', $medicine->code) }}" class="input">
                </div>
                <div>
                    <label for="reorder_level" class="label">Reorder level <span class="text-rose-600">*</span></label>
                    <input id="reorder_level" type="number" min="0" name="reorder_level" value="{{ old('reorder_level', $medicine->reorder_level ?? 0) }}" class="input" required>
                    <p class="mt-1 text-xs text-slate-500">Shown as <em>Low stock</em> at or below this.</p>
                </div>
                <div>
                    <label for="unit_cost" class="label">Unit cost ({{ config('psychoafia.currency') }})</label>
                    <input id="unit_cost" type="number" step="0.01" min="0" name="unit_cost" value="{{ old('unit_cost', $medicine->unit_cost) }}" class="input">
                </div>
                <div>
                    <label for="unit_price" class="label">Selling price ({{ config('psychoafia.currency') }})</label>
                    <input id="unit_price" type="number" step="0.01" min="0" name="unit_price" value="{{ old('unit_price', $medicine->unit_price) }}" class="input">
                </div>
                <div class="sm:col-span-2 lg:col-span-3">
                    <label for="notes" class="label">Notes</label>
                    <textarea id="notes" name="notes" rows="2" class="input" placeholder="Storage, controlled drug, etc.">{{ old('notes', $medicine->notes) }}</textarea>
                </div>
            </div>
            <label class="mt-4 flex items-center gap-2 text-sm text-slate-700">
                <input type="checkbox" name="is_active" value="1" class="size-4 accent-brand-700" @checked(old('is_active', $medicine->is_active ?? true))>
                Active – doctors can prescribe it from stock
            </label>
        </section>

        @unless ($medicine->exists)
            <section class="card p-6">
                <h2 class="font-sans text-base font-semibold text-slate-900">Opening stock <span class="font-normal text-slate-400">(optional)</span></h2>
                <p class="mt-1 text-sm text-slate-500">How much you have on the shelf today. You can add more batches later.</p>
                <div class="mt-4 grid gap-4 sm:grid-cols-2 lg:grid-cols-4">
                    <div>
                        <label for="opening_quantity" class="label">Quantity</label>
                        <input id="opening_quantity" type="number" min="1" name="opening_quantity" value="{{ old('opening_quantity') }}" class="input">
                    </div>
                    <div>
                        <label for="opening_batch" class="label">Batch no.</label>
                        <input id="opening_batch" name="opening_batch" value="{{ old('opening_batch') }}" class="input">
                    </div>
                    <div>
                        <label for="opening_expiry" class="label">Expiry date</label>
                        <input id="opening_expiry" type="date" name="opening_expiry" value="{{ old('opening_expiry') }}" class="input">
                    </div>
                    <div>
                        <label for="opening_supplier" class="label">Supplier</label>
                        <div class="relative" data-combo="supplier-list" data-combo-add="supplier">
                            <input id="opening_supplier" name="opening_supplier" value="{{ old('opening_supplier') }}" autocomplete="off" class="input pr-9" placeholder="Search or add…" data-combo-input>
                            <x-icon name="search" class="pointer-events-none absolute right-3 top-1/2 size-4 -translate-y-1/2 text-slate-400" />
                            <div class="absolute inset-x-0 top-full z-30 mt-1 hidden max-h-60 overflow-y-auto rounded-xl border border-slate-200 bg-white p-1 shadow-xl" data-combo-panel></div>
                        </div>
                        <script type="application/json" id="supplier-list">@json(\App\Models\Supplier::names())</script>
                    </div>
                </div>
            </section>
        @endunless

        <div class="flex justify-end"><button class="btn-primary" data-loading-text="Saving…">{{ $medicine->exists ? 'Save changes' : 'Add medicine' }}</button></div>
    </form>
@endsection
