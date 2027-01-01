<!DOCTYPE html>
<html lang="en" class="h-full">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <meta name="csrf-token" content="{{ csrf_token() }}">
    <meta name="robots" content="noindex">
    <title>Consultation {{ $appointment->reference }} · {{ config('psychoafia.name') }}</title>
    <link href="https://fonts.bunny.net/css?family=figtree:400,500,600,700,800" rel="stylesheet">
    @vite(['resources/css/app.css', 'resources/js/app.js'])
</head>
<body class="h-full bg-slate-100 text-slate-700">
    <div class="flex h-full flex-col">
        <header class="flex flex-wrap items-center justify-between gap-3 border-b border-slate-200 bg-white px-4 py-3">
            <div class="flex min-w-0 items-center gap-3">
                <a href="{{ route('doctor.appointments.show', $appointment) }}" class="rounded-lg p-2 text-slate-500 hover:bg-slate-100" title="Back to the appointment"><x-icon name="chevron-left" class="size-5" /></a>
                <div class="min-w-0">
                    <p class="truncate font-semibold text-slate-900">{{ $appointment->full_name }} <span class="font-normal text-slate-400">· {{ $appointment->reference }}</span></p>
                    <p class="truncate text-xs text-slate-500">{{ $appointment->service?->name ?? 'Consultation' }} · {{ $appointment->confirmed_for?->format('D j M, g:i a') }}</p>
                </div>
            </div>
            <div class="flex items-center gap-2 text-sm">
                <button type="button" class="btn-ghost btn-sm hidden lg:inline-flex" data-room-layout title="Switch layout"><x-icon name="layers" class="size-4" /> Layout</button>
                <a href="{{ route('doctor.appointments.show', $appointment) }}" class="btn-secondary btn-sm">Appointment</a>
            </div>
        </header>

        <div class="grid min-h-0 flex-1 gap-3 p-3 lg:grid-cols-[minmax(0,1.15fr)_minmax(26rem,1fr)]" data-room-grid>
            <section class="min-h-[28rem] lg:min-h-0">
                @include('consultation.partials.video', ['role' => 'host', 'joinUrl' => $joinUrl, 'fallbackUrl' => $fallbackUrl])
            </section>
            <section class="min-h-[40rem] overflow-hidden rounded-2xl border border-slate-200 bg-white lg:min-h-0">
                <iframe src="{{ route('doctor.clerking.edit', [$appointment, 'embed' => 1]) }}" title="Clerking form" class="size-full" data-room-notes></iframe>
            </section>
        </div>
    </div>
    @include('partials.toast')
</body>
</html>
