@extends('layouts.portal')

@section('title', 'Audit trail')

@section('actions')
    <a href="{{ route('admin.audit.export', request()->query()) }}" class="btn-secondary btn-sm"><x-icon name="download" class="size-4" /> Export CSV</a>
@endsection

@section('content')
    <div class="max-w-7xl space-y-5">
        <div class="grid gap-4 sm:grid-cols-2 lg:grid-cols-4">
            <div class="card p-5">
                <p class="text-xs font-medium uppercase tracking-wide text-slate-500">Patient-record accesses today</p>
                <p class="mt-2 text-3xl font-semibold text-slate-900">{{ number_format($today) }}</p>
            </div>
            <div class="card p-5">
                <p class="text-xs font-medium uppercase tracking-wide text-slate-500">System changes today</p>
                <p class="mt-2 text-3xl font-semibold text-slate-900">{{ number_format($changesToday) }}</p>
            </div>
            <div class="card p-5">
                <p class="text-xs font-medium uppercase tracking-wide text-slate-500">People who accessed records today</p>
                <p class="mt-2 text-3xl font-semibold text-slate-900">{{ number_format($people) }}</p>
            </div>
            <div class="card p-5 text-sm text-slate-600">
                Every time someone opens, changes, signs, prints or sends a patient’s record – and every change to services, forms, settings, staff, stock and so on – is recorded here with the day and time. Entries can’t be edited or deleted.
            </div>
        </div>

        <nav class="flex flex-wrap gap-1 rounded-xl bg-slate-100 p-1 text-sm w-fit">
            @foreach (['all' => 'Everything', 'patients' => 'Patient records', 'system' => 'System changes'] as $k => $l)
                <a href="{{ route('admin.audit.index', array_merge(request()->except('page', 'scope'), $k === 'all' ? [] : ['scope' => $k])) }}"
                   class="rounded-lg px-3 py-1.5 font-medium {{ request('scope', 'all') === $k ? 'bg-white text-slate-900 shadow-sm' : 'text-slate-600 hover:text-slate-900' }}">{{ $l }}</a>
            @endforeach
        </nav>

        <form method="GET" class="card grid gap-3 p-4 sm:grid-cols-2 lg:grid-cols-[1.4fr_1fr_1fr_1fr_1fr_1fr_auto] lg:items-end">
            <div><label class="label" for="patient">Patient</label><input id="patient" name="patient" value="{{ request('patient') }}" class="input" placeholder="Name, phone or reference"></div>
            <div>
                <label class="label" for="user">Staff / user</label>
                <select id="user" name="user" class="input">
                    <option value="">Anyone</option>
                    @foreach ($staff as $s)<option value="{{ $s->id }}" @selected((string) request('user') === (string) $s->id)>{{ $s->name }} ({{ \App\Models\User::ROLES[$s->role] ?? $s->role }})</option>@endforeach
                </select>
            </div>
            <div>
                <label class="label" for="action">Action</label>
                <select id="action" name="action" class="input">
                    <option value="">Any</option>
                    @foreach (\App\Models\RecordAccessLog::ACTIONS as $k => [$l])<option value="{{ $k }}" @selected(request('action') === $k)>{{ $l }}</option>@endforeach
                </select>
            </div>
            <div>
                <label class="label" for="area">Area</label>
                <select id="area" name="area" class="input">
                    <option value="">Any</option>
                    @foreach ($areas as $a)<option value="{{ $a }}" @selected(request('area') === $a)>{{ $a }}</option>@endforeach
                </select>
            </div>
            <div><label class="label" for="from">From</label><input id="from" type="date" name="from" value="{{ request('from') }}" class="input"></div>
            <div><label class="label" for="to">To</label><input id="to" type="date" name="to" value="{{ request('to') }}" class="input"></div>
            <div class="flex gap-2">
                <button class="btn-primary">Filter</button>
                @if (request()->query())<a href="{{ route('admin.audit.index') }}" class="btn-secondary">Clear</a>@endif
            </div>
            @foreach (['patient_id', 'appointment', 'scope'] as $hidden)
                @if (request($hidden))<input type="hidden" name="{{ $hidden }}" value="{{ request($hidden) }}">@endif
            @endforeach
        </form>

        @if (request('patient_id') || request('appointment'))
            <p class="rounded-xl bg-brand-50 px-4 py-2.5 text-sm text-brand-900">Showing one {{ request('appointment') ? 'appointment' : 'patient' }} only. <a href="{{ route('admin.audit.index') }}" class="font-medium underline">Show everyone</a></p>
        @endif

        <section class="card overflow-hidden">
            <div class="overflow-x-auto">
                <table class="w-full text-left text-sm">
                    <thead class="bg-slate-50 text-xs uppercase tracking-wide text-slate-500">
                        <tr>
                            <th class="px-5 py-3 font-medium">Day &amp; time</th>
                            <th class="px-3 py-3 font-medium">Who</th>
                            <th class="px-3 py-3 font-medium">Action</th>
                            <th class="px-3 py-3 font-medium">Record / what</th>
                            <th class="px-3 py-3 font-medium">Patient</th>
                            <th class="px-5 py-3 font-medium">From</th>
                        </tr>
                    </thead>
                    <tbody class="divide-y divide-slate-100">
                        @forelse ($logs as $l)
                            <tr class="align-top">
                                <td class="whitespace-nowrap px-5 py-3">
                                    <span class="font-medium text-slate-900">{{ $l->created_at->format('D j M Y') }}</span>
                                    <span class="block text-xs text-slate-500">{{ $l->created_at->format('g:i:s a') }}</span>
                                </td>
                                <td class="px-3 py-3">
                                    <a href="{{ route('admin.audit.index', ['user' => $l->user_id]) }}" class="font-medium text-slate-900 hover:text-brand-700">{{ $l->user_name ?? 'Deleted user' }}</a>
                                    <span class="block text-xs text-slate-500">{{ \App\Models\User::ROLES[$l->user_role] ?? $l->user_role }}</span>
                                </td>
                                <td class="px-3 py-3"><span class="inline-flex rounded-full px-2 py-0.5 text-xs font-medium ring-1 ring-inset {{ $l->action_classes }}">{{ $l->action_label }}</span></td>
                                <td class="px-3 py-3 text-slate-700">{{ $l->area }}@if ($l->reference)<span class="block font-mono text-xs text-slate-500">{{ $l->reference }}</span>@endif @if ($l->subject)<span class="block text-xs text-slate-500">{{ $l->subject }}</span>@endif</td>
                                <td class="px-3 py-3">
                                    @if ($l->patient_name || $l->patient_phone)
                                        <a href="{{ route('admin.audit.index', $l->patient_id ? ['patient_id' => $l->patient_id] : ['patient' => $l->patient_phone]) }}" class="font-medium text-slate-900 hover:text-brand-700">{{ $l->patient_name ?: '—' }}</a>
                                        <span class="block text-xs text-slate-500">{{ $l->patient_phone }}</span>
                                        @if ($l->appointment_id)
                                            @can('appointments.view')<a href="{{ route('admin.appointments.show', $l->appointment_id) }}" class="text-xs text-brand-700 hover:underline">Open appointment</a>@endcan
                                        @endif
                                    @else
                                        <span class="text-slate-400">—</span>
                                    @endif
                                </td>
                                <td class="px-5 py-3 text-xs text-slate-500">{{ $l->ip_address }}<span class="block max-w-48 truncate" title="{{ $l->user_agent }}">{{ \Illuminate\Support\Str::limit($l->user_agent, 40) }}</span></td>
                            </tr>
                        @empty
                            <tr><td colspan="6" class="px-6 py-12 text-center text-sm text-slate-500">No record access matches these filters.</td></tr>
                        @endforelse
                    </tbody>
                </table>
            </div>
        </section>
        {{ $logs->links() }}
    </div>
@endsection
