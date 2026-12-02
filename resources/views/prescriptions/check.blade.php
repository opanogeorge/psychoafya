@extends('layouts.app')

@section('title', $rx->code.' – prescription check')

@push('head')
    <meta name="robots" content="noindex">
@endpush

@section('content')
    @php
        [$label, $pill] = \App\Models\Prescription::statePill($rx->state);
        $a = $rx->appointment;
        $valid = $rx->isValid();
    @endphp
    <section class="bg-gradient-to-b from-brand-50 to-white">
        <div class="mx-auto max-w-2xl px-5 py-12">
            <a href="{{ route('rx.verify') }}" class="text-sm text-brand-700 hover:underline">&larr; Check another code</a>

            @if (session('status'))<p class="mt-4 rounded-xl bg-emerald-50 px-4 py-3 text-sm font-medium text-emerald-800">{{ session('status') }}</p>@endif
            @if (session('error'))<p class="mt-4 rounded-xl bg-rose-50 px-4 py-3 text-sm font-medium text-rose-800">{{ session('error') }}</p>@endif

            <div @class(['card mt-4 overflow-hidden border-2 p-0', 'border-emerald-300' => $valid, 'border-rose-300' => ! $valid])>
                <div @class(['px-6 py-4 text-center', 'bg-emerald-50' => $valid, 'bg-rose-50' => ! $valid])>
                    <p class="font-mono text-2xl font-bold tracking-widest text-slate-900">{{ $rx->code }}</p>
                    <p @class(['mt-1 text-lg font-semibold', 'text-emerald-800' => $valid, 'text-rose-800' => ! $valid])>{{ $valid ? '✓ VALID – may be dispensed once' : '✗ NOT VALID – do not dispense' }}</p>
                    <span class="mt-2 inline-flex rounded-full px-3 py-0.5 text-xs font-medium ring-1 ring-inset {{ $pill }}">{{ $label }}</span>
                </div>
                <div class="space-y-4 p-6 text-sm">
                    <dl class="grid grid-cols-2 gap-3">
                        <div><dt class="text-xs text-slate-500">Patient</dt><dd class="font-medium">{{ \App\Services\Prescriptions::maskedName($a->full_name) }}</dd></div>
                        <div><dt class="text-xs text-slate-500">Age / sex</dt><dd class="font-medium">{{ $a->ageLabel() ?? '—' }}{{ $a->sex() ? ' · '.$a->sex() : '' }}</dd></div>
                        <div><dt class="text-xs text-slate-500">Prescriber</dt><dd class="font-medium">{{ $rx->prescriber?->display_name ?? '—' }}</dd></div>
                        <div><dt class="text-xs text-slate-500">Issued / valid until</dt><dd class="font-medium">{{ $rx->issued_at->format('j M Y') }} – {{ $rx->expires_at->format('j M Y') }}</dd></div>
                    </dl>

                    <div>
                        <p class="text-xs font-semibold uppercase tracking-wide text-slate-500">Medicines to dispense</p>
                        <ul class="mt-2 divide-y divide-slate-100 rounded-xl border border-slate-200">
                            @forelse ($rx->dispensableItems() as $i)
                                <li class="px-4 py-2.5"><strong>{{ $i['drug'] }}</strong> {{ $i['dose'] }} · {{ $i['frequency'] }}{{ $i['route'] && $i['route'] !== 'By mouth' ? ' · '.$i['route'] : '' }}{{ $i['duration'] ? ' · '.$i['duration'] : '' }}@if (! empty($i['instructions']))<span class="block text-xs text-slate-500">{{ $i['instructions'] }}</span>@endif</li>
                            @empty
                                <li class="px-4 py-2.5 text-slate-500">Nothing to dispense – all items were supplied at the clinic.</li>
                            @endforelse
                        </ul>
                        @if (count($rx->items) > count($rx->dispensableItems()))
                            <p class="mt-1 text-xs text-slate-500">{{ count($rx->items) - count($rx->dispensableItems()) }} item(s) already supplied at the clinic are not listed.</p>
                        @endif
                    </div>

                    @if ($rx->status === 'dispensed')
                        <p class="rounded-xl bg-slate-100 p-3 text-slate-700">Dispensed {{ $rx->dispensed_at->format('j M Y, g:i a') }} by {{ $rx->pharmacist_name }}, {{ $rx->pharmacy_name }}.</p>
                    @elseif ($rx->status === 'cancelled')
                        <p class="rounded-xl bg-rose-50 p-3 text-rose-800">Cancelled by the clinic{{ $rx->cancel_reason ? ': '.$rx->cancel_reason : '' }}.</p>
                    @endif
                </div>
            </div>

            @if ($valid && $rx->dispensableItems())
                <form method="POST" action="{{ route('rx.dispense', $rx->code) }}" class="card mt-6 space-y-4 p-6">
                    @csrf
                    <h2 class="font-sans text-base font-semibold text-slate-900">Record dispensing (cancels this prescription)</h2>
                    @if ($errors->any())<div class="rounded-xl bg-rose-50 p-3 text-sm text-rose-800">{{ $errors->first() }}</div>@endif
                    <div class="grid gap-3 sm:grid-cols-2">
                        <div><label for="pharmacist_name" class="label">Pharmacist name <span class="text-rose-600">*</span></label><input id="pharmacist_name" name="pharmacist_name" value="{{ old('pharmacist_name') }}" required class="input"></div>
                        <div><label for="pharmacist_reg_no" class="label">PPB registration no.</label><input id="pharmacist_reg_no" name="pharmacist_reg_no" value="{{ old('pharmacist_reg_no') }}" class="input"></div>
                        <div><label for="pharmacy_name" class="label">Pharmacy <span class="text-rose-600">*</span></label><input id="pharmacy_name" name="pharmacy_name" value="{{ old('pharmacy_name') }}" required class="input"></div>
                        <div><label for="pharmacy_contact" class="label">Pharmacy phone</label><input id="pharmacy_contact" name="pharmacy_contact" value="{{ old('pharmacy_contact') }}" class="input"></div>
                        <div class="sm:col-span-2"><label for="dispense_note" class="label">Note <span class="font-normal text-slate-400">(e.g. substitution, partial supply)</span></label><input id="dispense_note" name="dispense_note" value="{{ old('dispense_note') }}" class="input"></div>
                    </div>
                    <label class="flex items-start gap-3 rounded-xl border-2 border-brand-200 bg-brand-50 p-4 text-sm font-medium text-brand-950">
                        <input type="checkbox" name="confirm" value="1" class="mt-0.5 size-5 accent-brand-700" required>
                        ✔ Dispensed – I have dispensed this prescription. Cancel it so it cannot be used again.
                    </label>
                    <button class="btn-primary w-full" data-loading-text="Saving…">Confirm dispensed</button>
                </form>
            @endif
        </div>
    </section>
@endsection
