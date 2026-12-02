@extends('layouts.app')

@section('title', 'See another consultant? – '.config('psychoafia.name'))

@push('head')
    <meta name="robots" content="noindex">
@endpush

@section('content')
    <section class="bg-gradient-to-b from-brand-50 to-white">
        <div class="mx-auto max-w-xl px-5 py-14">
            <div class="card p-8 text-center">
                @if (isset($done))
                    <span class="mx-auto grid size-14 place-items-center rounded-full bg-emerald-100 text-emerald-700"><x-icon name="check" class="size-7" /></span>
                    <p class="mt-4 text-lg font-medium text-slate-900">{{ $done }}</p>
                    @if ($appointment->status === 'confirmed' && config('psychoafia.queue.enabled'))
                        <a href="{{ $roomUrl }}" class="btn-primary mt-6">Open my waiting room</a>
                    @endif
                @elseif ($answered)
                    <p class="text-lg font-medium text-slate-900">You’ve already answered this.</p>
                    <p class="mt-2 text-slate-600">{{ $answered === 'accepted' ? 'You were referred to another consultant.' : 'You chose to keep waiting.' }}</p>
                    <a href="{{ $appointment->waitingRoomUrl() }}" class="btn-secondary mt-6">Open my waiting room</a>
                @else
                    <h1 class="font-serif text-2xl text-brand-950">We’re sorry for the wait, {{ \Illuminate\Support\Str::before(trim($appointment->full_name), ' ') }}</h1>
                    <p class="mt-3 text-slate-600">You were booked for {{ $appointment->bookedAt()?->format('D j M, g:i a') }} with {{ $appointment->doctor?->display_name ?? 'your clinician' }} and haven’t been seen yet.</p>
                    <p class="mt-3 font-medium text-slate-900">Would you like to be referred to another available consultant? You’ll be first in their queue.</p>
                    <div class="mt-6 flex flex-col gap-3 sm:flex-row sm:justify-center">
                        <form method="POST" action="{{ $yesUrl }}">@csrf<button @class(['w-full', 'btn-primary' => $answer === 'yes', 'btn-secondary' => $answer !== 'yes'])>Yes, refer me</button></form>
                        <form method="POST" action="{{ $noUrl }}">@csrf<button @class(['w-full', 'btn-primary' => $answer === 'no', 'btn-secondary' => $answer !== 'no'])>No, I’ll keep waiting</button></form>
                    </div>
                @endif
            </div>
        </div>
    </section>
@endsection
