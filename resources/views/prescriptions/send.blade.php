@extends('layouts.portal')

@section('title', 'Send prescription to a pharmacy')

@section('actions')
    <a href="{{ $backUrl }}" class="btn-secondary btn-sm">Back to appointment</a>
@endsection

@section('content')
    @php
        $a = $rx->appointment;
        $groups = $pharmacies->groupBy('distance_label');
    @endphp
    <div class="max-w-5xl space-y-5">
        <section class="card p-5">
            <div class="flex flex-wrap items-start justify-between gap-4">
                <div>
                    <p class="font-mono text-lg font-semibold text-slate-900">{{ $rx->code }}</p>
                    <p class="text-sm text-slate-600">{{ $a?->full_name }} · {{ $a?->phone }} · {{ count($rx->dispensableItems()) }} item(s) to buy · valid until {{ $rx->expires_at->format('j M Y') }}</p>
                </div>
                @if ($rx->pharmacy)
                    @php $ps = $rx->pharmacyState(); @endphp
                    <div class="text-right text-sm">
                        <p class="text-slate-500">Currently with</p>
                        <p class="font-medium text-slate-900">{{ $rx->pharmacy->name }}, {{ $rx->pharmacy->town }}</p>
                        <span class="mt-1 inline-flex rounded-full px-2 py-0.5 text-xs font-medium ring-1 ring-inset {{ $ps[1] }}">{{ $ps[0] }}</span>
                    </div>
                @endif
            </div>
            <ul class="mt-4 flex flex-wrap gap-2 text-xs">
                @foreach ($rx->dispensableItems() as $i)
                    <li class="rounded-full bg-slate-100 px-3 py-1 text-slate-700">{{ $i['drug'] }} {{ $i['dose'] }}</li>
                @endforeach
            </ul>
            @unless ($rx->canBeSent())
                <p class="mt-4 rounded-xl bg-amber-50 p-3 text-sm text-amber-900">This prescription can’t be sent now – it is {{ $rx->isValid() ? 'already being prepared by the pharmacy' : 'no longer valid' }}.</p>
            @endunless
        </section>

        <form method="GET" class="card grid gap-3 p-4 sm:grid-cols-[1fr_1fr_1fr_auto] sm:items-end">
            <div>
                <label for="county" class="label">Patient's county</label>
                <select id="county" name="county" class="input">
                    <option value="">Not known</option>
                    @foreach ($counties as $c)<option value="{{ $c }}" @selected($county === $c)>{{ $c }}</option>@endforeach
                </select>
            </div>
            <div><label for="town" class="label">Town / area</label><input id="town" name="town" value="{{ $town }}" class="input" placeholder="e.g. Kondele"></div>
            <div><label for="q" class="label">Search pharmacy</label><input id="q" name="q" value="{{ request('q') }}" class="input" placeholder="Name or place"></div>
            <button class="btn-secondary">Find nearby</button>
        </form>

        @if ($pharmacies->isEmpty())
            <section class="card p-10 text-center text-sm text-slate-500">
                No approved partner pharmacies{{ request('q') ? ' match your search' : ' yet' }}.
                Pharmacies can apply at <a href="{{ route('pharmacies.apply') }}" target="_blank" class="font-medium text-brand-700 underline">{{ route('pharmacies.apply') }}</a>.
                The patient can still take the code <span class="font-mono">{{ $rx->code }}</span> to any pharmacy.
            </section>
        @else
            <form method="POST" action="{{ route('rx.send.store', $rx) }}" class="space-y-5">
                @csrf
                <input type="hidden" name="county" value="{{ $county }}">
                <input type="hidden" name="town" value="{{ $town }}">
                @error('partner_pharmacy_id') <p class="rounded-xl bg-rose-50 p-3 text-sm text-rose-700">{{ $message }}</p> @enderror

                @foreach ($groups as $label => $list)
                    <section>
                        <h3 class="mb-2 flex items-center gap-2 text-xs font-semibold uppercase tracking-wide text-slate-500"><x-icon name="map-pin" class="size-4" /> {{ $label }} <span class="font-normal normal-case">({{ $list->count() }})</span></h3>
                        <div class="grid gap-3 md:grid-cols-2">
                            @foreach ($list as $p)
                                <label class="flex cursor-pointer gap-3 rounded-2xl border border-slate-200 bg-white p-4 text-sm transition hover:border-brand-300 has-[:checked]:border-brand-500 has-[:checked]:bg-brand-50 has-[:checked]:ring-2 has-[:checked]:ring-brand-500/20">
                                    <input type="radio" name="partner_pharmacy_id" value="{{ $p->id }}" class="mt-1 size-4 accent-brand-700" @checked((int) old('partner_pharmacy_id', $loop->parent->first && $loop->first && ! $rx->partner_pharmacy_id ? $p->id : $rx->partner_pharmacy_id) === $p->id)>
                                    <span class="min-w-0 flex-1">
                                        <span class="flex flex-wrap items-center gap-2">
                                            <span class="font-semibold text-slate-900">{{ $p->name }}</span>
                                            @if ((int) $rx->partner_pharmacy_id === $p->id)<span class="rounded-full bg-brand-100 px-2 py-0.5 text-[11px] font-medium text-brand-800">Current</span>@endif
                                            @if ($p->delivers)<span class="rounded-full bg-emerald-50 px-2 py-0.5 text-[11px] font-medium text-emerald-700 ring-1 ring-inset ring-emerald-600/20">Delivers</span>@endif
                                        </span>
                                        <span class="mt-0.5 block text-slate-600">{{ $p->town }}, {{ $p->county }}{{ $p->address ? ' · '.$p->address : '' }}</span>
                                        <span class="mt-1 block text-xs text-slate-500">{{ $p->phone }}{{ $p->opening_hours ? ' · '.$p->opening_hours : '' }}{{ $p->served_count ? ' · '.$p->served_count.' dispensed for us' : '' }}</span>
                                    </span>
                                </label>
                            @endforeach
                        </div>
                    </section>
                @endforeach

                <div class="sticky bottom-[4.5rem] z-10 flex flex-wrap items-center justify-between gap-3 rounded-2xl border border-slate-200 bg-white/95 p-4 shadow-lg backdrop-blur lg:bottom-4">
                    <p class="text-xs text-slate-500">The pharmacy gets it in its portal (with email &amp; SMS). The patient is told where to collect.</p>
                    <button class="btn-primary" @disabled(! $rx->canBeSent())><x-icon name="send" class="size-4" /> {{ $rx->partner_pharmacy_id ? 'Send to this pharmacy instead' : 'Send prescription' }}</button>
                </div>
            </form>
        @endif
    </div>
@endsection
