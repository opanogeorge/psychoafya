{{-- Triage + clerking status for an appointment (doctor or admin). --}}
@php
    $triage = $appointment->latestTriage;
    $rec = $appointment->clinicalRecord;
    $clerkingUrl = $clerkingUrl ?? null;
    $triageUrl = $triageUrl ?? null;
    $recordUrl = $recordUrl ?? null;
    $planUrl = $planUrl ?? null;
@endphp
<section class="card p-6">
    <div class="flex flex-wrap items-center justify-between gap-3">
        <h3 class="flex items-center gap-2 font-sans text-base font-semibold text-slate-900"><x-icon name="stethoscope" class="size-5 text-brand-600" /> Clinical care</h3>
        <div class="flex flex-wrap gap-2">
            @if ($triageUrl)
                <a href="{{ $triageUrl }}" class="btn-secondary btn-sm"><x-icon name="thermometer" class="size-4" /> {{ $triage ? 'Re-triage' : 'Triage' }}</a>
            @endif
            @if ($clerkingUrl)
                <a href="{{ $clerkingUrl }}" class="btn-primary btn-sm"><x-icon name="file-text" class="size-4" /> {{ $rec ? ($rec->isSigned() ? 'View clerking' : 'Continue clerking') : 'Start clerking' }}</a>
            @elseif ($recordUrl)
                <a href="{{ $recordUrl }}" class="btn-secondary btn-sm"><x-icon name="file-text" class="size-4" /> View clerking</a>
            @endif
        </div>
    </div>

    <div class="mt-4 grid gap-4 text-sm sm:grid-cols-2">
        <div class="rounded-xl bg-slate-50 p-4">
            <p class="text-xs font-medium uppercase tracking-wide text-slate-500">Triage</p>
            @if ($triage)
                <div class="mt-2 flex items-center gap-2"><x-triage-badge :level="$triage->level" /><span class="text-xs text-slate-500">{{ $triage->created_at->format('j M, g:i a') }} · {{ $triage->nurse?->name }}</span></div>
                @if ($triage->chief_complaint)<p class="mt-2 text-slate-700">{{ $triage->chief_complaint }}</p>@endif
                @include('clinical.partials.vitals', ['t' => $triage])
            @else
                <p class="mt-2 text-slate-500">Not triaged yet.</p>
            @endif
        </div>
        <div class="rounded-xl bg-slate-50 p-4">
            <p class="text-xs font-medium uppercase tracking-wide text-slate-500">Clerking</p>
            @if ($rec)
                <p class="mt-2">
                    @if ($rec->isSigned())
                        <span class="font-medium text-emerald-700">Signed</span> <span class="text-xs text-slate-500">{{ $rec->signed_at->format('j M, g:i a') }}</span>
                    @else
                        <span class="font-medium text-amber-700">Draft</span> <span class="text-xs text-slate-500">saved {{ $rec->updated_at->diffForHumans() }}</span>
                    @endif
                </p>
                @if ($rec->diagnosisSummary())<p class="mt-2 text-slate-700"><span class="text-slate-500">Dx:</span> {{ $rec->diagnosisSummary() }}</p>@endif
                @if ($rec->risk_level)
                    <span class="mt-2 inline-flex rounded-full px-2 py-0.5 text-[11px] font-medium ring-1 ring-inset {{ \App\Support\Clinical::RISK_LEVELS[$rec->risk_level][1] }}">{{ \App\Support\Clinical::RISK_LEVELS[$rec->risk_level][0] }} risk</span>
                @endif
                @if ($rec->follow_up_on)<p class="mt-2 text-xs text-slate-600">Follow-up: {{ $rec->follow_up_on->format('D j M Y') }}</p>@endif
                @if ($rx = $appointment->prescription)
                    @php [$rxLabel] = \App\Models\Prescription::statePill($rx->state); @endphp
                    <p class="mt-2 text-xs text-slate-600">Prescription <a href="{{ route('rx.print.auth', $rx) }}" target="_blank" class="font-mono font-medium text-brand-700 hover:underline">{{ $rx->code }}</a> · {{ $rxLabel }}{{ $rx->status === 'dispensed' ? ' ('.$rx->pharmacy_name.', '.$rx->dispensed_at->format('j M').')' : '' }}</p>
                    @if (\App\Services\PartnerPharmacies::enabled() && (auth()->user()->isDoctor() || auth()->user()->can('appointments.clinical_notes')))
                        @if ($rx->pharmacy && $rx->status !== 'dispensed')
                            @php $ps = $rx->pharmacyState(); @endphp
                            <div class="mt-2 rounded-lg bg-white p-2.5 text-xs ring-1 ring-slate-200">
                                <p class="text-slate-500">Sent to</p>
                                <p class="font-medium text-slate-900">{{ $rx->pharmacy->name }}, {{ $rx->pharmacy->town }} · {{ $rx->pharmacy->phone }}</p>
                                <span class="mt-1 inline-flex rounded-full px-2 py-0.5 text-[11px] font-medium ring-1 ring-inset {{ $ps[1] }}">{{ $ps[0] }}</span>
                                @if ($rx->pharmacy_status === 'unavailable' && $rx->pharmacy_note)<p class="mt-1 text-rose-700">“{{ $rx->pharmacy_note }}”</p>@endif
                                @if ($rx->canBeSent())
                                    <div class="mt-2 flex flex-wrap gap-3">
                                        <a href="{{ route('rx.send', $rx) }}" class="font-medium text-brand-700 hover:underline">Send to another pharmacy</a>
                                        <form method="POST" action="{{ route('rx.withdraw', $rx) }}" data-confirm="Take {{ $rx->code }} back from {{ $rx->pharmacy->name }}?">@csrf<button class="font-medium text-slate-500 hover:text-rose-600">Withdraw</button></form>
                                    </div>
                                @endif
                            </div>
                        @elseif ($rx->canBeSent())
                            <a href="{{ route('rx.send', $rx) }}" class="btn-primary btn-sm mt-2"><x-icon name="send" class="size-4" /> Send to a pharmacy near the patient</a>
                        @endif
                    @endif
                @endif
                <p class="mt-2 text-xs text-slate-600">
                    Medication plan: {{ $rec->plan_sent_at ? 'sent to patient '.$rec->plan_sent_at->format('j M, g:i a') : 'not sent yet' }}
                    @if ($planUrl) · <a href="{{ $planUrl }}" target="_blank" class="font-medium text-brand-700 hover:underline">print / send</a>@endif
                </p>
            @else
                <p class="mt-2 text-slate-500">Not clerked yet.</p>
            @endif
        </div>
    </div>
</section>
