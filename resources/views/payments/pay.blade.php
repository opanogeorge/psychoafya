@extends(($portal ?? false) ? 'layouts.portal' : 'layouts.app')

@section('title', 'Payment')

@push('head')
    <meta name="robots" content="noindex">
@endpush

@section('content')
    <section @class(['bg-gradient-to-br from-brand-50 via-sand-50 to-white py-14 sm:py-20' => ! ($portal ?? false)])>
        <div @class(['max-w-4xl', 'container-site' => ! ($portal ?? false)])>
            {{-- Progress --}}
            <ol class="mb-8 flex items-center justify-center gap-3 text-sm">
                <li class="flex items-center gap-2 text-brand-700"><span class="grid size-7 place-items-center rounded-full bg-brand-700 text-white"><x-icon name="check" class="size-4" /></span> Details</li>
                <li class="h-px w-10 bg-brand-300"></li>
                <li class="flex items-center gap-2 font-semibold text-brand-900"><span class="grid size-7 place-items-center rounded-full bg-brand-700 text-xs text-white">2</span> Payment</li>
                <li class="h-px w-10 bg-slate-300"></li>
                <li class="flex items-center gap-2 text-slate-500"><span class="grid size-7 place-items-center rounded-full bg-slate-200 text-xs">3</span> Request sent</li>
            </ol>

            <div class="grid gap-6 lg:grid-cols-[1.4fr_1fr]">
                <form method="POST" action="{{ request()->fullUrl() }}" class="card space-y-6 p-7 sm:p-9" data-pay-form>
                    @csrf
                    <div>
                        <h1 class="text-3xl font-medium">Complete your booking</h1>
                        <p class="mt-2 text-slate-600">Your appointment request is sent to the clinic once payment is complete.</p>
                    </div>

                    @if ($lastFailure)
                        <div class="rounded-xl border border-rose-200 bg-rose-50 p-4 text-sm text-rose-800" role="alert">
                            <strong>Last attempt didn’t go through.</strong> {{ \App\Services\Mpesa::explain($lastFailure->result_code, $lastFailure->result_desc) }}
                        </div>
                    @endif

                    <div class="grid gap-3 sm:grid-cols-2">
                        @foreach ($methods as $key => $label)
                            <label class="flex cursor-pointer items-start gap-3 rounded-2xl border border-slate-300 bg-white p-5 transition has-[:checked]:border-brand-600 has-[:checked]:bg-brand-50 has-[:checked]:ring-4 has-[:checked]:ring-brand-100">
                                <input type="radio" name="method" value="{{ $key }}" class="mt-1 accent-brand-700" data-pay-method @checked($defaultMethod === $key)>
                                <span>
                                    <span class="flex items-center gap-2 font-semibold text-slate-900">
                                        <x-icon :name="match ($key) { 'mpesa' => 'smartphone', 'card' => 'credit-card', default => 'banknote' }" class="size-5 text-brand-600" /> {{ $label }}
                                    </span>
                                    <span class="mt-1 block text-sm text-slate-500">
                                        {{ match ($key) {
                                            'mpesa' => 'Pay now. You’ll get a prompt on your phone to enter your M-Pesa PIN.',
                                            'card' => 'Visa, Mastercard or bank. You pay on Pesapal’s secure page and come straight back.',
                                            default => 'Pay at reception on the day of your appointment.',
                                        } }}
                                    </span>
                                </span>
                            </label>
                        @endforeach
                    </div>
                    @error('method') <p class="field-error">{{ $message }}</p> @enderror

                    @isset($methods['mpesa'])
                        <div data-mpesa-fields @class(['space-y-3', 'hidden' => $defaultMethod !== 'mpesa'])>
                            @unless ($mpesaReady)
                                <p class="rounded-xl bg-amber-50 p-3 text-sm text-amber-900">M-Pesa isn’t available right now. Please choose another option or call {{ config('psychoafia.contact.phone') }}.</p>
                            @endunless
                            <label for="phone" class="label">M-Pesa phone number</label>
                            <input id="phone" type="tel" name="phone" inputmode="tel" value="{{ old('phone', $appointment->phone) }}" placeholder="07xx xxx xxx" class="input text-lg @error('phone') input-error @enderror">
                            @error('phone') <p class="field-error">{{ $message }}</p> @else <p class="text-xs text-slate-500">Keep this phone unlocked and nearby. The prompt arrives within a few seconds.</p> @enderror
                        </div>
                    @endisset

                    <button class="btn-primary w-full py-4 text-base" data-loading-text="Please wait…" data-pay-button
                            data-label-mpesa="Pay {{ $appointment->amount_label }} with M-Pesa" data-label-card="Pay {{ $appointment->amount_label }} by card or bank" data-label-cash="Confirm – I’ll pay at the clinic">
                        {{ match ($defaultMethod) { 'mpesa' => 'Pay '.$appointment->amount_label.' with M-Pesa', 'card' => 'Pay '.$appointment->amount_label.' by card or bank', default => 'Confirm – I’ll pay at the clinic' } }}
                    </button>
                    <p class="flex items-center justify-center gap-2 text-xs text-slate-500"><x-icon name="lock" class="size-3.5" /> M-Pesa payments are processed by Safaricom{{ isset($methods['card']) ? ', card and bank payments by Pesapal' : '' }}. We never see your PIN or card details.</p>
                </form>

                <aside class="space-y-5 lg:sticky lg:top-28 lg:self-start">
                    <div class="card p-6">
                        <h2 class="font-sans text-sm font-semibold uppercase tracking-wider text-slate-500">Summary</h2>
                        <dl class="mt-4 space-y-3 text-sm">
                            <div class="flex justify-between gap-4"><dt class="text-slate-500">Reference</dt><dd class="font-mono font-semibold text-slate-900">{{ $appointment->reference }}</dd></div>
                            <div class="flex justify-between gap-4"><dt class="text-slate-500">Service</dt><dd class="text-right font-medium text-slate-900">{{ $appointment->service?->name }}</dd></div>
                            <div class="flex justify-between gap-4"><dt class="text-slate-500">Type</dt><dd class="text-right font-medium text-slate-900">{{ $appointment->isRemote() ? 'Video consultation' : 'In person' }}</dd></div>
                            <div class="flex justify-between gap-4"><dt class="text-slate-500">Preferred</dt><dd class="text-right font-medium text-slate-900">{{ $appointment->preferred_date->format('D j M') }}, {{ \Illuminate\Support\Str::before($appointment->time_label, ' (') }}</dd></div>
                        </dl>
                        @if ($appointment->is_express && $appointment->express_fee)
                            <dl class="mt-4 space-y-2 border-t border-slate-100 pt-4 text-sm">
                                <div class="flex justify-between"><dt class="text-slate-500">Service</dt><dd class="text-slate-900">{{ config('psychoafia.currency') }} {{ number_format((float) $appointment->amount_due - (float) $appointment->express_fee) }}</dd></div>
                                <div class="flex justify-between"><dt class="flex items-center gap-1 text-amber-700"><x-icon name="zap" class="size-3.5" /> {{ config('psychoafia.express.name') }}</dt><dd class="text-slate-900">{{ config('psychoafia.currency') }} {{ number_format((float) $appointment->express_fee) }}</dd></div>
                            </dl>
                        @endif
                        <div class="mt-5 flex items-baseline justify-between border-t border-slate-100 pt-4">
                            <span class="font-medium text-slate-700">Amount due</span>
                            <span class="font-serif text-3xl text-brand-900">{{ $appointment->amount_label }}</span>
                        </div>
                        @if ($appointment->service?->fee_note)
                            <p class="mt-2 text-xs text-slate-500">{{ $appointment->service->fee_note }}</p>
                        @endif
                    </div>
                    <p class="px-2 text-xs text-slate-500">Our team confirms the exact appointment time after you book. Questions about payment? Call {{ config('psychoafia.contact.phone') }}.</p>
                </aside>
            </div>
        </div>
    </section>
@endsection
