{{-- The Zoom video area. Needs: $joinUrl, $fallbackUrl, $role ('host'|'patient') --}}
<div class="relative flex h-full min-h-[24rem] flex-col overflow-hidden rounded-2xl bg-slate-900 text-white"
     data-zoom-room data-join-url="{{ $joinUrl }}" data-role="{{ $role }}" data-sdk-version="{{ config('psychoafia.zoom.sdk_version', '6.2.0') }}">
    {{-- Before joining --}}
    <div class="absolute inset-0 z-10 grid place-items-center p-6 text-center" data-room-lobby>
        <div class="max-w-sm">
            <span class="mx-auto grid size-16 place-items-center rounded-full bg-white/10"><x-icon name="video" class="size-8" /></span>
            <h2 class="mt-5 font-sans text-xl font-semibold text-white">{{ $role === 'host' ? 'Ready to start?' : 'Ready to join?' }}</h2>
            <p class="mt-2 text-sm text-slate-300">
                {{ $role === 'host'
                    ? 'Start the video here. The patient waits in the waiting room until you let them in (Participants → Admit).'
                    : 'Join the video here. You may wait a moment until your clinician lets you in.' }}
            </p>
            <p class="mt-2 text-xs text-slate-400">Allow your browser to use the camera and microphone when it asks.</p>
            <button type="button" class="btn-primary mt-6 px-6 py-3" data-room-start><x-icon name="video" class="size-4" /> {{ $role === 'host' ? 'Start video' : 'Join video' }}</button>
            <p class="mt-4 hidden rounded-xl bg-amber-400/15 p-3 text-xs text-amber-100" data-room-mobile>
                On a phone the Zoom app works better than the browser.
            </p>
            <p class="mt-4 hidden rounded-xl bg-rose-500/20 p-3 text-sm text-rose-100" data-room-error></p>
            <a href="{{ $fallbackUrl }}" target="_blank" rel="noopener" class="mt-4 inline-block text-sm font-medium text-slate-300 underline underline-offset-2 hover:text-white">Open in the Zoom app instead</a>
        </div>
    </div>
    {{-- The SDK renders here --}}
    <div class="relative flex-1" data-room-root></div>
    <div class="hidden items-center justify-between gap-3 border-t border-white/10 px-4 py-2 text-xs text-slate-300" data-room-bar>
        <span class="flex items-center gap-2"><span class="size-2 rounded-full bg-emerald-400" data-room-dot></span> <span data-room-state>Connected</span></span>
        <button type="button" class="rounded-lg bg-rose-600 px-3 py-1.5 font-semibold text-white hover:bg-rose-500" data-room-leave>{{ $role === 'host' ? 'End for me' : 'Leave' }}</button>
    </div>
</div>
