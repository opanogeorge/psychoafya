@extends('layouts.app')

@section('title', 'Donate')
@section('description', 'Sponsor therapy for someone who cannot afford it. Give securely with M-Pesa.')

@section('content')
    @php
        $oldAmount = (int) old('amount', $default);
        $isPreset = in_array($oldAmount, $amounts, true);
        $freq = old('frequency', $monthly ? 'monthly' : 'once');
        $monthlyOn = config('psychoafia.donations.monthly', true);
        $payWith = old('pay_with', $mpesaReady || ! $cardReady ? 'mpesa' : 'card');
        $anyReady = $mpesaReady || $cardReady;
    @endphp

    {{-- Intro --}}
    <section class="border-b border-slate-200/70 bg-brand-50/60">
        <div class="container-site grid items-center gap-10 py-14 lg:grid-cols-[1.15fr_1fr] lg:gap-14 lg:py-20">
            <div>
                <p class="flex items-center gap-2 text-sm font-semibold uppercase tracking-[0.1em] text-brand-800"><x-icon name="heart" class="size-4" /> The {{ $fund }}</p>
                <h1 class="mt-4 text-[2.5rem] leading-[1.05] sm:text-6xl">{{ config('psychoafia.donations.title', 'Sponsor therapy for someone who cannot afford it') }}</h1>
                <p class="mt-6 max-w-2xl text-lg leading-relaxed text-slate-600 sm:text-xl">
                    {{ config('psychoafia.donations.intro') }}
                    KES {{ number_format($sessionCost) }} funds one full session.
                </p>

                @if (config('psychoafia.donations.show_stats', true))
                    <div class="mt-9 grid max-w-2xl gap-4 sm:grid-cols-3">
                        @foreach ([['heart', 'KES '.number_format($stats['raised']), 'Raised so far'], ['sparkles', number_format($stats['sessions']), 'Sessions funded'], ['users', number_format($stats['donors']), \Illuminate\Support\Str::plural('Donor', $stats['donors'])]] as [$icon, $value, $label])
                            <div class="rounded-2xl border border-slate-200 bg-white/80 p-5">
                                <x-icon :name="$icon" class="size-5 text-brand-800" />
                                <p class="mt-3 text-2xl font-semibold tracking-tight text-brand-950">{{ $value }}</p>
                                <p class="text-sm text-slate-600">{{ $label }}</p>
                            </div>
                        @endforeach
                    </div>
                @endif
            </div>

            @if ($uses)
                <div class="rounded-3xl border border-slate-200 bg-white/80 p-7 sm:p-8">
                    <p class="text-sm font-semibold uppercase tracking-[0.1em] text-brand-950">Where your money goes</p>
                    <ul class="mt-5 space-y-4">
                        @foreach ($uses as $use)
                            <li class="flex gap-3 text-[17px] leading-snug text-slate-700">
                                <span class="mt-0.5 grid size-5 shrink-0 place-items-center rounded-full border-2 border-brand-800 text-brand-800"><x-icon name="check" class="size-3" /></span>
                                {{ $use }}
                            </li>
                        @endforeach
                    </ul>
                </div>
            @endif
        </div>
    </section>

    {{-- Form --}}
    <section class="py-14 lg:py-20" id="give">
        <div class="container-site">
            <div class="mx-auto max-w-3xl rounded-[2rem] border border-slate-200 bg-white p-6 shadow-sm sm:p-10">
                <h2 class="text-3xl sm:text-4xl">{{ $cardReady ? 'Make your gift' : 'Donate with M-Pesa' }}</h2>
                <p class="mt-2 text-lg text-slate-600">{{ $cardReady ? 'Give with M-Pesa, or by card or bank.' : 'We send a payment prompt to your phone – approve it with your M-Pesa PIN.' }}</p>

                @unless ($anyReady)
                    <div class="mt-6 rounded-xl border border-amber-200 bg-amber-50 px-4 py-3 text-sm text-amber-900">
                        Online giving is not open yet. To give now, please <a href="{{ route('contact') }}" class="font-semibold underline">contact us</a>.
                    </div>
                @endunless

                <form method="POST" action="{{ route('donate.store') }}" class="mt-8 space-y-7" data-donate novalidate>
                    @csrf
                    {{-- Amount --}}
                    <fieldset>
                        <legend class="mb-3 text-[17px] font-medium text-brand-950">Choose an amount</legend>
                        <div class="flex flex-wrap gap-3">
                            @foreach ($amounts as $a)
                                <label class="cursor-pointer">
                                    <input type="radio" name="preset" value="{{ $a }}" class="peer sr-only" @checked($isPreset && $oldAmount === $a) data-donate-preset>
                                    <span class="block rounded-full border border-slate-200 px-5 py-2.5 text-[17px] text-slate-700 transition hover:border-brand-300 peer-checked:border-brand-900 peer-checked:bg-brand-50 peer-checked:text-brand-950 peer-focus-visible:ring-4 peer-focus-visible:ring-brand-100">KES {{ number_format($a) }}</span>
                                </label>
                            @endforeach
                        </div>
                        <input type="number" inputmode="numeric" min="1" step="1" placeholder="Or enter another amount (KES)" value="{{ $isPreset ? '' : ($oldAmount ?: '') }}"
                               class="input mt-4 rounded-full px-5 py-3 text-[17px] @error('amount') input-error @enderror" data-donate-custom aria-label="Another amount in KES">
                        <input type="hidden" name="amount" value="{{ $oldAmount }}" data-donate-amount>
                        <p class="mt-2 text-sm text-slate-500" data-donate-impact></p>
                        @error('amount') <p class="field-error">{{ $message }}</p> @enderror
                    </fieldset>

                    {{-- Frequency --}}
                    @if ($monthlyOn)
                        <fieldset>
                            <legend class="mb-3 text-[17px] font-medium text-brand-950">How often?</legend>
                            <div class="grid grid-cols-2 gap-3">
                                @foreach (['once' => 'One-off gift', 'monthly' => 'Monthly giving'] as $value => $label)
                                    <label class="cursor-pointer">
                                        <input type="radio" name="frequency" value="{{ $value }}" class="peer sr-only" @checked($freq === $value) data-donate-frequency>
                                        <span class="block rounded-full border border-slate-200 px-4 py-3 text-center text-[17px] text-slate-700 transition hover:border-brand-300 peer-checked:border-brand-900 peer-checked:bg-brand-50 peer-checked:text-brand-950 peer-focus-visible:ring-4 peer-focus-visible:ring-brand-100">{{ $label }}</span>
                                    </label>
                                @endforeach
                            </div>
                            <p class="mt-2 hidden text-sm text-slate-500" data-donate-monthly-note>We’ll send you an SMS reminder each month with a link to give again. Nothing is taken from your M-Pesa automatically.</p>
                        </fieldset>
                    @else
                        <input type="hidden" name="frequency" value="once">
                    @endif

                    {{-- Pay with --}}
                    @if ($cardReady)
                        <fieldset>
                            <legend class="mb-3 text-[17px] font-medium text-brand-950">Pay with</legend>
                            <div class="grid gap-3 sm:grid-cols-2">
                                @foreach (array_filter(['mpesa' => $mpesaReady ? ['M-Pesa', 'smartphone', 'A prompt on your phone – enter your PIN.'] : null, 'card' => [$cardLabel, 'credit-card', 'Visa, Mastercard or bank, on Pesapal’s secure page.']]) as $value => [$label, $icon, $hint])
                                    <label class="cursor-pointer">
                                        <input type="radio" name="pay_with" value="{{ $value }}" class="peer sr-only" @checked($payWith === $value) data-donate-pay>
                                        <span class="flex h-full items-start gap-3 rounded-2xl border border-slate-200 px-5 py-4 transition hover:border-brand-300 peer-checked:border-brand-900 peer-checked:bg-brand-50 peer-focus-visible:ring-4 peer-focus-visible:ring-brand-100">
                                            <x-icon :name="$icon" class="mt-0.5 size-5 shrink-0 text-brand-800" />
                                            <span>
                                                <span class="block text-[17px] font-medium text-brand-950">{{ $label }}</span>
                                                <span class="block text-sm text-slate-500">{{ $hint }}</span>
                                            </span>
                                        </span>
                                    </label>
                                @endforeach
                            </div>
                            @error('pay_with') <p class="field-error">{{ $message }}</p> @enderror
                        </fieldset>
                    @else
                        <input type="hidden" name="pay_with" value="mpesa">
                    @endif

                    {{-- Details --}}
                    <div class="grid gap-5 sm:grid-cols-2">
                        <div>
                            <label for="d-phone" class="label"><span data-pay-show="mpesa">M-Pesa number</span><span data-pay-show="card" class="hidden">Phone number (optional)</span></label>
                            <input id="d-phone" name="phone" type="tel" inputmode="tel" value="{{ old('phone', auth()->user()?->phone) }}" placeholder="0712 345 678" required autocomplete="tel"
                                   class="input rounded-full px-5 py-3 text-[17px] @error('phone') input-error @enderror">
                            @error('phone') <p class="field-error">{{ $message }}</p> @enderror
                        </div>
                        <div data-donate-name>
                            <label for="d-name" class="label">Your name (optional)</label>
                            <input id="d-name" name="name" value="{{ old('name', auth()->user()?->name) }}" placeholder="Jane Wanjiru" autocomplete="name" class="input rounded-full px-5 py-3 text-[17px]">
                        </div>
                    </div>
                    <div>
                        <label for="d-email" class="label">Email for your receipt <span data-pay-show="mpesa">(optional)</span></label>
                        <input id="d-email" name="email" type="email" value="{{ old('email', auth()->user()?->email) }}" placeholder="you@example.com" autocomplete="email"
                               class="input rounded-full px-5 py-3 text-[17px] @error('email') input-error @enderror">
                        @error('email') <p class="field-error">{{ $message }}</p> @enderror
                    </div>
                    <div>
                        <label for="d-message" class="label">Message of hope (optional)</label>
                        <textarea id="d-message" name="message" rows="3" maxlength="500" placeholder="A few words for the person your gift supports." class="input rounded-2xl px-5 py-3 text-[17px]">{{ old('message') }}</textarea>
                    </div>

                    <label class="flex cursor-pointer items-center justify-between gap-4 rounded-2xl border border-slate-200 px-5 py-4">
                        <span>
                            <span class="block text-[17px] font-medium text-brand-950">Give anonymously</span>
                            <span class="block text-sm text-slate-500">Your name will not be saved or shown anywhere.</span>
                        </span>
                        <input type="checkbox" name="anonymous" value="1" class="peer sr-only" @checked(old('anonymous')) data-donate-anon>
                        <span class="relative h-7 w-12 shrink-0 rounded-full bg-slate-200 transition after:absolute after:left-1 after:top-1 after:size-5 after:rounded-full after:bg-white after:shadow after:transition peer-checked:bg-brand-700 peer-checked:after:translate-x-5 peer-focus-visible:ring-4 peer-focus-visible:ring-brand-100"></span>
                    </label>

                    <button type="submit" class="flex w-full items-center justify-center gap-2 rounded-full bg-brand-950 px-6 py-4 text-lg font-semibold text-white shadow-lg shadow-brand-900/20 transition hover:bg-brand-900 disabled:cursor-not-allowed disabled:opacity-50" @disabled(! $anyReady) data-donate-submit>
                        <x-icon name="heart" class="size-5" /> <span data-donate-label>Donate KES {{ number_format($oldAmount) }}</span>
                    </button>
                    <p class="text-center text-xs text-slate-500">
                        <span data-pay-show="mpesa">Payments go straight to {{ config('psychoafia.name') }} through Safaricom M-Pesa. We never see your PIN.</span>
                        <span data-pay-show="card" class="hidden">You’ll pay on Pesapal’s secure page and come straight back here. We never see your card details.</span>
                    </p>
                </form>
            </div>
        </div>
    </section>

    @php
        $donateConfig = json_encode(['cost' => $sessionCost, 'min' => (int) config('psychoafia.donations.min_amount', 50)], JSON_HEX_TAG | JSON_HEX_APOS | JSON_HEX_QUOT | JSON_HEX_AMP);
    @endphp
    <script>window.donateConfig = {!! $donateConfig !!};</script>
@endsection
