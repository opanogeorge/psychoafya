@extends('layouts.portal')

@section('title', 'Partner pharmacies')

@section('actions')
    <a href="{{ route('pharmacies.apply') }}" target="_blank" class="btn-secondary btn-sm">Application form</a>
@endsection

@section('content')
    <div class="max-w-6xl space-y-5">
        <div class="flex flex-wrap gap-2 text-sm">
            @foreach (['' => 'All'] + collect(\App\Models\PartnerPharmacy::STATUSES)->map(fn ($s) => $s[0])->all() as $k => $l)
                <a href="{{ route('admin.pharmacies.index', array_filter(['status' => $k, 'county' => request('county'), 'q' => request('q')])) }}"
                   class="rounded-full px-3 py-1.5 font-medium ring-1 ring-inset {{ request('status', '') === $k ? 'bg-brand-700 text-white ring-brand-700' : 'bg-white text-slate-700 ring-slate-200 hover:bg-slate-50' }}">
                    {{ $l }}@if ($k !== '' && ($counts[$k] ?? 0)) <span class="ml-1 opacity-75">{{ $counts[$k] }}</span>@endif
                </a>
            @endforeach
        </div>

        <form method="GET" class="card flex flex-wrap items-end gap-3 p-4">
            <input type="hidden" name="status" value="{{ request('status') }}">
            <div class="min-w-64 flex-1"><label for="q" class="label">Search</label><input id="q" name="q" value="{{ request('q') }}" class="input" placeholder="Name, town, licence or pharmacist"></div>
            <div>
                <label for="county" class="label">County</label>
                <select id="county" name="county" class="input">
                    <option value="">All counties</option>
                    @foreach ($counties as $c)<option value="{{ $c }}" @selected(request('county') === $c)>{{ $c }}</option>@endforeach
                </select>
            </div>
            <button class="btn-primary">Filter</button>
        </form>

        <section class="card overflow-hidden">
            <div class="overflow-x-auto">
                <table class="w-full text-left text-sm">
                    <thead class="bg-slate-50 text-xs uppercase tracking-wide text-slate-500">
                        <tr><th class="px-5 py-3 font-medium">Pharmacy</th><th class="px-3 py-3 font-medium">Location</th><th class="px-3 py-3 font-medium">Licence</th><th class="px-3 py-3 font-medium">Prescriptions</th><th class="px-3 py-3 font-medium">Status</th><th class="px-5 py-3"></th></tr>
                    </thead>
                    <tbody class="divide-y divide-slate-100">
                        @forelse ($pharmacies as $p)
                            <tr class="align-top">
                                <td class="px-5 py-3"><a href="{{ route('admin.pharmacies.show', $p) }}" class="font-medium text-slate-900 hover:text-brand-700">{{ $p->name }}</a><span class="block text-xs text-slate-500">{{ $p->pharmacist_name }} · {{ $p->phone }}</span></td>
                                <td class="px-3 py-3 text-slate-700">{{ $p->town }}<span class="block text-xs text-slate-500">{{ $p->county }}</span></td>
                                <td class="px-3 py-3 text-xs"><span class="font-mono">{{ $p->licence_no }}</span><span class="block {{ $p->licenceExpired() ? 'font-medium text-rose-600' : 'text-slate-500' }}">{{ $p->licence_expires_on ? ($p->licenceExpired() ? 'Expired ' : 'to ').$p->licence_expires_on->format('j M Y') : '—' }}</span></td>
                                <td class="px-3 py-3 text-slate-700">{{ $p->prescriptions_count }}<span class="block text-xs text-slate-500">{{ $p->dispensed_count }} dispensed</span></td>
                                <td class="px-3 py-3"><span class="inline-flex rounded-full px-2 py-0.5 text-xs font-medium ring-1 ring-inset {{ $p->status_classes }}">{{ $p->status_label }}</span></td>
                                <td class="px-5 py-3 text-right"><a href="{{ route('admin.pharmacies.show', $p) }}" class="text-sm font-medium text-brand-700 hover:underline">{{ $p->status === 'pending' ? 'Review' : 'Open' }}</a></td>
                            </tr>
                        @empty
                            <tr><td colspan="6" class="px-6 py-12 text-center text-sm text-slate-500">No pharmacies yet. Share the application link: <a href="{{ route('pharmacies.apply') }}" target="_blank" class="text-brand-700 underline">{{ route('pharmacies.apply') }}</a></td></tr>
                        @endforelse
                    </tbody>
                </table>
            </div>
        </section>
        {{ $pharmacies->links() }}
    </div>
@endsection
