@extends('layouts.portal')

@section('title', 'My earnings')

@section('content')
    @php $max = max(1, $months->max('mine')); @endphp
    <div class="max-w-5xl space-y-5">
        <div class="grid gap-4 sm:grid-cols-3">
            <div class="rounded-2xl border border-slate-200 bg-white p-5"><p class="text-sm text-slate-500">Last 30 days</p><p class="mt-1 text-3xl font-semibold text-slate-900">KSh {{ number_format($last30) }}</p></div>
            <div class="rounded-2xl border border-slate-200 bg-white p-5"><p class="text-sm text-slate-500">This month</p><p class="mt-1 text-3xl font-semibold text-slate-900">KSh {{ number_format($thisMonth) }}</p></div>
            <div class="rounded-2xl border border-slate-200 bg-white p-5"><p class="text-sm text-slate-500">Your share of paid fees</p><p class="mt-1 text-3xl font-semibold text-brand-700">{{ $share }}%</p></div>
        </div>

        <section class="rounded-2xl border border-slate-200 bg-white p-6">
            <h3 class="font-sans text-lg font-semibold text-slate-900">Last 6 months</h3>
            <div class="mt-6 flex h-48 items-end gap-3 sm:gap-6">
                @foreach ($months as $m)
                    <div class="flex h-full flex-1 flex-col items-center justify-end gap-2">
                        <span class="text-xs font-medium text-slate-600">{{ $m['mine'] > 0 ? number_format($m['mine'] / 1000, 1).'k' : '0' }}</span>
                        <span class="w-full max-w-14 rounded-t-lg {{ $loop->last ? 'bg-brand-600' : 'bg-brand-200' }}" style="height: {{ max(2, round($m['mine'] / $max * 100)) }}%"></span>
                        <span class="text-xs text-slate-500">{{ $m['label'] }}</span>
                    </div>
                @endforeach
            </div>
        </section>

        <section class="overflow-hidden rounded-2xl border border-slate-200 bg-white">
            <h3 class="border-b border-slate-100 px-6 py-4 font-sans text-lg font-semibold text-slate-900">Paid appointments</h3>
            <div class="overflow-x-auto">
                <table class="w-full text-left text-sm">
                    <thead class="bg-slate-50 text-xs uppercase tracking-wide text-slate-500"><tr><th class="px-6 py-3 font-medium">Paid</th><th class="px-3 py-3 font-medium">Patient</th><th class="px-3 py-3 font-medium">Service</th><th class="px-3 py-3 text-right font-medium">Fee</th><th class="px-6 py-3 text-right font-medium">Your share</th></tr></thead>
                    <tbody class="divide-y divide-slate-100">
                        @forelse ($payments as $pay)
                            <tr>
                                <td class="px-6 py-3 text-slate-700">{{ $pay->paid_at?->format('j M Y') }}</td>
                                <td class="px-3 py-3 font-medium text-slate-900">{{ $pay->appointment?->full_name }}</td>
                                <td class="px-3 py-3 text-slate-600">{{ $pay->appointment?->service?->name }}</td>
                                <td class="px-3 py-3 text-right text-slate-700">{{ number_format($pay->amount) }}</td>
                                <td class="px-6 py-3 text-right font-semibold text-slate-900">{{ number_format($pay->amount * $share / 100) }}</td>
                            </tr>
                        @empty
                            <tr><td colspan="5" class="px-6 py-12 text-center text-slate-500">No paid appointments yet.</td></tr>
                        @endforelse
                    </tbody>
                </table>
            </div>
        </section>
        {{ $payments->links() }}
        <p class="text-xs text-slate-500">Figures are worked out from fees paid through the system for your appointments, at your {{ $share }}% share. Your payslip from the clinic is the final record.</p>
    </div>
@endsection
