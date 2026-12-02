{{-- Clinician changes for an appointment. Expects $appointment with transfers loaded. --}}
@if ($appointment->transfers->isNotEmpty())
    <section class="card p-6">
        <h3 class="font-sans text-base font-semibold text-slate-900">Clinician changes</h3>
        <ol class="mt-3 space-y-3 text-sm">
            @foreach ($appointment->transfers as $t)
                <li class="flex gap-3">
                    <span class="mt-1.5 size-2 shrink-0 rounded-full bg-brand-500"></span>
                    <span>
                        <span class="text-slate-800">{{ $t->fromDoctor?->display_name ?? 'Unassigned' }} → <strong>{{ $t->toDoctor?->display_name ?? 'Unassigned' }}</strong></span>
                        <span class="block text-xs text-slate-500">{{ $t->created_at->format('j M Y, g:i a') }}{{ $t->by ? ' · by '.$t->by->name : '' }}{{ $t->reason ? ' · '.$t->reason : '' }}</span>
                    </span>
                </li>
            @endforeach
        </ol>
    </section>
@endif
