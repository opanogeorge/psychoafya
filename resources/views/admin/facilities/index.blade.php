@extends('layouts.portal')

@section('title', 'Clinics & facilities')

@section('actions')
    <a href="{{ route('clinics.index') }}" target="_blank" class="btn-secondary btn-sm">View public page</a>
    @can('facilities.manage')<a href="{{ route('admin.facilities.create') }}" class="btn-primary btn-sm"><x-icon name="plus" class="size-4" /> Add facility</a>@endcan
@endsection

@section('content')
    <div class="max-w-6xl space-y-5">
        <div class="flex flex-wrap gap-2 text-sm">
            @foreach (['' => 'All'] + collect(\App\Models\Facility::STATUSES)->map(fn ($s) => $s[0])->all() as $k => $l)
                <a href="{{ route('admin.facilities.index', array_filter(['status' => $k, 'county' => request('county'), 'q' => request('q')])) }}"
                   class="rounded-full px-3 py-1.5 font-medium ring-1 ring-inset {{ (string) $status === (string) $k ? 'bg-brand-700 text-white ring-brand-700' : 'bg-white text-slate-700 ring-slate-200 hover:bg-slate-50' }}">
                    {{ $l }}@if ($k !== '' && ($counts[$k] ?? 0))<span class="ml-1 opacity-75">{{ $counts[$k] }}</span>@endif
                </a>
            @endforeach
        </div>

        <form method="GET" class="card flex flex-wrap items-end gap-3 p-4">
            <input type="hidden" name="status" value="{{ $status }}">
            <div class="min-w-56 flex-1"><label class="label" for="q">Search</label><input id="q" name="q" value="{{ request('q') }}" class="input" placeholder="Name or town"></div>
            <div><label class="label" for="county">County</label><select id="county" name="county" class="input"><option value="">All</option>@foreach ($counties as $c)<option value="{{ $c }}" @selected(request('county') === $c)>{{ $c }}</option>@endforeach</select></div>
            <button class="btn-primary">Filter</button>
        </form>

        <div class="space-y-3">
            @forelse ($facilities as $f)
                <article class="card p-5">
                    <div class="flex flex-wrap items-start justify-between gap-3">
                        <div>
                            <p class="font-semibold text-slate-900">{{ $f->name }} @if ($f->is_ours)<span class="ml-1 rounded-full bg-brand-700 px-2 py-0.5 text-[11px] font-semibold text-white">Our clinic</span>@endif</p>
                            <p class="text-sm text-slate-600">{{ $f->type_label }} · {{ $f->location }}{{ $f->address ? ' · '.$f->address : '' }}</p>
                            <p class="mt-1 text-xs text-slate-500">{{ $f->phone ?: 'No phone' }}{{ $f->email ? ' · '.$f->email : '' }}{{ $f->opening_hours ? ' · '.$f->opening_hours : '' }}{{ $f->latitude ? ' · has map location' : '' }}</p>
                            @if ($f->services)<p class="mt-2 max-w-3xl text-sm text-slate-600">{{ $f->services }}</p>@endif
                            @if ($f->submitted_name)
                                <p class="mt-2 text-xs text-slate-500">Suggested by <strong>{{ $f->submitted_name }}</strong> ({{ $f->submitted_role }}) · {{ $f->submitted_phone }}{{ $f->submitted_email ? ' · '.$f->submitted_email : '' }} · {{ $f->created_at->format('j M Y') }}</p>
                            @endif
                            @if ($f->reviewed_at)<p class="text-xs text-slate-400">Reviewed by {{ $f->reviewer?->name ?? '—' }}, {{ $f->reviewed_at->format('j M Y') }}{{ $f->review_note ? ' – '.$f->review_note : '' }}</p>@endif
                        </div>
                        <span class="inline-flex rounded-full px-2.5 py-0.5 text-xs font-medium ring-1 ring-inset {{ \App\Models\Facility::STATUSES[$f->status][1] ?? '' }}">{{ \App\Models\Facility::STATUSES[$f->status][0] ?? $f->status }}</span>
                    </div>
                    @can('facilities.manage')
                        <div class="mt-4 flex flex-wrap items-center gap-2 border-t border-slate-100 pt-3 text-sm">
                            @if ($f->status !== 'approved')
                                <form method="POST" action="{{ route('admin.facilities.review', $f) }}">@csrf @method('PATCH')<input type="hidden" name="status" value="approved"><button class="btn-primary btn-sm"><x-icon name="check" class="size-4" /> Verify &amp; list</button></form>
                            @endif
                            @if ($f->status !== 'rejected')
                                <details class="relative">
                                    <summary class="btn-secondary btn-sm cursor-pointer list-none">{{ $f->status === 'approved' ? 'Unlist…' : 'Reject…' }}</summary>
                                    <form method="POST" action="{{ route('admin.facilities.review', $f) }}" class="absolute z-20 mt-2 w-80 space-y-2 rounded-xl border border-slate-200 bg-white p-3 shadow-lg">@csrf @method('PATCH')
                                        <input type="hidden" name="status" value="rejected">
                                        <input name="note" required maxlength="255" class="input text-sm" placeholder="Reason (sent to the person who suggested it)">
                                        <button class="btn-secondary btn-sm w-full">Confirm</button>
                                    </form>
                                </details>
                            @endif
                            <a href="{{ route('admin.facilities.edit', $f) }}" class="btn-ghost btn-sm">Edit</a>
                            <a href="{{ $f->map_url }}" target="_blank" rel="noopener" class="btn-ghost btn-sm">Map</a>
                            <form method="POST" action="{{ route('admin.facilities.destroy', $f) }}" class="ml-auto" data-confirm="Remove {{ $f->name }} permanently?">@csrf @method('DELETE')<button class="text-xs font-medium text-rose-600 hover:underline">Remove</button></form>
                        </div>
                    @endcan
                </article>
            @empty
                <div class="card p-10 text-center text-sm text-slate-500">No facilities yet. Add the clinic’s own branches, or share <a href="{{ route('clinics.create') }}" target="_blank" class="text-brand-700 underline">{{ route('clinics.create') }}</a>.</div>
            @endforelse
        </div>
        {{ $facilities->links() }}
    </div>
@endsection
