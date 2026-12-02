@extends('layouts.app')

@section('title', 'Waiting room – '.config('psychoafia.name'))

@push('head')
    <meta name="robots" content="noindex">
@endpush

@section('content')
    @php $remote = $appointment->isRemote(); @endphp
    <section class="bg-gradient-to-b from-brand-50 to-white">
        <div class="mx-auto max-w-2xl px-5 py-12 sm:py-16" data-waiting-room data-status-url="{{ $statusUrl }}" data-checkin-url="{{ $checkInUrl }}">
            <p class="text-center text-sm font-semibold uppercase tracking-wider text-brand-700">{{ $remote ? 'Virtual waiting room' : 'Waiting room' }}</p>
            <h1 class="mt-2 text-center font-serif text-3xl text-brand-950 sm:text-4xl">Hello {{ \Illuminate\Support\Str::before(trim($appointment->full_name), ' ') }}</h1>
            <p class="mt-2 text-center text-slate-600">
                {{ $appointment->service?->name ?? 'Consultation' }} with <strong>{{ $appointment->doctor?->display_name ?? 'your clinician' }}</strong>
                · {{ $appointment->bookedAt()?->format('D j M, g:i a') ?? $appointment->time_label }}
            </p>

            @if (session('status'))
                <p class="mx-auto mt-5 max-w-md rounded-xl bg-emerald-50 px-4 py-2 text-center text-sm text-emerald-800">{{ session('status') }}</p>
            @endif

            <div class="card mt-8 overflow-hidden p-0 text-center">
                {{-- Called --}}
                <div data-state="called" @class(['p-8', 'hidden' => $status['state'] !== 'called'])>
                    <span class="mx-auto grid size-16 animate-pulse place-items-center rounded-full bg-emerald-100 text-emerald-700"><x-icon name="{{ $remote ? 'video' : 'users' }}" class="size-8" /></span>
                    <p class="mt-4 text-2xl font-semibold text-slate-900">It’s your turn!</p>
                    <p class="mt-1 text-slate-600">{{ $appointment->doctor?->display_name ?? 'Your clinician' }} is ready to see you now.</p>
                    @if ($remote)
                        <a href="{{ $status['join_url'] ?: '#' }}" target="_blank" rel="noopener" class="btn-primary mt-6 px-8 py-4 text-lg {{ $status['join_url'] ? '' : 'hidden' }}" data-join>
                            <x-icon name="video" class="size-5" /> Join the video consultation
                        </a>
                        <p class="mt-3 text-sm text-slate-500" data-password>{{ $status['password'] ? 'Passcode: '.$status['password'] : '' }}</p>
                        <p class="mt-2 text-sm text-amber-700 {{ $status['join_url'] ? 'hidden' : '' }}" data-no-link>The video link is being prepared – it will appear here in a moment.</p>
                    @else
                        <p class="mt-6 rounded-xl bg-emerald-50 p-4 font-medium text-emerald-900">{{ config('psychoafia.notify.queue_call.join_in_person') }}</p>
                    @endif
                </div>

                {{-- Waiting --}}
                <div data-state="waiting" @class(['p-8', 'hidden' => $status['state'] !== 'waiting'])>
                    <p class="text-sm font-medium uppercase tracking-wide text-slate-500">Your place in the queue</p>
                    <p class="mt-2 font-serif text-7xl text-brand-800" data-position>{{ $status['position'] ?? '–' }}</p>
                    <p class="mt-2 text-slate-600" data-wait>
                        @if ($status['position'] === 1) You’re next. @endif
                        @if ($status['wait_minutes'] !== null) About {{ $status['wait_minutes'] }} min. @endif
                    </p>
                    <p class="mt-6 text-sm text-slate-500">Keep this page open – it updates by itself and will chime when the doctor calls you. {{ $remote ? 'Make sure Zoom works on your phone or computer and you are somewhere private.' : '' }}</p>
                </div>

                {{-- Not checked in yet --}}
                <div data-state="not_checked_in" @class(['p-8', 'hidden' => $status['state'] !== 'not_checked_in'])>
                    <p class="text-lg font-medium text-slate-900">Ready for your appointment?</p>
                    <p class="mt-1 text-slate-600">Check in to join {{ $appointment->doctor?->display_name ?? 'your clinician' }}’s queue.</p>
                    <form method="POST" action="{{ $checkInUrl }}" class="mt-6 {{ $status['can_check_in'] ? '' : 'hidden' }}" data-checkin-form>
                        @csrf
                        <button class="btn-primary px-8 py-3 text-base"><x-icon name="check" class="size-5" /> I’m ready – check me in</button>
                    </form>
                    <p class="mt-4 text-sm text-slate-500 {{ $status['can_check_in'] ? 'hidden' : '' }}" data-checkin-later>Check-in opens {{ config('psychoafia.queue.checkin_opens_minutes', 60) }} minutes before your booked time on the day of your appointment.</p>
                </div>

                {{-- Finished / other --}}
                <div data-state="done" @class(['p-8', 'hidden' => ! in_array($status['state'], ['done', 'cancelled', 'pending'], true)])>
                    <p class="text-lg font-medium text-slate-900" data-done-text>
                        {{ $status['state'] === 'done' ? 'Your consultation is complete. Thank you!' : ($status['state'] === 'pending' ? 'Your appointment is not confirmed yet – we’ll send the time soon.' : 'This appointment is no longer active.') }}
                    </p>
                </div>
            </div>

            <p class="mt-6 text-center text-sm text-slate-500">Need help? Call {{ config('psychoafia.contact.phone') }}. In an emergency call 999 / 1199.</p>
        </div>
    </section>
@endsection
