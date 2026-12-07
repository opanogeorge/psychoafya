@extends('layouts.portal')

@section('title', 'Prescription '.$rx->code)

@section('actions')
    <a href="{{ route('pharmacy.prescriptions.index') }}" class="btn-secondary btn-sm">All prescriptions</a>
@endsection

@section('content')
    @php
        $a = $rx->appointment;
        $live = $rx->isValid();
        $ps = $live ? $rx->pharmacyState() : null;
        [$stateLabel, $statePill] = $ps ?? \App\Models\Prescription::statePill($rx->state);
        $step = $rx->pharmacy_status;
    @endphp
    <div class="grid max-w-6xl gap-6 lg:grid-cols-[minmax(0,1fr)_340px]">
        <div class="space-y-5">
            <section class="card p-6">
                <div class="flex flex-wrap items-start justify-between gap-3">
                    <div>
                        <p class="font-mono text-2xl font-semibold text-slate-900">{{ $rx->code }}</p>
                        <p class="mt-1 text-sm text-slate-600">Issued {{ $rx->issued_at->format('j M Y') }} · valid until {{ $rx->expires_at->format('j M Y') }}</p>
                    </div>
                    <span class="inline-flex rounded-full px-2.5 py-1 text-xs font-medium ring-1 ring-inset {{ $statePill }}">{{ $stateLabel }}</span>
                </div>

                <dl class="mt-5 grid gap-4 rounded-xl bg-slate-50 p-4 text-sm sm:grid-cols-3">
                    <div><dt class="text-slate-500">Patient</dt><dd class="font-medium text-slate-900">{{ $a?->full_name }}</dd></div>
                    <div><dt class="text-slate-500">Phone</dt><dd class="font-medium text-slate-900"><a href="tel:{{ $a?->phone }}" class="hover:text-brand-700">{{ $a?->phone }}</a></dd></div>
                    <div><dt class="text-slate-500">Lives in</dt><dd class="font-medium text-slate-900">{{ trim(($rx->patient_town ? $rx->patient_town.', ' : '').($rx->patient_county ?? ''), ', ') ?: '—' }}</dd></div>
                    <div class="sm:col-span-2"><dt class="text-slate-500">Prescriber</dt><dd class="font-medium text-slate-900">{{ $rx->prescriber?->display_name ?? '—' }}{{ $rx->prescriber?->doctorProfile?->registration_number ? ' · Reg. '.$rx->prescriber->doctorProfile->registration_number : '' }}</dd></div>
                    <div><dt class="text-slate-500">Sent</dt><dd class="font-medium text-slate-900">{{ $rx->sent_at?->format('j M, g:i a') ?? '—' }}</dd></div>
                </dl>
            </section>

            <section class="card overflow-hidden">
                <h3 class="border-b border-slate-100 px-6 py-4 font-sans text-base font-semibold text-slate-900">Medicines to dispense</h3>
                <ul class="divide-y divide-slate-100">
                    @foreach ($rx->dispensableItems() as $i)
                        <li class="px-6 py-4 text-sm">
                            <p class="font-semibold text-slate-900">{{ $i['drug'] }} <span class="font-normal text-slate-600">{{ $i['dose'] }}</span></p>
                            <p class="mt-0.5 text-slate-600">{{ collect([$i['route'] ?? null, $i['frequency'] ?? null, ($i['duration'] ?? null) ? 'for '.$i['duration'] : null])->filter()->implode(' · ') }}{{ ($i['quantity'] ?? null) ? ' · Qty '.$i['quantity'].' '.($i['unit'] ?? '') : '' }}</p>
                            @if (! empty($i['instructions']))<p class="mt-1 text-xs text-slate-500">{{ $i['instructions'] }}</p>@endif
                        </li>
                    @endforeach
                </ul>
                @if (count($rx->items ?? []) > count($rx->dispensableItems()))
                    <p class="border-t border-slate-100 bg-slate-50 px-6 py-3 text-xs text-slate-500">Other medicines on this prescription were already supplied by the clinic.</p>
                @endif
            </section>
        </div>

        <aside class="space-y-5">
            @if ($live)
                <section class="card p-5">
                    <h3 class="font-sans text-sm font-semibold text-slate-900">Progress</h3>
                    <ol class="mt-3 space-y-2 text-sm">
                        @foreach (['sent' => 'Received', 'accepted' => 'Accepted – preparing', 'ready' => 'Ready for collection'] as $k => $l)
                            @php $done = array_search($step, ['sent', 'accepted', 'ready']) >= array_search($k, ['sent', 'accepted', 'ready']) && $step !== 'unavailable'; @endphp
                            <li class="flex items-center gap-2 {{ $done ? 'text-slate-900' : 'text-slate-400' }}"><span class="grid size-5 place-items-center rounded-full {{ $done ? 'bg-emerald-500 text-white' : 'bg-slate-200' }}">@if ($done)<x-icon name="check" class="size-3" />@endif</span>{{ $l }}</li>
                        @endforeach
                    </ol>

                    <div class="mt-4 grid gap-2">
                        @if ($step === 'sent' || $step === 'unavailable')
                            <form method="POST" action="{{ route('pharmacy.prescriptions.status', $rx) }}">@csrf @method('PATCH')<input type="hidden" name="status" value="accepted"><button class="btn-primary w-full">Accept &amp; start preparing</button></form>
                        @endif
                        @if (in_array($step, ['sent', 'accepted'], true))
                            <form method="POST" action="{{ route('pharmacy.prescriptions.status', $rx) }}" class="space-y-2">@csrf @method('PATCH')
                                <input type="hidden" name="status" value="ready">
                                <input name="note" maxlength="255" class="input text-sm" placeholder="Note to patient (optional) e.g. total KES 1,200">
                                <button class="btn-secondary w-full">Ready for collection – text the patient</button>
                            </form>
                        @endif
                    </div>

                    @if ($step !== 'unavailable')
                        <details class="mt-3">
                            <summary class="cursor-pointer text-xs font-medium text-rose-600">We can’t supply this…</summary>
                            <form method="POST" action="{{ route('pharmacy.prescriptions.status', $rx) }}" class="mt-2 space-y-2">@csrf @method('PATCH')
                                <input type="hidden" name="status" value="unavailable">
                                <input name="note" required maxlength="255" class="input text-sm" placeholder="Reason, e.g. out of stock">
                                @error('note') <p class="field-error">{{ $message }}</p> @enderror
                                <button class="btn-secondary btn-sm w-full">Tell the clinic</button>
                            </form>
                        </details>
                    @else
                        <p class="mt-3 rounded-xl bg-rose-50 p-3 text-xs text-rose-800">You told the clinic you can’t supply this{{ $rx->pharmacy_note ? ': '.$rx->pharmacy_note : '' }}. If you now can, accept it again.</p>
                    @endif
                </section>

                <section class="card p-5">
                    <h3 class="font-sans text-sm font-semibold text-slate-900">Record dispensing</h3>
                    <p class="mt-1 text-xs text-slate-500">Check the patient’s identity first. Once recorded, the prescription can’t be used again anywhere.</p>
                    <form method="POST" action="{{ route('pharmacy.prescriptions.dispense', $rx) }}" class="mt-3 space-y-3">
                        @csrf
                        <div><label class="label" for="pharmacist_name">Pharmacist</label><input id="pharmacist_name" name="pharmacist_name" value="{{ old('pharmacist_name', $pharmacy->pharmacist_name) }}" required class="input"></div>
                        <div><label class="label" for="pharmacist_reg_no">Reg. no.</label><input id="pharmacist_reg_no" name="pharmacist_reg_no" value="{{ old('pharmacist_reg_no', $pharmacy->pharmacist_reg_no) }}" class="input"></div>
                        <div><label class="label" for="dispense_note">Note <span class="font-normal text-slate-400">(optional)</span></label><input id="dispense_note" name="dispense_note" value="{{ old('dispense_note') }}" maxlength="255" class="input" placeholder="e.g. generic substituted"></div>
                        <label class="flex items-start gap-2 text-sm text-slate-700"><input type="checkbox" name="confirm" value="1" class="mt-0.5 size-4 accent-brand-700"> I have dispensed these medicines to the patient.</label>
                        @error('confirm') <p class="field-error">{{ $message }}</p> @enderror
                        <button class="btn-primary w-full">Mark as dispensed</button>
                    </form>
                </section>
            @else
                <section class="card p-5 text-sm text-slate-600">
                    @if ($rx->status === 'dispensed')
                        Dispensed {{ $rx->dispensed_at->format('j M Y, g:i a') }} by {{ $rx->pharmacist_name }} ({{ $rx->pharmacy_name }}).
                    @elseif ($rx->status === 'cancelled')
                        Cancelled by the clinic{{ $rx->cancel_reason ? ': '.$rx->cancel_reason : '' }}. Do not dispense.
                    @else
                        This prescription expired on {{ $rx->expires_at->format('j M Y') }}. Do not dispense.
                    @endif
                </section>
            @endif
        </aside>
    </div>
@endsection
