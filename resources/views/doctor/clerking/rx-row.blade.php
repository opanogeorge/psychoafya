{{-- One prescription line. $i = index, $rx = [medicine_id, drug, dose, route, frequency, duration, instructions, quantity, dispense] --}}
@php
    $rxDispensed = (int) ($rx['dispensed'] ?? 0);
    $rxFromStock = ! empty($rx['medicine_id']);
@endphp
<div class="rounded-xl border border-slate-200 bg-white p-3" data-rx-row>
    <input type="hidden" name="prescriptions[{{ $i }}][medicine_id]" value="{{ $rx['medicine_id'] ?? '' }}" data-rx-medicine>
    <div class="grid grid-cols-2 gap-2 lg:grid-cols-[minmax(0,2.2fr)_minmax(0,1fr)_minmax(0,1.4fr)_minmax(0,1.1fr)_minmax(0,1fr)_32px]">
        <div class="relative col-span-2 lg:col-span-1" data-rx-drug>
            <label class="mb-1 block text-[11px] font-medium uppercase tracking-wide text-slate-500">Medicine</label>
            <input name="prescriptions[{{ $i }}][drug]" value="{{ $rx['drug'] ?? '' }}" autocomplete="off" class="input px-3 py-2 text-sm font-medium" placeholder="Type to search clinic stock…" aria-label="Medicine" data-rx-drug-input>
            <div class="absolute inset-x-0 top-full z-30 mt-1 hidden max-h-72 overflow-y-auto rounded-xl border border-slate-200 bg-white p-1 shadow-xl" data-rx-drug-panel></div>
        </div>
        <div>
            <label class="mb-1 block text-[11px] font-medium uppercase tracking-wide text-slate-500">Dose</label>
            <input name="prescriptions[{{ $i }}][dose]" value="{{ $rx['dose'] ?? '' }}" class="input px-3 py-2 text-sm" placeholder="e.g. 50 mg" aria-label="Dose">
        </div>
        <div>
            <label class="mb-1 block text-[11px] font-medium uppercase tracking-wide text-slate-500">How often</label>
            <select name="prescriptions[{{ $i }}][frequency]" class="input px-2 py-2 text-sm" aria-label="How often">
                <option value="">Choose…</option>
                @foreach (\App\Support\Clinical::FREQUENCIES as $k => [$short, $long])
                    <option value="{{ $k }}" @selected(($rx['frequency'] ?? '') === $k)>{{ $short }} – {{ $long }}</option>
                @endforeach
            </select>
        </div>
        <div>
            <label class="mb-1 block text-[11px] font-medium uppercase tracking-wide text-slate-500">Route</label>
            <select name="prescriptions[{{ $i }}][route]" class="input px-2 py-2 text-sm" aria-label="Route">
                @foreach (\App\Support\Clinical::ROUTES as $k => $l)
                    <option value="{{ $k }}" @selected(($rx['route'] ?? 'oral') === $k)>{{ $l }}</option>
                @endforeach
            </select>
        </div>
        <div>
            <label class="mb-1 block text-[11px] font-medium uppercase tracking-wide text-slate-500">Duration</label>
            <input name="prescriptions[{{ $i }}][duration]" value="{{ $rx['duration'] ?? '' }}" class="input px-3 py-2 text-sm" placeholder="e.g. 1 month" aria-label="Duration">
        </div>
        <button type="button" class="grid size-8 place-items-center self-end justify-self-end rounded-lg text-slate-400 hover:bg-rose-50 hover:text-rose-600" data-rx-remove aria-label="Remove medicine"><x-icon name="x" class="size-4" /></button>
    </div>

    <div class="mt-2 grid gap-2 lg:grid-cols-[minmax(0,1fr)_auto]">
        <input name="prescriptions[{{ $i }}][instructions]" value="{{ $rx['instructions'] ?? '' }}" class="input px-3 py-2 text-sm" placeholder="Instructions for the patient, e.g. After breakfast" aria-label="Instructions">

        {{-- Clinic stock --}}
        <div @class(['flex flex-wrap items-center gap-2 rounded-xl bg-slate-50 px-3 py-1.5 text-sm', 'hidden' => ! $rxFromStock]) data-rx-stock>
            <span class="text-xs font-medium text-slate-600" data-rx-stock-badge></span>
            <label class="flex items-center gap-1.5 text-xs text-slate-700">
                Qty
                <input type="number" min="1" name="prescriptions[{{ $i }}][quantity]" value="{{ $rx['quantity'] ?? '' }}" class="w-20 rounded-lg border border-slate-300 px-2 py-1 text-sm focus:border-brand-500 focus:outline-none" aria-label="Quantity to dispense" data-rx-qty>
                <span data-rx-unit>{{ $rx['unit'] ?? '' }}</span>
            </label>
            <label class="flex items-center gap-1.5 text-xs text-slate-700">
                <input type="checkbox" name="prescriptions[{{ $i }}][dispense]" value="1" class="size-4 accent-brand-700" @checked(! empty($rx['dispense'])) data-rx-dispense>
                Give from clinic stock
            </label>
        </div>
    </div>
    <p class="mt-1.5 hidden text-xs" data-rx-note></p>
    @if ($rxDispensed > 0)
        <p class="mt-1.5 text-xs font-medium text-emerald-700">✓ {{ $rxDispensed }} given from clinic stock</p>
    @elseif (($rx['stock_note'] ?? '') === 'insufficient')
        <p class="mt-1.5 text-xs font-medium text-amber-700">Not enough stock when signed – patient to get it from a pharmacy.</p>
    @endif
</div>
