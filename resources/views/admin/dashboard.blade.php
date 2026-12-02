@extends('layouts.portal')

@section('title', 'Dashboard')

@section('actions')
    @include('partials.triage-button')
@endsection

@section('content')
    @if ($pendingDoctors->isNotEmpty() && auth()->user()->can('doctors.approve'))
        @php $licOn = config('psychoafia.licenses.enabled'); @endphp
        <section class="mb-6 rounded-2xl border border-amber-200 bg-amber-50 p-5">
            <h2 class="font-sans text-base font-semibold text-amber-900">{{ $pendingDoctors->count() }} {{ \Illuminate\Support\Str::plural('clinician', $pendingDoctors->count()) }} waiting for approval</h2>
            @if ($licOn)<p class="mt-0.5 text-xs text-amber-800">A clinician can only work once <strong>both</strong> the account is approved and the licence is verified.</p>@endif
            <ul class="mt-3 space-y-2">
                @foreach ($pendingDoctors as $doc)
                    @php
                        $accOk = $doc->status === 'active';
                        $licState = $licOn ? \App\Services\LicenseTracker::state($doc) : 'valid';
                        $licOk = in_array($licState, ['valid', 'expiring'], true) && ! \App\Services\LicenseTracker::renewalPending($doc);
                        $licWaiting = \App\Services\LicenseTracker::latestUpload($doc)?->status === 'unverified';
                    @endphp
                    <li class="flex flex-wrap items-center justify-between gap-3 rounded-xl bg-white px-4 py-3 text-sm">
                        <span>
                            <strong class="text-slate-900">{{ $doc->display_name }}</strong> · {{ $doc->doctorProfile?->specialty }} · Reg. {{ $doc->doctorProfile?->registration_number ?: '—' }}
                            <span class="mt-1 flex flex-wrap gap-1.5 text-[11px] font-medium">
                                <span @class(['rounded-full px-2 py-0.5 ring-1 ring-inset', 'bg-emerald-50 text-emerald-700 ring-emerald-600/20' => $accOk, 'bg-amber-50 text-amber-800 ring-amber-600/20' => ! $accOk])>1 · Account {{ $accOk ? 'approved' : 'to approve' }}</span>
                                @if ($licOn)
                                    <span @class(['rounded-full px-2 py-0.5 ring-1 ring-inset', 'bg-emerald-50 text-emerald-700 ring-emerald-600/20' => $licOk, 'bg-sky-50 text-sky-700 ring-sky-600/20' => $licWaiting, 'bg-rose-50 text-rose-700 ring-rose-600/20' => ! $licOk && ! $licWaiting])>2 · Licence {{ $licOk ? 'verified' : ($licWaiting ? 'to verify' : strtolower(\App\Services\LicenseTracker::pill($licState)[0])) }}</span>
                                @endif
                                @if ($doc->email_verified_at)
                                    <span class="px-1 text-brand-700">✓ email confirmed</span>
                                @else
                                    <span class="px-1 text-amber-700">email not confirmed yet</span>
                                @endif
                            </span>
                        </span>
                        <span class="flex gap-2">
                            @if ($licOn && $licWaiting)
                                <a href="{{ route('admin.doctors.edit', $doc) }}#licence" class="btn-secondary btn-sm"><x-icon name="shield-check" class="size-4" /> Verify licence</a>
                            @elseif (auth()->user()->can('doctors.manage'))
                                <a href="{{ route('admin.doctors.edit', $doc) }}" class="btn-ghost btn-sm">Review</a>
                            @endif
                            @unless ($accOk)
                                <form method="POST" action="{{ route('admin.doctors.status', $doc) }}">
                                    @csrf @method('PATCH')
                                    <input type="hidden" name="status" value="active">
                                    <button class="btn-primary btn-sm">Approve account</button>
                                </form>
                            @endunless
                        </span>
                    </li>
                @endforeach
            </ul>
        </section>
    @endif

    @if ($setup->contains('done', false) && auth()->user()->isSuperAdmin())
        <section class="card mb-6 p-6">
            <div class="flex flex-wrap items-center justify-between gap-3">
                <div>
                    <h2 class="font-sans text-base font-semibold text-slate-900">Finish setting up your site</h2>
                    <p class="text-sm text-slate-500">{{ $setup->where('done', true)->count() }} of {{ $setup->count() }} done</p>
                </div>
                <div class="h-2 w-40 overflow-hidden rounded-full bg-slate-100">
                    <div class="h-full rounded-full bg-brand-600" style="width: {{ round($setup->where('done', true)->count() / $setup->count() * 100) }}%"></div>
                </div>
            </div>
            <ul class="mt-4 grid gap-2 sm:grid-cols-2 xl:grid-cols-3">
                @foreach ($setup as $item)
                    <li>
                        <a href="{{ $item['url'] }}" @class([
                            'flex items-center gap-3 rounded-xl border px-4 py-3 text-sm transition',
                            'border-slate-100 bg-slate-50 text-slate-400 line-through' => $item['done'],
                            'border-slate-200 text-slate-700 hover:border-brand-300 hover:bg-brand-50' => ! $item['done'],
                        ])>
                            <span @class(['grid size-6 shrink-0 place-items-center rounded-full', 'bg-brand-600 text-white' => $item['done'], 'border-2 border-slate-300' => ! $item['done']])>
                                @if ($item['done']) <x-icon name="check" class="size-3.5" /> @endif
                            </span>
                            {{ $item['label'] }}
                        </a>
                    </li>
                @endforeach
            </ul>
        </section>
    @endif

    <div class="grid gap-4 sm:grid-cols-2 xl:grid-cols-4">
        @foreach ([
            ...(config('psychoafia.express.enabled') ? [[config('psychoafia.express.name').' waiting', $stats['express'], 'zap', route('admin.appointments.index', ['express' => 1, 'status' => 'pending']), 'text-amber-700 bg-amber-100', 'appointments.view']] : []),
            ['Pending requests', $stats['pending'], 'calendar', route('admin.appointments.index', ['status' => 'pending']), 'text-amber-600 bg-amber-50', 'appointments.view'],
            ['Confirmed for today', $stats['today'], 'clock', route('admin.appointments.index', ['status' => 'confirmed']), 'text-brand-700 bg-brand-50', 'appointments.view'],
            ['Requests this week', $stats['this_week'], 'clipboard-check', route('admin.appointments.index'), 'text-sky-700 bg-sky-50', 'appointments.view'],
            ['Unread messages', $stats['unread'], 'inbox', route('admin.messages.index'), 'text-rose-600 bg-rose-50', 'messages.view'],
            ['Unassigned to a clinician', $stats['unassigned'], 'alert', route('admin.appointments.index', ['doctor' => 'none']), 'text-orange-600 bg-orange-50', 'appointments.view'],
            ['Active doctors', $stats['doctors'], 'users', route('admin.doctors.index'), 'text-brand-700 bg-brand-50', 'doctors.view'],
            ['Patient accounts', $stats['patients'], 'heart', route('admin.patients.index'), 'text-pink-600 bg-pink-50', 'patients.view'],
            ['Services on website', $stats['services'], 'clipboard-check', route('admin.services.index'), 'text-slate-600 bg-slate-100', 'services.manage'],
        ] as [$label, $value, $icon, $href, $tone, $permission])
            @continue(! auth()->user()->can($permission))
            <a href="{{ $href }}" class="card flex items-center gap-4 p-5 transition hover:shadow-md">
                <span class="grid size-12 place-items-center rounded-xl {{ $tone }}"><x-icon :name="$icon" class="size-6" /></span>
                <span>
                    <span class="block text-2xl font-semibold text-slate-900">{{ $value }}</span>
                    <span class="block text-sm text-slate-500">{{ $label }}</span>
                </span>
            </a>
        @endforeach
    </div>

    @can('appointments.view')
    <div class="mt-8 grid gap-6 xl:grid-cols-2">
        <section class="card">
            <div class="flex items-center justify-between border-b border-slate-100 px-6 py-4">
                <h2 class="font-sans text-base font-semibold text-slate-900">Awaiting confirmation</h2>
                <a href="{{ route('admin.appointments.index', ['status' => 'pending']) }}" class="text-sm font-medium text-brand-700 hover:underline">View all</a>
            </div>
            <ul class="divide-y divide-slate-100">
                @forelse ($pending as $a)
                    <li>
                        <a href="{{ route('admin.appointments.show', $a) }}" class="flex items-center justify-between gap-4 px-6 py-4 hover:bg-slate-50">
                            <span>
                                <span class="block font-medium text-slate-900">{{ $a->full_name }} <x-express-badge :appointment="$a" /> <x-triage-badge :appointment="$a" /></span>
                                <span class="block text-sm text-slate-500">{{ $a->service?->name ?? 'Not sure yet' }} · {{ $a->mode === 'telepsychiatry' ? 'Video' : 'In person' }}</span>
                            </span>
                            <span class="text-right text-sm">
                                <span class="block font-medium text-slate-700">{{ $a->preferred_date->format('D j M') }}</span>
                                <span class="block text-slate-500">{{ $a->session_name }}</span>
                            </span>
                        </a>
                    </li>
                @empty
                    <li class="px-6 py-10 text-center text-sm text-slate-500">No pending requests. 🎉</li>
                @endforelse
            </ul>
        </section>

        <section class="card">
            <div class="flex items-center justify-between border-b border-slate-100 px-6 py-4">
                <h2 class="font-sans text-base font-semibold text-slate-900">Upcoming confirmed</h2>
                <a href="{{ route('admin.appointments.index', ['status' => 'confirmed']) }}" class="text-sm font-medium text-brand-700 hover:underline">View all</a>
            </div>
            <ul class="divide-y divide-slate-100">
                @forelse ($upcoming as $a)
                    <li>
                        <a href="{{ route('admin.appointments.show', $a) }}" class="flex items-center justify-between gap-4 px-6 py-4 hover:bg-slate-50">
                            <span>
                                <span class="block font-medium text-slate-900">{{ $a->full_name }} <x-express-badge :appointment="$a" /> <x-triage-badge :appointment="$a" /></span>
                                <span class="block text-sm text-slate-500">{{ $a->service?->name ?? 'General' }} · {{ $a->doctor?->display_name ?? 'Unassigned' }}</span>
                            </span>
                            <span class="text-right text-sm">
                                <span class="block font-medium text-slate-700">{{ $a->confirmed_for->format('D j M') }}</span>
                                <span class="block text-slate-500">{{ $a->confirmed_for->format('g:i a') }}</span>
                            </span>
                        </a>
                    </li>
                @empty
                    <li class="px-6 py-10 text-center text-sm text-slate-500">Nothing confirmed yet.</li>
                @endforelse
            </ul>
        </section>
    </div>
    @endcan
@endsection
