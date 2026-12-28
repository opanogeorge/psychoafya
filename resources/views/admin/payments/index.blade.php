@extends('layouts.portal')

@section('title', 'Payments')

@section('content')
    @php $cur = config('psychoafia.currency', 'KES'); @endphp

    <div class="grid gap-4 sm:grid-cols-2 xl:grid-cols-4">
        @foreach ([
            ['Received today', $totals['today'], 'wallet', 'text-emerald-700 bg-emerald-50'],
            ['Received this month', $totals['month'], 'activity', 'text-brand-700 bg-brand-50'],
            ['M-Pesa this month', $totals['mpesa_month'], 'smartphone', 'text-green-700 bg-green-50'],
            ['Cash expected at clinic', $totals['cash_due'], 'banknote', 'text-sky-700 bg-sky-50'],
        ] as [$label, $value, $icon, $tone])
            <div class="card flex items-center gap-4 p-5">
                <span class="grid size-12 place-items-center rounded-xl {{ $tone }}"><x-icon :name="$icon" class="size-6" /></span>
                <span>
                    <span class="block text-xl font-semibold text-slate-900">{{ $cur }} {{ number_format((float) $value) }}</span>
                    <span class="block text-sm text-slate-500">{{ $label }}</span>
                </span>
            </div>
        @endforeach
    </div>

    <form method="GET" class="card my-5 grid gap-3 p-4 md:grid-cols-[1fr_auto_auto_auto_auto_auto]">
        <div class="relative">
            <x-icon name="search" class="pointer-events-none absolute left-3.5 top-1/2 size-4 -translate-y-1/2 text-slate-400" />
            <input name="q" value="{{ request('q') }}" placeholder="Receipt, phone, reference or name" class="input pl-10">
        </div>
        <select name="method" class="input">
            <option value="">All methods</option>
            <option value="mpesa" @selected(request('method') === 'mpesa')>M-Pesa</option>
            <option value="card" @selected(request('method') === 'card')>Card / bank</option>
            <option value="cash" @selected(request('method') === 'cash')>Cash</option>
        </select>
        <select name="status" class="input">
            <option value="">Any status</option>
            @foreach (['paid' => 'Paid', 'pending' => 'Pending', 'failed' => 'Failed', 'cancelled' => 'Replaced'] as $k => $l)
                <option value="{{ $k }}" @selected(request('status') === $k)>{{ $l }}</option>
            @endforeach
        </select>
        <input type="date" name="from" value="{{ request('from') }}" class="input" aria-label="From">
        <input type="date" name="to" value="{{ request('to') }}" class="input" aria-label="To">
        <button class="btn-primary">Filter</button>
    </form>

    <div class="card overflow-hidden">
        <div class="overflow-x-auto">
            <table class="min-w-full divide-y divide-slate-200 text-sm">
                <thead class="bg-slate-50 text-left text-xs font-semibold uppercase tracking-wider text-slate-500">
                    <tr>
                        <th class="px-5 py-3">Date</th>
                        <th class="px-5 py-3">Appointment</th>
                        <th class="px-5 py-3">Method</th>
                        <th class="px-5 py-3">Amount</th>
                        <th class="px-5 py-3">Receipt / note</th>
                        <th class="px-5 py-3">Status</th>
                        <th class="px-5 py-3"></th>
                    </tr>
                </thead>
                <tbody class="divide-y divide-slate-100 bg-white">
                    @forelse ($payments as $p)
                        <tr class="align-top">
                            <td class="whitespace-nowrap px-5 py-4 text-slate-600">{{ ($p->paid_at ?? $p->created_at)->format('j M Y, g:i a') }}</td>
                            <td class="px-5 py-4">
                                @if ($p->appointment)
                                    <a href="{{ route('admin.appointments.show', $p->appointment_id) }}" class="font-mono text-xs font-semibold text-brand-700 hover:underline">{{ $p->appointment->reference }}</a>
                                    <p class="text-slate-700">{{ $p->appointment->full_name }}</p>
                                @endif
                            </td>
                            <td class="px-5 py-4 text-slate-700">{{ $p->method_label }}<p class="text-xs text-slate-400">{{ $p->phone }}</p></td>
                            <td class="whitespace-nowrap px-5 py-4 font-semibold text-slate-900">{{ $p->amount_label }}</td>
                            <td class="px-5 py-4 text-slate-600">
                                @if ($p->mpesa_receipt) <span class="font-mono">{{ $p->mpesa_receipt }}</span> @endif
                                @if ($p->recorder) <p class="text-xs text-slate-400">Recorded by {{ $p->recorder->name }}</p> @endif
                                @if ($p->status === 'failed') <p class="text-xs text-rose-600">{{ \App\Services\Mpesa::explain($p->result_code, $p->result_desc) }}</p> @endif
                            </td>
                            <td class="px-5 py-4">
                                <span @class([
                                    'inline-flex rounded-full px-2.5 py-1 text-xs font-medium ring-1 ring-inset',
                                    'bg-emerald-50 text-emerald-700 ring-emerald-200' => $p->status === 'paid',
                                    'bg-amber-50 text-amber-800 ring-amber-200' => $p->status === 'pending',
                                    'bg-rose-50 text-rose-700 ring-rose-200' => $p->status === 'failed',
                                    'bg-slate-100 text-slate-500 ring-slate-200' => $p->status === 'cancelled',
                                ])>{{ ['paid' => 'Paid', 'pending' => 'Pending', 'failed' => 'Failed', 'cancelled' => 'Replaced'][$p->status] ?? $p->status }}</span>
                            </td>
                            <td class="px-5 py-4 text-right">
                                @if ($p->status === 'pending' && $p->method === 'mpesa')
                                    @can('payments.manage')
                                        <form method="POST" action="{{ route('admin.payments.check', $p) }}">
                                            @csrf
                                            <button class="btn-ghost btn-sm">Check status</button>
                                        </form>
                                    @endcan
                                @endif
                            </td>
                        </tr>
                    @empty
                        <tr><td colspan="7" class="px-5 py-14 text-center text-slate-500">No payments yet.</td></tr>
                    @endforelse
                </tbody>
            </table>
        </div>
    </div>

    <div class="mt-5">{{ $payments->links() }}</div>
@endsection
