{{-- Queue board (refreshed every 20 seconds). $current, $called, $waiting, $done --}}
<div class="space-y-6">
    {{-- Now seeing --}}
    @if ($current)
        @php $c = $current; @endphp
        <section class="card overflow-hidden border-2 border-emerald-300">
            <div class="flex flex-wrap items-center justify-between gap-3 bg-emerald-50 px-6 py-3">
                <p class="text-sm font-semibold uppercase tracking-wide text-emerald-800">Now seeing · called {{ $c->called_at->format('g:i a') }}{{ $c->call_count > 1 ? ' ('.$c->call_count.' calls)' : '' }}</p>
                <span class="text-xs text-emerald-800">{{ $c->isRemote() ? 'Video consultation' : 'In person' }}</span>
            </div>
            <div class="flex flex-wrap items-start justify-between gap-4 p-6">
                <div>
                    <h2 class="flex flex-wrap items-center gap-2 text-2xl font-medium">{{ $c->full_name }} <x-express-badge :appointment="$c" /> <x-triage-badge :appointment="$c" /></h2>
                    <p class="mt-1 text-sm text-slate-500">{{ $c->reference }} · {{ $c->service?->name ?? 'Consultation' }}{{ $c->ageLabel() ? ' · '.$c->ageLabel() : '' }}{{ $c->sex() ? ' · '.$c->sex() : '' }}</p>
                    @if ($c->latestTriage?->chief_complaint)<p class="mt-2 text-sm text-slate-700">“{{ $c->latestTriage->chief_complaint }}”</p>@endif
                </div>
                <div class="flex flex-wrap gap-2">
                    @if ($c->isRemote() && $c->hasMeeting())
                        @if ($c->meeting_provider === 'zoom' && $c->status === 'confirmed' && \App\Services\Zoom::roomEnabled())
                            <a href="{{ route('doctor.appointments.room', $c) }}" class="btn-primary btn-sm"><x-icon name="video" class="size-4" /> Start consultation</a>
                        @else
                            <a href="{{ route('doctor.appointments.start', $c) }}" target="_blank" class="btn-primary btn-sm"><x-icon name="video" class="size-4" /> Start Zoom</a>
                        @endif
                    @endif
                    <a href="{{ route('doctor.clerking.edit', $c) }}" class="btn-secondary btn-sm"><x-icon name="file-text" class="size-4" /> Clerking</a>
                    <form method="POST" action="{{ route('doctor.queue.call', $c) }}">@csrf<button class="btn-secondary btn-sm" title="Send the call again">Call again</button></form>
                    <form method="POST" action="{{ route('doctor.queue.requeue', $c) }}" data-confirm="Move {{ $c->full_name }} to the back of the queue?">@csrf<button class="btn-ghost btn-sm">Didn’t join – back of queue</button></form>
                </div>
            </div>
            <div class="flex flex-wrap items-center justify-end gap-2 border-t border-slate-100 bg-slate-50 px-6 py-3">
                <form method="POST" action="{{ route('doctor.queue.finish', $c) }}" data-confirm="Mark {{ $c->full_name }} as seen?">@csrf<button class="btn-secondary btn-sm">Finish</button></form>
                <form method="POST" action="{{ route('doctor.queue.finish', [$c, 'next' => 1]) }}" data-confirm="Mark {{ $c->full_name }} as seen and call the next patient?">@csrf
                    <button class="btn-primary"><x-icon name="check" class="size-4" /> Finish &amp; call next{{ $waiting->first() ? ': '.\Illuminate\Support\Str::limit($waiting->first()->full_name, 22) : '' }}</button>
                </form>
            </div>
        </section>
    @else
        <section class="card flex flex-wrap items-center justify-between gap-4 p-6">
            <div>
                <p class="text-lg font-medium text-slate-900">{{ $waiting->isEmpty() ? 'Nobody is waiting right now.' : 'Ready for the next patient?' }}</p>
                <p class="text-sm text-slate-500">{{ $waiting->count() }} waiting · {{ $done->count() }} seen today</p>
            </div>
            @if ($waiting->isNotEmpty())
                <form method="POST" action="{{ route('doctor.queue.next') }}">@csrf<button class="btn-primary"><x-icon name="users" class="size-4" /> Call {{ \Illuminate\Support\Str::limit($waiting->first()->full_name, 24) }}</button></form>
            @endif
        </section>
    @endif

    @if ($called->isNotEmpty())
        <section class="card p-5">
            <h3 class="text-sm font-semibold text-slate-700">Called earlier, not finished</h3>
            <ul class="mt-2 divide-y divide-slate-100 text-sm">
                @foreach ($called as $a)
                    <li class="flex flex-wrap items-center justify-between gap-2 py-2">
                        <span>{{ $a->full_name }} <span class="text-xs text-slate-500">· called {{ $a->called_at->format('g:i a') }}</span></span>
                        <span class="flex gap-2">
                            <form method="POST" action="{{ route('doctor.queue.call', $a) }}">@csrf<button class="btn-ghost btn-sm">Call again</button></form>
                            <form method="POST" action="{{ route('doctor.queue.finish', $a) }}">@csrf<button class="btn-ghost btn-sm">Finish</button></form>
                            <form method="POST" action="{{ route('doctor.queue.requeue', $a) }}">@csrf<button class="btn-ghost btn-sm">Back of queue</button></form>
                        </span>
                    </li>
                @endforeach
            </ul>
        </section>
    @endif

    {{-- Waiting --}}
    <section class="card overflow-hidden">
        <div class="flex items-center justify-between border-b border-slate-100 px-6 py-4">
            <h3 class="font-sans text-base font-semibold text-slate-900">Waiting ({{ $waiting->count() }})</h3>
            <p class="text-xs text-slate-500">Referred-in first · triage · Express · check-in time · booked time</p>
        </div>
        <ol class="divide-y divide-slate-100">
            @forelse ($waiting as $i => $a)
                <li class="flex flex-wrap items-center justify-between gap-3 px-6 py-3 text-sm">
                    <div class="flex items-center gap-4">
                        <span @class(['grid size-9 shrink-0 place-items-center rounded-full font-semibold', 'bg-brand-600 text-white' => $i === 0, 'bg-slate-100 text-slate-600' => $i > 0])>{{ $i + 1 }}</span>
                        <div>
                            <p class="flex flex-wrap items-center gap-1.5 font-medium text-slate-900">
                                {{ $a->full_name }} <x-express-badge :appointment="$a" /> <x-triage-badge :appointment="$a" />
                                @if ($a->queue_boost)<span class="rounded-full bg-sky-50 px-2 py-0.5 text-[11px] font-medium text-sky-700 ring-1 ring-inset ring-sky-600/20">Referred in – first</span>@endif
                            </p>
                            <p class="text-xs text-slate-500">
                                {{ $a->isRemote() ? 'Video' : 'In person' }} · booked {{ $a->bookedAt()?->format('g:i a') ?? '—' }}
                                · @if ($a->checked_in_at)<span class="font-medium text-emerald-700">checked in {{ $a->checked_in_at->format('g:i a') }}</span>@else<span class="text-amber-700">not checked in</span>@endif
                                {{ $a->ageLabel() ? ' · '.$a->ageLabel() : '' }}
                            </p>
                        </div>
                    </div>
                    <div class="flex gap-2">
                        @unless ($a->checked_in_at)
                            <form method="POST" action="{{ route('doctor.queue.checkin', $a) }}">@csrf<button class="btn-ghost btn-sm">Check in</button></form>
                        @endunless
                        <form method="POST" action="{{ route('doctor.queue.call', $a) }}">@csrf<button @class(['btn-sm', 'btn-primary' => $i === 0 && ! $current, 'btn-secondary' => $i > 0 || $current])>Call</button></form>
                    </div>
                </li>
            @empty
                <li class="px-6 py-8 text-center text-sm text-slate-500">No patients waiting.</li>
            @endforelse
        </ol>
    </section>

    @if ($done->isNotEmpty())
        <details class="card p-5">
            <summary class="cursor-pointer text-sm font-semibold text-slate-700">Seen today ({{ $done->count() }})</summary>
            <ul class="mt-3 divide-y divide-slate-100 text-sm">
                @foreach ($done as $a)
                    <li class="flex justify-between py-2"><a href="{{ route('doctor.appointments.show', $a) }}" class="hover:text-brand-700">{{ $a->full_name }}</a><span class="text-xs text-slate-500">{{ $a->completed_at?->format('g:i a') }}</span></li>
                @endforeach
            </ul>
        </details>
    @endif
</div>
