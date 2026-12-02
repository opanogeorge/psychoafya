{{-- One chosen diagnosis. $i = index, $d = ['code','name','type','certainty'] --}}
<div class="flex flex-wrap items-center gap-2 rounded-xl border border-slate-200 bg-white p-2.5 pl-3 sm:flex-nowrap" data-dx-row>
    <input type="hidden" name="diagnoses[{{ $i }}][code]" value="{{ $d['code'] ?? '' }}" data-dx-code>
    <span @class(['shrink-0 rounded-lg px-2 py-1 font-mono text-xs font-semibold', 'bg-brand-50 text-brand-800' => filled($d['code'] ?? ''), 'bg-slate-100 text-slate-500' => blank($d['code'] ?? '')]) data-dx-code-label>{{ filled($d['code'] ?? '') ? $d['code'] : 'Free text' }}</span>
    <input name="diagnoses[{{ $i }}][name]" value="{{ $d['name'] ?? '' }}" aria-label="Diagnosis"
           class="min-w-0 flex-1 rounded-lg border-0 bg-transparent px-1 py-1 text-sm font-medium text-slate-900 focus:bg-slate-50 focus:outline-none focus:ring-2 focus:ring-brand-100" data-dx-name>
    <select name="diagnoses[{{ $i }}][type]" aria-label="Primary or secondary"
            class="rounded-lg border border-slate-200 bg-white py-1.5 pl-2 pr-7 text-xs text-slate-700 focus:border-brand-500 focus:outline-none" data-dx-type>
        <option value="primary" @selected(($d['type'] ?? '') === 'primary')>Primary</option>
        <option value="secondary" @selected(($d['type'] ?? 'secondary') !== 'primary')>Secondary</option>
    </select>
    <select name="diagnoses[{{ $i }}][certainty]" aria-label="Certainty"
            class="rounded-lg border border-slate-200 bg-white py-1.5 pl-2 pr-7 text-xs text-slate-700 focus:border-brand-500 focus:outline-none">
        @foreach (\App\Support\Clinical::CERTAINTY as $k => $l)
            <option value="{{ $k }}" @selected(($d['certainty'] ?? 'provisional') === $k)>{{ $l }}</option>
        @endforeach
    </select>
    <button type="button" class="grid size-8 shrink-0 place-items-center rounded-lg text-slate-400 hover:bg-rose-50 hover:text-rose-600" data-dx-remove aria-label="Remove diagnosis">
        <x-icon name="x" class="size-4" />
    </button>
</div>
