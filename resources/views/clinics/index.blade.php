@extends('layouts.app')

@section('title', 'Our clinics')
@section('description', 'Find mental health clinics and facilities near you.')

@section('content')
    @include('partials.page-header', [
        'eyebrow' => 'Our clinics',
        'title' => 'Mental health care near you',
        'intro' => 'Find our clinics and other verified mental health facilities in your area.',
    ])

    <section class="py-10 lg:py-12">
        <div class="container-site space-y-6">
            @if (session('status'))
                <p class="rounded-xl bg-emerald-50 px-4 py-3 text-sm text-emerald-800">{{ session('status') }}</p>
            @endif

            <form method="GET" class="card grid gap-3 p-4 sm:grid-cols-2 lg:grid-cols-[1fr_1fr_1fr_1.2fr_auto_auto] lg:items-end" data-clinic-search>
                <div>
                    <label for="county" class="label">County</label>
                    <select id="county" name="county" class="input">
                        <option value="">Any county</option>
                        @foreach ($counties as $c)<option value="{{ $c }}" @selected($county === $c)>{{ $c }}</option>@endforeach
                    </select>
                </div>
                <div><label for="town" class="label">Town / area</label><input id="town" name="town" value="{{ $town }}" class="input" placeholder="e.g. Kondele"></div>
                <div>
                    <label for="type" class="label">Type</label>
                    <select id="type" name="type" class="input">
                        <option value="">All types</option>
                        @foreach (\App\Models\Facility::TYPES as $k => $l)<option value="{{ $k }}" @selected(request('type') === $k)>{{ $l }}</option>@endforeach
                    </select>
                </div>
                <div><label for="q" class="label">Search</label><input id="q" name="q" value="{{ request('q') }}" class="input" placeholder="Name or service, e.g. counselling"></div>
                <input type="hidden" name="lat" value="{{ request('lat') }}" data-lat>
                <input type="hidden" name="lng" value="{{ request('lng') }}" data-lng>
                <button class="btn-primary">Search</button>
                <button type="button" class="btn-secondary" data-near-me><x-icon name="locate" class="size-4" /> Near me</button>
                <p class="text-xs text-slate-500 sm:col-span-2 lg:col-span-6" data-near-msg>{{ $located ? 'Sorted by distance from your current location.' : '“Near me” uses your phone or browser location only to sort the list – it isn’t saved.' }}</p>
            </form>

            @if ($facilities->isEmpty())
                <div class="card p-10 text-center">
                    <p class="text-slate-600">{{ $searched || request('q') || request('type') ? 'No verified facilities match your search yet.' : 'Facilities will be listed here soon.' }}</p>
                    <a href="{{ route('clinics.create') }}" class="btn-secondary mt-5">Know a facility? Add it</a>
                </div>
            @else
                <div class="grid gap-4 md:grid-cols-2 xl:grid-cols-3">
                    @foreach ($facilities as $f)
                        <article class="card flex flex-col p-5">
                            <div class="flex items-start justify-between gap-3">
                                <div>
                                    <h2 class="text-lg font-semibold text-slate-900">{{ $f->name }}</h2>
                                    <p class="text-sm text-slate-500">{{ $f->type_label }}</p>
                                </div>
                                @if ($f->is_ours)
                                    <span class="shrink-0 rounded-full bg-brand-700 px-2.5 py-0.5 text-xs font-semibold text-white">Our clinic</span>
                                @else
                                    <span class="shrink-0 inline-flex items-center gap-1 rounded-full bg-emerald-50 px-2 py-0.5 text-[11px] font-medium text-emerald-700 ring-1 ring-inset ring-emerald-600/20"><x-icon name="check" class="size-3" /> Verified</span>
                                @endif
                            </div>
                            <p class="mt-3 flex items-start gap-2 text-sm text-slate-700"><x-icon name="map-pin" class="mt-0.5 size-4 shrink-0 text-brand-600" />
                                <span>{{ $f->location }}@if ($f->address)<span class="block text-slate-500">{{ $f->address }}</span>@endif</span>
                            </p>
                            @if ($f->distance_km !== null)
                                <p class="mt-1 text-xs font-semibold text-brand-700">About {{ $f->distance_km < 1 ? 'less than 1' : number_format($f->distance_km, $f->distance_km < 10 ? 1 : 0) }} km away</p>
                            @elseif ($searched && $f->rank <= 2)
                                <p class="mt-1 text-xs font-semibold text-brand-700">{{ $f->rank === 1 ? 'In your area' : 'In your county' }}</p>
                            @elseif ($searched && $f->rank === 3)
                                <p class="mt-1 text-xs font-medium text-slate-500">Neighbouring county</p>
                            @endif
                            @if ($f->services)<p class="mt-3 line-clamp-3 text-sm text-slate-600">{{ $f->services }}</p>@endif
                            <dl class="mt-3 space-y-1 text-sm text-slate-600">
                                @if ($f->opening_hours)<div><dt class="sr-only">Hours</dt><dd>🕒 {{ $f->opening_hours }}</dd></div>@endif
                            </dl>
                            <div class="mt-auto flex flex-wrap gap-2 pt-4">
                                @if ($f->phone)<a href="tel:{{ preg_replace('/\s+/', '', $f->phone) }}" class="btn-secondary btn-sm"><x-icon name="phone" class="size-4" /> {{ $f->phone }}</a>@endif
                                <a href="{{ $f->map_url }}" target="_blank" rel="noopener" class="btn-secondary btn-sm"><x-icon name="map-pin" class="size-4" /> Directions</a>
                                @if ($f->is_ours)<a href="{{ route('appointments.create') }}" class="btn-primary btn-sm">Book</a>@endif
                            </div>
                        </article>
                    @endforeach
                </div>
            @endif

            <div class="flex flex-wrap items-center justify-between gap-4 rounded-2xl border border-dashed border-brand-300 bg-brand-50/50 p-6">
                <div>
                    <p class="font-semibold text-slate-900">Know a mental health facility that isn’t listed?</p>
                    <p class="text-sm text-slate-600">Add it – our team verifies every facility before it appears here.</p>
                </div>
                <a href="{{ route('clinics.create') }}" class="btn-primary">Add a facility</a>
            </div>
        </div>
    </section>
@endsection
