@extends('layouts.app')

@section('title', 'Your gift')

@section('content')
    <section class="py-16 lg:py-24">
        <div class="container-site">
            <div class="mx-auto max-w-xl rounded-[2rem] border border-slate-200 bg-white p-8 text-center shadow-sm sm:p-12"
                 data-donation-status="{{ $donation->status }}" data-donation-url="{{ route('donate.status', $donation) }}">

                {{-- waiting --}}
                <div @class(['hidden' => $donation->status !== 'pending']) data-state="pending">
                    <div class="mx-auto grid size-20 place-items-center rounded-full bg-brand-50">
                        <x-icon :name="$donation->method === 'card' ? 'credit-card' : 'smartphone'" class="size-9 animate-pulse text-brand-700" />
                    </div>
                    @if ($donation->method === 'card')
                        <h1 class="mt-6 text-3xl">Confirming your gift</h1>
                        <p class="mt-3 text-lg text-slate-600">We’re checking your card or bank payment of <strong>KES {{ number_format((float) $donation->amount) }}</strong> with Pesapal.</p>
                        <p class="mt-6 text-sm text-slate-500">This page updates by itself. If you closed the payment page without paying, <a href="{{ route('donate.index', ['amount' => (int) $donation->amount]) }}#give" class="font-semibold text-brand-700 underline">start again</a>.</p>
                    @else
                    <h1 class="mt-6 text-3xl">Check your phone</h1>
                    <p class="mt-3 text-lg text-slate-600">We sent an M-Pesa request for <strong>KES {{ number_format((float) $donation->amount) }}</strong> to <strong>{{ substr($donation->phone, 0, 6) }}•••{{ substr($donation->phone, -3) }}</strong>. Enter your M-Pesa PIN to complete your gift.</p>
                    <p class="mt-6 text-sm text-slate-500">This page updates by itself.</p>
                    @endif
                </div>

                {{-- thank you --}}
                <div @class(['hidden' => $donation->status !== 'paid']) data-state="paid">
                    <div class="mx-auto grid size-20 place-items-center rounded-full bg-emerald-50">
                        <x-icon name="heart" class="size-9 text-emerald-600" />
                    </div>
                    <h1 class="mt-6 text-3xl">Thank you{{ $donation->name ? ', '.$donation->name : '' }}!</h1>
                    <p class="mt-3 text-lg text-slate-600">Your gift of <strong>KES {{ number_format((float) $donation->amount) }}</strong> to the {{ $fund }} has been received. {{ \App\Services\Donations::impact((int) $donation->amount) }}</p>
                    @if ($donation->frequency === 'monthly')
                        <p class="mt-3 text-slate-600">We’ll send you a reminder next month. Nothing is taken automatically.</p>
                    @endif
                    <p class="mt-3 text-sm text-slate-500">Reference {{ $donation->reference }}@if ($donation->email) · a receipt is on its way to your email @endif</p>
                    <div class="mt-8 flex flex-wrap justify-center gap-3">
                        <a href="{{ route('home') }}" class="btn-primary rounded-full px-6 py-3">Back to home</a>
                        <a href="{{ route('donate.index') }}" class="btn rounded-full border border-slate-200 px-6 py-3 text-brand-950 hover:bg-slate-50">Give again</a>
                    </div>
                </div>

                {{-- not completed --}}
                <div @class(['hidden' => ! in_array($donation->status, ['failed', 'cancelled'], true)]) data-state="failed">
                    <div class="mx-auto grid size-20 place-items-center rounded-full bg-rose-50">
                        <x-icon name="x" class="size-9 text-rose-600" />
                    </div>
                    <h1 class="mt-6 text-3xl">The gift was not completed</h1>
                    <p class="mt-3 text-lg text-slate-600" data-failed-message>{{ \App\Services\Mpesa::explain($donation->result_code, $donation->result_desc) }}</p>
                    <p class="mt-2 text-sm text-slate-500">No money was taken.</p>
                    <a href="{{ route('donate.index', ['amount' => (int) $donation->amount, 'monthly' => $donation->frequency === 'monthly' ? 1 : null]) }}#give" class="btn-primary mt-8 rounded-full px-6 py-3">Try again</a>
                </div>
            </div>
        </div>
    </section>
@endsection
