@extends('layouts.portal')

@section('title', 'Donations')
@section('subtitle', 'Gifts to the '.\App\Services\Donations::fundName())

@section('actions')
    <a href="{{ route('donate.index') }}" target="_blank" class="btn-secondary"><x-icon name="external" class="size-4" /> Donate page</a>
    @can('donations.manage')
        <a href="{{ route('admin.donations.export', request()->query()) }}" class="btn-secondary"><x-icon name="download" class="size-4" /> Export CSV</a>
        <button type="button" class="btn-primary" data-dialog-open="record-donation"><x-icon name="plus" class="size-4" /> Record a gift</button>
    @endcan
    @can('settings.payments')
        <a href="{{ route('admin.settings.edit', 'donations') }}" class="btn-ghost"><x-icon name="settings" class="size-4" /> Settings</a>
    @endcan
@endsection

@section('content')
    <div class="mx-auto max-w-[96rem] space-y-6">
        <div class="grid gap-5 sm:grid-cols-2 xl:grid-cols-4">
            @foreach ([
                ['heart', 'Raised so far', 'KES '.number_format($stats['raised']), 'bg-brand-50 text-brand-700'],
                ['calendar', 'This month', 'KES '.number_format($summary['this_month']), 'bg-violet-50 text-violet-600'],
                ['sparkles', 'Sessions funded', number_format($stats['sessions']).' · KES '.number_format(\App\Services\Donations::sessionCost()).' each', 'bg-amber-50 text-amber-600'],
                ['users', 'Donors', number_format($stats['donors']).($summary['monthly_givers'] ? ' · '.$summary['monthly_givers'].' monthly' : ''), 'bg-sky-50 text-sky-600'],
            ] as [$icon, $label, $value, $tone])
                <div class="rounded-2xl border border-slate-200 bg-white p-6">
                    <div class="flex items-center gap-3">
                        <span class="grid size-11 place-items-center rounded-xl {{ $tone }}"><x-icon :name="$icon" class="size-[22px]" /></span>
                        <span class="font-medium text-slate-700">{{ $label }}</span>
                    </div>
                    <p class="mt-4 truncate text-2xl font-bold tracking-tight text-slate-900">{{ $value }}</p>
                </div>
            @endforeach
        </div>

        <form method="GET" class="flex flex-wrap items-end gap-3 rounded-2xl border border-slate-200 bg-white p-4">
            <div class="min-w-56 flex-1">
                <label class="label" for="f-q">Search</label>
                <input id="f-q" name="q" value="{{ request('q') }}" placeholder="Name, phone, email, reference or receipt" class="input">
            </div>
            <div>
                <label class="label" for="f-status">Status</label>
                <select id="f-status" name="status" class="input">
                    <option value="paid" @selected(request('status', 'paid') === 'paid')>Received</option>
                    <option value="pending" @selected(request('status') === 'pending')>Waiting for PIN</option>
                    <option value="failed" @selected(request('status') === 'failed')>Not completed</option>
                    <option value="all" @selected(request('status') === 'all')>All</option>
                </select>
            </div>
            <div>
                <label class="label" for="f-freq">How often</label>
                <select id="f-freq" name="frequency" class="input">
                    <option value="">Any</option>
                    <option value="once" @selected(request('frequency') === 'once')>One-off</option>
                    <option value="monthly" @selected(request('frequency') === 'monthly')>Monthly</option>
                </select>
            </div>
            <div>
                <label class="label" for="f-method">Method</label>
                <select id="f-method" name="method" class="input">
                    <option value="">Any</option>
                    @foreach (\App\Models\Donation::METHODS as $k => $v)<option value="{{ $k }}" @selected(request('method') === $k)>{{ $v }}</option>@endforeach
                </select>
            </div>
            <div><label class="label" for="f-from">From</label><input id="f-from" type="date" name="from" value="{{ request('from') }}" class="input"></div>
            <div><label class="label" for="f-to">To</label><input id="f-to" type="date" name="to" value="{{ request('to') }}" class="input"></div>
            <button class="btn-primary">Filter</button>
            @if (request()->hasAny(['q', 'status', 'frequency', 'method', 'from', 'to']))<a href="{{ route('admin.donations.index') }}" class="btn-ghost">Clear</a>@endif
        </form>

        <section class="overflow-hidden rounded-2xl border border-slate-200 bg-white">
            <div class="flex flex-wrap items-center justify-between gap-2 px-6 py-4">
                <h2 class="font-sans text-base font-semibold text-slate-900">{{ number_format($donations->total()) }} {{ \Illuminate\Support\Str::plural('gift', $donations->total()) }}</h2>
                <p class="text-sm text-slate-500">Received in this list: <strong class="text-slate-900">KES {{ number_format($filteredTotal) }}</strong></p>
            </div>
            @if ($donations->isEmpty())
                <p class="border-t border-slate-100 px-6 py-12 text-center text-sm text-slate-500">No donations yet.</p>
            @else
                <div class="overflow-x-auto">
                    <table class="w-full text-left text-sm">
                        <thead class="border-y border-slate-100 bg-slate-50/70 text-xs font-semibold uppercase tracking-wider text-slate-500">
                            <tr><th class="px-6 py-3">Date</th><th class="px-3 py-3">Donor</th><th class="px-3 py-3 text-right">Amount</th><th class="px-3 py-3">How</th><th class="px-3 py-3">Receipt / ref.</th><th class="px-3 py-3">Status</th><th class="px-6 py-3">Message</th></tr>
                        </thead>
                        <tbody class="divide-y divide-slate-100">
                            @foreach ($donations as $d)
                                <tr class="align-top hover:bg-slate-50">
                                    <td class="whitespace-nowrap px-6 py-3.5 text-slate-700">{{ ($d->paid_at ?? $d->created_at)->format('j M Y') }}<span class="block text-xs text-slate-400">{{ ($d->paid_at ?? $d->created_at)->format('g:i a') }}</span></td>
                                    <td class="px-3 py-3.5">
                                        <span class="font-medium text-slate-900">{{ $d->donor_label }}</span>
                                        <span class="block text-xs text-slate-500">{{ collect([$d->phone, $d->email])->filter()->implode(' · ') }}</span>
                                    </td>
                                    <td class="whitespace-nowrap px-3 py-3.5 text-right font-semibold text-slate-900">KES {{ number_format((float) $d->amount) }}</td>
                                    <td class="px-3 py-3.5 text-slate-600">
                                        {{ \App\Models\Donation::METHODS[$d->method] ?? $d->method }}
                                        @if ($d->frequency === 'monthly')<span class="ml-1 rounded-full bg-violet-50 px-2 py-0.5 text-[11px] font-medium text-violet-700">Monthly</span>@endif
                                        @if ($d->recorder)<span class="block text-xs text-slate-400">Recorded by {{ $d->recorder->name }}</span>@endif
                                    </td>
                                    <td class="px-3 py-3.5 font-mono text-xs text-slate-600">{{ $d->mpesa_receipt ?: '—' }}<span class="block text-slate-400">{{ $d->reference }}</span></td>
                                    <td class="px-3 py-3.5">
                                        <span class="rounded-full px-2.5 py-1 text-xs font-medium ring-1 ring-inset {{ $d->status_classes }}">{{ $d->status_label }}</span>
                                        @if ($d->status === 'failed' && $d->result_desc)<span class="mt-1 block max-w-40 text-xs text-slate-400">{{ \App\Services\Mpesa::explain($d->result_code, $d->result_desc) }}</span>@endif
                                    </td>
                                    <td class="max-w-xs px-6 py-3.5 text-slate-600">{{ $d->message ?: ($d->note ?: '') }}</td>
                                </tr>
                            @endforeach
                        </tbody>
                    </table>
                </div>
                <div class="border-t border-slate-100 px-6 py-4">{{ $donations->links() }}</div>
            @endif
        </section>
    </div>

    @can('donations.manage')
        <dialog id="record-donation" class="m-auto w-[min(36rem,94vw)] rounded-2xl p-0 shadow-2xl backdrop:bg-slate-900/50">
            <form method="POST" action="{{ route('admin.donations.store') }}" class="space-y-4 p-6">
                @csrf
                <div class="flex items-center justify-between">
                    <h2 class="font-sans text-lg font-semibold text-slate-900">Record a gift</h2>
                    <button type="button" class="rounded-lg p-1.5 text-slate-500 hover:bg-slate-100" data-dialog-close aria-label="Close"><x-icon name="x" class="size-5" /></button>
                </div>
                <p class="text-sm text-slate-500">For gifts received in cash, by bank transfer or paid straight to the M-Pesa till. Online M-Pesa gifts are recorded automatically.</p>
                <div class="grid gap-4 sm:grid-cols-2">
                    <div><label class="label" for="r-amount">Amount (KES)</label><input id="r-amount" type="number" name="amount" min="1" step="1" required class="input" value="{{ old('amount') }}"></div>
                    <div><label class="label" for="r-method">Method</label>
                        <select id="r-method" name="method" class="input">@foreach (\Illuminate\Support\Arr::except(\App\Models\Donation::METHODS, ['card']) as $k => $v)<option value="{{ $k }}" @selected(old('method', 'cash') === $k)>{{ $v }}</option>@endforeach</select></div>
                    <div><label class="label" for="r-date">Date received</label><input id="r-date" type="date" name="paid_at" max="{{ today()->toDateString() }}" value="{{ old('paid_at', today()->toDateString()) }}" required class="input"></div>
                    <div><label class="label" for="r-receipt">Receipt / bank ref. (optional)</label><input id="r-receipt" name="mpesa_receipt" value="{{ old('mpesa_receipt') }}" class="input"></div>
                    <div><label class="label" for="r-name">Donor name (optional)</label><input id="r-name" name="name" value="{{ old('name') }}" class="input"></div>
                    <div><label class="label" for="r-phone">Phone (optional)</label><input id="r-phone" name="phone" value="{{ old('phone') }}" class="input"></div>
                    <div class="sm:col-span-2"><label class="label" for="r-email">Email (optional)</label><input id="r-email" type="email" name="email" value="{{ old('email') }}" class="input"></div>
                    <div class="sm:col-span-2"><label class="label" for="r-note">Note (optional)</label><input id="r-note" name="note" maxlength="250" value="{{ old('note') }}" class="input"></div>
                </div>
                <label class="flex items-center gap-2 text-sm text-slate-700"><input type="checkbox" name="anonymous" value="1" class="rounded border-slate-300 text-brand-600"> The donor asked to stay anonymous</label>
                @if ($errors->any())<p class="field-error">{{ $errors->first() }}</p>@endif
                <div class="flex justify-end gap-2 pt-2">
                    <button type="button" class="btn-ghost" data-dialog-close>Cancel</button>
                    <button class="btn-primary">Save gift</button>
                </div>
            </form>
        </dialog>
        @if ($errors->any())<script>document.addEventListener('DOMContentLoaded', () => document.getElementById('record-donation')?.showModal());</script>@endif
    @endcan
@endsection
