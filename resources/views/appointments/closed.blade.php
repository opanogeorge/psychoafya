@extends('layouts.app')

@section('title', 'Book an appointment')

@section('content')
    <section class="py-14 lg:py-16">
        <div class="container-site max-w-xl text-center">
            <span class="mx-auto grid size-16 place-items-center rounded-full bg-brand-100 text-brand-700"><x-icon name="phone" class="size-7" /></span>
            <h1 class="mt-6 text-4xl font-medium">Please call us to book</h1>
            <p class="mt-4 text-lg text-slate-600">Online booking is not available at the moment. Our team will be happy to arrange your appointment by phone.</p>
            @if (config('psychoafia.booking.notice'))
                <p class="mt-4 rounded-xl bg-sky-50 p-4 text-sky-900">{{ config('psychoafia.booking.notice') }}</p>
            @endif
            <div class="mt-8 flex flex-wrap justify-center gap-3">
                <a href="tel:{{ preg_replace('/\s+/', '', config('psychoafia.contact.phone')) }}" class="btn-primary px-6 py-3.5 text-base"><x-icon name="phone" class="size-4" /> {{ config('psychoafia.contact.phone') }}</a>
                @if (config('psychoafia.contact.whatsapp'))
                    <a href="https://wa.me/{{ config('psychoafia.contact.whatsapp') }}" class="btn-secondary px-6 py-3.5 text-base" target="_blank" rel="noopener">WhatsApp us</a>
                @endif
            </div>
        </div>
    </section>
@endsection
