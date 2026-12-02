@extends('layouts.portal')

@section('title', 'Clinician workload')

@section('actions')
    <a href="{{ route('admin.workload.index', ['from' => $from->toDateString(), 'to' => $to->toDateString(), 'export' => 'csv']) }}" class="btn-secondary btn-sm">Export CSV</a>
@endsection

@section('content')
    <div class="max-w-6xl space-y-6">
        <form method="GET" class="card flex flex-wrap items-end gap-3 p-4">
            <div>
                <label for="from" class="label">From</label>
                <input id="from" type="date" name="from" value="{{ $from->toDateString() }}" class="input">
            </div>
            <div>
                <label for="to" class="label">To</label>
                <input id="to" type="date" name="to" value="{{ $to->toDateString() }}" class="input">
            </div>
            <button class="btn-primary">Show</button>
            <div class="ml-auto flex flex-wrap gap-2 text-sm">
                @foreach (['Today' => [today(), today()], 'This week' => [now()->startOfWeek(), now()->endOfWeek()], 'This month' => [now()->startOfMonth(), now()->endOfMonth()], 'Last month' => [now()->subMonthNoOverflow()->startOfMonth(), now()->subMonthNoOverflow()->endOfMonth()]] as $label => [$f, $t])
                    <a href="{{ route('admin.workload.index', ['from' => $f->toDateString(), 'to' => $t->toDateString()]) }}" class="rounded-full bg-white px-3 py-1.5 text-slate-600 ring-1 ring-slate-200 hover:bg-slate-50">{{ $label }}</a>
                @endforeach
            </div>
        </form>

        <div class="grid gap-4 sm:grid-cols-4">
            @foreach ([['Booked with a clinician', $totals['assigned'], 'calendar'], ['Patients clerked', $totals['clerked'], 'clipboard-check'], ['Patients seen', $totals['seen'], 'check'], ['Transfers', $totals['transfers'], 'users']] as [$label, $value, $icon])
                <div class="card flex items-center gap-4 p-5">
                    <span class="grid size-11 place-items-center rounded-xl bg-brand-50 text-brand-700"><x-icon :name="$icon" /></span>
                    <span><span class="block text-2xl font-semibold text-slate-900">{{ $value }}</span><span class="block text-sm text-slate-500">{{ $label }}</span></span>
                </div>
            @endforeach
        </div>

        <section class="card overflow-hidden">
            <div class="border-b border-slate-100 px-6 py-4">
                <h2 class="font-sans text-base font-semibold text-slate-900">By clinician · {{ $from->format('j M Y') }} – {{ $to->format('j M Y') }}</h2>
                <p class="text-xs text-slate-500">Clerked = clinical notes taken · Seen = appointment marked Completed · Booked = requests assigned for dates in this period</p>
            </div>
            <div class="overflow-x-auto">
                <table class="min-w-full divide-y divide-slate-200 text-sm">
                    <thead class="bg-slate-50 text-left text-xs font-semibold uppercase tracking-wider text-slate-500">
                        <tr>
                            <th class="px-5 py-3">Clinician</th>
                            <th class="px-5 py-3">Clerked / seen</th>
                            <th class="px-5 py-3 text-right">Booked</th>
                            <th class="px-5 py-3 text-right">Clerked</th>
                            <th class="px-5 py-3 text-right">Seen</th>
                            <th class="px-5 py-3 text-right">⚡ Express seen</th>
                            <th class="px-5 py-3 text-right">Transfers in / out</th>
                            <th class="px-5 py-3 text-right">Cancelled</th>
                        </tr>
                    </thead>
                    <tbody class="divide-y divide-slate-100 bg-white">
                        @forelse ($rows as $r)
                            <tr>
                                <td class="px-5 py-4">
                                    <div class="flex items-center gap-3">
                                        <x-avatar :user="$r['doctor']" size="size-9" text="text-xs" />
                                        <div>
                                            <p class="font-medium text-slate-900">{{ $r['doctor']->display_name }}</p>
                                            <p class="text-xs text-slate-500">{{ $r['doctor']->doctorProfile?->specialty }}</p>
                                        </div>
                                    </div>
                                </td>
                                <td class="w-56 px-5 py-4">
                                    <div class="space-y-1">
                                        <div class="h-2 overflow-hidden rounded-full bg-slate-100"><div class="h-full rounded-full bg-slate-400" style="width: {{ round($r['clerked'] / $maxSeen * 100) }}%"></div></div>
                                        <div class="h-2 overflow-hidden rounded-full bg-slate-100"><div class="h-full rounded-full bg-brand-600" style="width: {{ round($r['seen'] / $maxSeen * 100) }}%"></div></div>
                                    </div>
                                </td>
                                <td class="px-5 py-4 text-right text-slate-600">{{ $r['assigned'] }}</td>
                                <td class="px-5 py-4 text-right font-semibold text-slate-900">{{ $r['clerked'] }}</td>
                                <td class="px-5 py-4 text-right font-semibold text-brand-700">{{ $r['seen'] }}</td>
                                <td class="px-5 py-4 text-right text-amber-700">{{ $r['seen_express'] }}</td>
                                <td class="px-5 py-4 text-right text-slate-600">{{ $r['transfers_in'] }} / {{ $r['transfers_out'] }}</td>
                                <td class="px-5 py-4 text-right text-slate-500">{{ $r['cancelled'] }}</td>
                            </tr>
                        @empty
                            <tr><td colspan="8" class="px-5 py-14 text-center text-slate-500">No active clinicians.</td></tr>
                        @endforelse
                    </tbody>
                </table>
            </div>
        </section>
        <p class="text-xs text-slate-500">Grey bar = clerked, teal bar = seen.</p>
    </div>
@endsection
