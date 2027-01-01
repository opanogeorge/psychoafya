@extends('layouts.portal')

@section('title', 'Video consultation')
@section('subtitle', ($appointment->service?->name ?? 'Consultation').' with '.($appointment->doctor?->display_name ?? 'your clinician').' · '.$appointment->confirmed_for?->format('D j M, g:i a'))

@section('content')
    <div class="mx-auto max-w-5xl space-y-4">
        <div class="h-[min(72vh,44rem)]">
            @include('consultation.partials.video', ['role' => 'patient', 'joinUrl' => $joinUrl, 'fallbackUrl' => $fallbackUrl])
        </div>
        <div class="flex flex-wrap items-center justify-between gap-3 text-sm text-slate-500">
            <p>Find a quiet, private place. If the video stops, reload this page or use the Zoom app link.</p>
            <a href="{{ route('patient.appointments.show', $appointment) }}" class="font-semibold text-brand-700 hover:underline">Back to my appointment</a>
        </div>
    </div>
@endsection
