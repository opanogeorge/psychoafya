@extends('layouts.app')

@section('title', 'Request received')

@push('head')
    <meta name="robots" content="noindex">
@endpush

@section('content')
    <section class="py-12 lg:py-14">
        <div class="container-site max-w-2xl text-center">
            <span class="mx-auto grid size-16 place-items-center rounded-full bg-brand-100 text-brand-700">
                <x-icon name="check" class="size-8" />
            </span>
            <h1 class="mt-6 text-4xl font-medium">Thank you, we’ve received your request</h1>
            <p class="mt-4 text-lg text-slate-600">
                Our team will contact you to confirm your appointment, usually within one working day.
            </p>

            @if ($appointment)
                <div class="card mt-10 p-7 text-left">
                    <div class="flex items-center justify-between border-b border-slate-100 pb-4">
                        <span class="text-sm text-slate-500">Your reference</span>
                        <span class="font-mono text-lg font-semibold text-brand-800">{{ $appointment->reference }}</span>
                    </div>
                    <dl class="mt-4 grid gap-3 text-sm sm:grid-cols-2">
                        <div><dt class="text-slate-500">Service</dt><dd class="font-medium text-slate-900">{{ $appointment->service?->name ?? 'To be advised' }}</dd></div>
                        <div><dt class="text-slate-500">Type</dt><dd class="font-medium text-slate-900">{{ $appointment->mode_label }}</dd></div>
                        <div><dt class="text-slate-500">Preferred date</dt><dd class="font-medium text-slate-900">{{ $appointment->preferred_date->format('l, j F Y') }}</dd></div>
                        <div><dt class="text-slate-500">Preferred time</dt><dd class="font-medium text-slate-900">{{ $appointment->time_label }}</dd></div>
                    </dl>
                    @if ($appointment->isRemote())
                        <p class="mt-5 rounded-xl bg-sky-50 p-4 text-sm text-sky-900"><strong>Video consultation:</strong> once your time is confirmed we’ll send you a secure link by SMS{{ $appointment->email ? ' and email' : '' }}. Please join from a private, quiet place.</p>
                    @endif
                    <p class="mt-5 text-sm text-slate-500">We will call you on <strong class="text-slate-700">{{ $appointment->phone }}</strong>. Please keep your reference handy.</p>
                </div>
            @endif

            <div class="mt-10 flex flex-wrap justify-center gap-3">
                <a href="{{ route('home') }}" class="btn-secondary">Back to home</a>
                <a href="{{ route('services.index') }}" class="btn-ghost">Read about our services</a>
            </div>

            <p class="mt-12 text-sm text-slate-500">
                If things get worse before your appointment, call Kenya Red Cross on <a href="tel:1199" class="font-semibold text-slate-700 underline">1199</a> (24/7) or emergency services on <a href="tel:999" class="font-semibold text-slate-700 underline">999 / 112</a>.
            </p>
        </div>
    </section>
@endsection
