@extends(($portal ?? false) ? 'layouts.portal' : 'layouts.app')

@section('title', ($card ?? false) ? 'Confirming your payment' : 'Complete payment on your phone')

@push('head')
    <meta name="robots" content="noindex">
@endpush

@section('content')
    <section @class(['bg-gradient-to-br from-brand-50 via-sand-50 to-white py-16 sm:py-24' => ! ($portal ?? false), 'py-6' => $portal ?? false])>
        <div @class(['max-w-lg', 'container-site' => ! ($portal ?? false), 'mx-auto' => $portal ?? false])>
            <div class="card p-8 text-center sm:p-10" data-payment-waiting
                 data-status-url="{{ $statusUrl }}" data-done-url="{{ $doneUrl }}">
                <div data-state="waiting">
                    <span class="relative mx-auto grid size-20 place-items-center">
                        <span class="absolute inset-0 animate-ping rounded-full bg-emerald-200 opacity-60"></span>
                        <span class="relative grid size-20 place-items-center rounded-full bg-emerald-600 text-white"><x-icon :name="($card ?? false) ? 'credit-card' : 'smartphone'" class="size-9" /></span>
                    </span>
                    @if ($card ?? false)
                        <h1 class="mt-7 text-3xl font-medium">Confirming your payment</h1>
                        <p class="mt-3 text-slate-600">We’re checking your card or bank payment of <strong class="text-slate-900">{{ $appointment->amount_label }}</strong> with Pesapal.</p>
                        <p class="mt-6 text-sm text-slate-500" data-message>Waiting for the bank to confirm your payment…</p>
                    @else
                        <h1 class="mt-7 text-3xl font-medium">Check your phone</h1>
                        <p class="mt-3 text-slate-600">We’ve sent an M-Pesa request for <strong class="text-slate-900">{{ $appointment->amount_label }}</strong> to <strong class="text-slate-900">{{ substr($payment->phone, 0, 6) }}•••{{ substr($payment->phone, -3) }}</strong>. Enter your M-Pesa PIN to pay.</p>
                        <p class="mt-6 text-sm text-slate-500" data-message>Waiting for you to enter your M-Pesa PIN…</p>
                    @endif
                    <div class="mx-auto mt-4 h-1.5 w-40 overflow-hidden rounded-full bg-slate-100"><div class="h-full w-1/3 animate-pulse rounded-full bg-emerald-500"></div></div>
                </div>

                <div data-state="paid" class="hidden">
                    <span class="mx-auto grid size-20 place-items-center rounded-full bg-emerald-100 text-emerald-700"><x-icon name="check" class="size-10" /></span>
                    <h1 class="mt-7 text-3xl font-medium">Payment received</h1>
                    <p class="mt-3 text-slate-600" data-message></p>
                    <p class="mt-2 text-sm text-slate-500">Your appointment request has been sent to the clinic. Taking you to your booking…</p>
                </div>

                <div data-state="failed" class="hidden">
                    <span class="mx-auto grid size-20 place-items-center rounded-full bg-rose-100 text-rose-700"><x-icon name="x" class="size-10" /></span>
                    <h1 class="mt-7 text-3xl font-medium">Payment not completed</h1>
                    <p class="mt-3 text-slate-600" data-message></p>
                    <a href="{{ $retryUrl }}" class="btn-primary mt-7">Try again</a>
                </div>

                <div data-state="slow" class="mt-8 hidden border-t border-slate-100 pt-6 text-sm text-slate-600">
                    @if ($card ?? false)
                        <p>Still waiting? If the payment didn’t go through, <a href="{{ $retryUrl }}" class="font-semibold text-brand-700 underline">try again</a>.</p>
                    @else
                        <p>Didn’t get the prompt? Make sure your phone is on, unlocked and has network, then <a href="{{ $retryUrl }}" class="font-semibold text-brand-700 underline">send it again</a>.</p>
                    @endif
                    <p class="mt-2">Already paid? Keep this page open, as it may take a minute to update.</p>
                </div>

                <p class="mt-8 font-mono text-xs text-slate-400">Ref {{ $appointment->reference }}</p>
            </div>
        </div>
    </section>
@endsection
