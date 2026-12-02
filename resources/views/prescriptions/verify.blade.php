@extends('layouts.app')

@section('title', 'Verify a prescription – '.config('psychoafia.name'))

@push('head')
    <meta name="robots" content="noindex">
@endpush

@section('content')
    <section class="bg-gradient-to-b from-brand-50 to-white">
        <div class="mx-auto max-w-lg px-5 py-14">
            <div class="card p-8">
                <p class="text-sm font-semibold uppercase tracking-wider text-brand-700">For pharmacists</p>
                <h1 class="mt-1 font-serif text-3xl text-brand-950">Verify a one-time prescription</h1>
                <p class="mt-2 text-sm text-slate-600">Enter the code printed at the top of the prescription from {{ config('psychoafia.name') }}. After dispensing, tick <strong>Dispensed</strong> on the next page – this cancels the prescription so it can’t be used again.</p>
                @isset($notFound)
                    <p class="mt-4 rounded-xl bg-rose-50 px-4 py-3 text-sm text-rose-800">No prescription found for “{{ $notFound }}”. Check the code and try again, or call {{ config('psychoafia.contact.phone') }}.</p>
                @endisset
                <form method="GET" action="{{ route('rx.verify') }}" class="mt-6 flex gap-2">
                    <label for="code" class="sr-only">Prescription code</label>
                    <input id="code" name="code" value="{{ request('code') }}" required autocomplete="off" autocapitalize="characters" spellcheck="false" class="input font-mono text-lg uppercase tracking-widest" placeholder="RX-XXXX-XXXX">
                    <button class="btn-primary">Check</button>
                </form>
            </div>
        </div>
    </section>
@endsection
