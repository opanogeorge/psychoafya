{{-- Staff/doctor view of a video appointment's link. Expects $appointment and $meetingRoute (route name for "create Zoom meeting"). --}}
@if ($appointment->isRemote())
    <section class="card overflow-hidden">
        <div class="flex items-center justify-between gap-3 bg-sky-50 px-6 py-4">
            <h3 class="flex items-center gap-2 font-sans text-base font-semibold text-sky-900"><x-icon name="video" class="size-5" /> Video consultation</h3>
            @if ($appointment->hasMeeting())
                <span class="rounded-full bg-white px-2.5 py-1 text-xs font-medium text-sky-800 ring-1 ring-sky-200">{{ $appointment->meeting_provider === 'zoom' ? 'Zoom' : 'Link added' }}</span>
            @endif
        </div>

        <div class="space-y-4 p-6 text-sm">
            @if ($appointment->remote_location)
                <p><span class="text-slate-500">Patient’s location during session:</span> <strong class="text-slate-900">{{ $appointment->remote_location }}</strong></p>
            @endif
            @if ($appointment->telehealth_consent_at)
                <p class="flex items-center gap-1.5 text-xs text-slate-500"><x-icon name="check" class="size-3.5 text-brand-600" /> Video consent given {{ $appointment->telehealth_consent_at->format('j M Y') }}</p>
            @endif

            @if ($appointment->hasMeeting())
                <div class="flex flex-wrap gap-2">
                    @if ($appointment->meeting_provider === 'zoom' && str_starts_with($meetingRoute, 'doctor.') && \App\Services\Zoom::roomEnabled() && $appointment->status === 'confirmed')
                        <a href="{{ route('doctor.appointments.room', $appointment) }}" class="btn-primary btn-sm"><x-icon name="video" class="size-4" /> Open consultation room</a>
                        <a href="{{ route('doctor.appointments.start', $appointment) }}" target="_blank" rel="noopener" class="btn-secondary btn-sm">Start in Zoom app</a>
                    @elseif ($appointment->meeting_provider === 'zoom')
                        <a href="{{ route(str_replace('.meeting', '.start', $meetingRoute), $appointment) }}" target="_blank" rel="noopener" class="btn-primary btn-sm"><x-icon name="video" class="size-4" /> Start as host</a>
                    @else
                        <a href="{{ $appointment->meeting_join_url }}" target="_blank" rel="noopener" class="btn-primary btn-sm"><x-icon name="video" class="size-4" /> Open meeting</a>
                    @endif
                    <button type="button" class="btn-secondary btn-sm" data-copy="{{ $appointment->meeting_join_url }}">Copy patient link</button>
                </div>
                <p class="break-all text-xs text-slate-500">{{ $appointment->meeting_join_url }}</p>
                @if ($appointment->meeting_password)
                    <p class="text-xs text-slate-600">Passcode: <span class="font-mono font-semibold">{{ $appointment->meeting_password }}</span></p>
                @endif
            @else
                <p class="text-slate-600">No video link yet. It’s added when you confirm a date and time{{ \App\Services\Zoom::enabled() ? ' (Zoom creates it automatically)' : ' – paste a link in the form' }}.</p>
            @endif

            @if ($appointment->meeting_error)
                <p class="rounded-lg bg-rose-50 p-3 text-xs text-rose-700">Last Zoom error: {{ $appointment->meeting_error }}</p>
            @endif

            @if (\App\Services\Zoom::enabled() && $appointment->status === 'confirmed' && $appointment->confirmed_for)
                <form method="POST" action="{{ route($meetingRoute, $appointment) }}" @if ($appointment->meeting_provider === 'zoom') data-confirm="Create a new Zoom meeting? The old link will stop working and you’ll need to send the patient the new one." @endif>
                    @csrf
                    <button class="btn-ghost btn-sm px-0 text-sky-800" data-loading-text="Working…">
                        {{ $appointment->meeting_provider === 'zoom' ? 'Recreate Zoom meeting' : 'Create Zoom meeting now' }}
                    </button>
                </form>
            @endif
        </div>
    </section>
@endif
