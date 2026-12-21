@extends('layouts.portal')

@section('title', 'Earnings')
@section('subtitle', 'Gross payments for your appointments, before any deductions.')

@section('actions')
    <form method="GET">
        <select name="period" class="rounded-xl border border-slate-200 bg-white py-2 pl-3 pr-9 text-sm font-medium text-slate-800" onchange="this.form.submit()" aria-label="Period">
            @foreach ($periods as $k => $l)<option value="{{ $k }}" @selected($period === (string) $k)>{{ $l }}</option>@endforeach
        </select>
    </form>
@endsection

@section('content')
    <div class="mx-auto max-w-[90rem] space-y-6">
        <div class="grid gap-4 md:grid-cols-3">
            @foreach ([
                ['Collected', $collected, $count.' '.\Illuminate\Support\Str::plural('payment', $count), 'wallet', 'bg-sky-50 text-sky-600'],
                ['My share', $mine, $share.'% of fees', 'heart', 'bg-brand-50 text-brand-700'],
                ['Clinic share', $clinic, (100 - $share).'% of fees', 'dashboard', 'bg-violet-50 text-violet-600'],
            ] as [$label, $amount, $sub, $icon, $tone])
                <div class="rounded-2xl border border-slate-200 bg-white p-6">
                    <div class="flex items-center gap-3">
                        <span class="grid size-11 place-items-center rounded-xl {{ $tone }}"><x-icon :name="$icon" class="size-5" /></span>
                        <span class="font-medium text-slate-700">{{ $label }}</span>
                    </div>
                    <p class="mt-4 text-[2rem] font-semibold leading-none tracking-tight text-slate-900">KSh {{ number_format($amount) }}</p>
                    <p class="mt-2 text-sm text-slate-500">{{ $sub }}</p>
                </div>
            @endforeach
        </div>

        <section class="rounded-2xl border border-slate-200 bg-white p-6 sm:p-7">
            <h2 class="font-sans text-xl font-semibold text-slate-900">Payment history</h2>
            <ul class="mt-3 divide-y divide-slate-100">
                @forelse ($payments as $pay)
                    @php $a = $pay->appointment; @endphp
                    <li class="flex flex-wrap items-center gap-x-6 gap-y-2 py-4">
                        <div class="min-w-0 flex-1">
                            <p class="font-semibold text-slate-900">{{ $a?->full_name ?? '—' }}</p>
                            <p class="text-sm text-slate-500">{{ $pay->paid_at?->format('j M Y') }} · {{ $a?->service?->name }}{{ $pay->method ? ' · '.($pay->method === 'mpesa' ? 'M-Pesa' : ucfirst($pay->method)) : '' }}</p>
                        </div>
                        <div class="text-right">
                            <p class="font-semibold text-slate-900">KSh {{ number_format($pay->amount * $share / 100) }}</p>
                            <p class="text-sm text-slate-500">Of KSh {{ number_format($pay->amount) }}</p>
                        </div>
                        @if ($a)<a href="{{ route('doctor.appointments.show', $a) }}" class="font-semibold text-brand-700 hover:underline">Details</a>@endif
                    </li>
                @empty
                    <li class="py-12 text-center text-sm text-slate-500">No payments in this period.</li>
                @endforelse
            </ul>
            <div class="mt-4">{{ $payments->links() }}</div>
        </section>
        <p class="text-xs text-slate-500">Worked out from fees paid through the system for your appointments, at your {{ $share }}% share. Your payslip from the clinic is the final record.</p>
    </div>
@endsection
