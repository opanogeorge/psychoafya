@extends('layouts.portal')

@section('title', 'Appointment '.$appointment->reference)

@section('actions')
    <a href="{{ route('patient.appointments.index') }}" class="btn-secondary btn-sm">&larr; My appointments</a>
@endsection

@section('content')
    <div class="grid max-w-5xl gap-6 lg:grid-cols-[1.5fr_1fr]">
        <section class="card p-6 sm:p-8">
            <div class="flex flex-wrap items-start justify-between gap-4">
                <div>
                    <p class="font-mono text-sm text-slate-500">{{ $appointment->reference }}</p>
                    <h2 class="mt-1 flex flex-wrap items-center gap-2 text-2xl font-medium">{{ $appointment->service?->name ?? 'Consultation' }} <x-express-badge :appointment="$appointment" size="lg" /></h2>
                </div>
                <x-status-pill :appointment="$appointment" class="text-sm" />
            </div>

            @if ($appointment->isDraft() && $appointment->needsPayment())
                <div class="mt-6 flex flex-wrap items-center justify-between gap-4 rounded-2xl border-2 border-orange-200 bg-orange-50 p-5">
                    <div class="flex items-start gap-3">
                        <x-icon name="wallet" class="mt-0.5 size-6 shrink-0 text-orange-600" />
                        <div>
                            <p class="font-semibold text-orange-950">Your request hasn’t been sent yet</p>
                            <p class="text-sm text-orange-900">Complete payment of <strong>{{ $appointment->amount_label }}</strong> and we’ll send your appointment request to the clinic straight away.</p>
                        </div>
                    </div>
                    <a href="{{ route('patient.appointments.pay', $appointment->reference) }}" class="btn-primary"><x-icon name="smartphone" class="size-4" /> Pay now</a>
                </div>
            @endif

            {{-- Status explanation --}}
            <div @class([
                'mt-6 rounded-xl p-4 text-sm',
                'bg-amber-50 text-amber-900' => $appointment->status === 'pending',
                'bg-brand-50 text-brand-900' => $appointment->status === 'confirmed',
                'bg-slate-50 text-slate-700' => in_array($appointment->status, ['completed', 'cancelled']),
            ])>
                @switch($appointment->status)
                    @case('pending')
                        @if ($appointment->isDraft())
                            This booking is waiting for payment. It will be sent to the clinic once payment is complete.
                            @break
                        @endif
                        We’ve received your request and will contact you on <strong>{{ $appointment->phone }}</strong> to confirm a time.
                        @break
                    @case('confirmed')
                        Your appointment is confirmed for <strong>{{ $appointment->confirmed_for?->format('l, j F Y \a\t g:i a') }}</strong>.
                        @if ($appointment->mode === 'telepsychiatry')
                            We’ll send you a secure video link before the session.
                        @else
                            Please arrive 10 minutes early at {{ config('psychoafia.contact.address') }}.
                        @endif
                        @break
                    @case('completed')
                        This appointment has been completed. Thank you for visiting us.
                        @break
                    @case('cancelled')
                        This appointment was cancelled{{ $appointment->cancelled_at ? ' on '.$appointment->cancelled_at->format('j M Y') : '' }}.
                        @if ($appointment->cancellation_reason) <span class="block mt-1 text-slate-500">Reason: {{ $appointment->cancellation_reason }}</span> @endif
                        @break
                @endswitch
            </div>

            {{-- Video consultation --}}
            @if ($appointment->isRemote() && $appointment->status === 'confirmed')
                <div class="mt-6 rounded-2xl border border-sky-200 bg-sky-50 p-5">
                    <div class="flex flex-wrap items-center justify-between gap-4">
                        <div class="flex items-center gap-3">
                            <span class="grid size-11 place-items-center rounded-xl bg-white text-sky-700 shadow-sm"><x-icon name="video" /></span>
                            <div>
                                <p class="font-semibold text-sky-950">Video consultation</p>
                                <p class="text-sm text-sky-900">
                                    @if (! $appointment->hasMeeting())
                                        Your link will appear here and be sent to you before the session.
                                    @elseif ($appointment->canJoinNow())
                                        Your clinician will let you in from the waiting room.
                                    @else
                                        The join button opens {{ config('psychoafia.telepsychiatry.join_opens_minutes', 15) }} minutes before {{ $appointment->confirmed_for?->format('g:i a') }}.
                                    @endif
                                </p>
                            </div>
                        </div>
                        @if ($appointment->hasMeeting())
                            @if ($appointment->canJoinNow() && $appointment->meeting_provider === 'zoom' && \App\Services\Zoom::roomEnabled())
                                <div class="flex flex-col items-stretch gap-2 sm:items-end">
                                    <a href="{{ route('patient.appointments.room', $appointment) }}" class="btn-primary px-6 py-3"><x-icon name="video" class="size-4" /> Join now</a>
                                    <a href="{{ $appointment->meeting_join_url }}" target="_blank" rel="noopener" class="text-center text-xs font-medium text-sky-800 underline">or open in the Zoom app</a>
                                </div>
                            @elseif ($appointment->canJoinNow())
                                <a href="{{ $appointment->meeting_join_url }}" target="_blank" rel="noopener" class="btn-primary px-6 py-3"><x-icon name="video" class="size-4" /> Join now</a>
                            @else
                                <a href="{{ $appointment->meeting_join_url }}" target="_blank" rel="noopener" class="btn-secondary btn-sm">Test the link</a>
                            @endif
                        @endif
                    </div>
                    @if ($appointment->meeting_password)
                        <p class="mt-3 text-sm text-sky-900">Passcode: <span class="font-mono font-semibold">{{ $appointment->meeting_password }}</span></p>
                    @endif
                    <ul class="mt-4 grid gap-1.5 text-sm text-sky-900 sm:grid-cols-2">
                        @foreach (preg_split('/\R/', (string) config('psychoafia.telepsychiatry.requirements')) as $req)
                            @if (trim($req) !== '') <li class="flex gap-2"><x-icon name="check" class="mt-0.5 size-4 shrink-0" /> {{ trim($req) }}</li> @endif
                        @endforeach
                    </ul>
                </div>
            @endif

            <dl class="mt-6 grid gap-x-6 gap-y-4 text-sm sm:grid-cols-2">
                <div><dt class="text-slate-500">Type</dt><dd class="font-medium text-slate-900">{{ $appointment->mode_label }}</dd></div>
                <div><dt class="text-slate-500">Clinician</dt><dd class="font-medium text-slate-900">{{ $appointment->doctor?->display_name ?? 'To be assigned' }}</dd></div>
                <div><dt class="text-slate-500">Requested date</dt><dd class="font-medium text-slate-900">{{ $appointment->preferred_date->format('D j M Y') }}, {{ $appointment->time_label }}</dd></div>
                @if ($appointment->remote_location)
                    <div><dt class="text-slate-500">Your location during the session</dt><dd class="font-medium text-slate-900">{{ $appointment->remote_location }}</dd></div>
                @endif
                <div><dt class="text-slate-500">Requested on</dt><dd class="font-medium text-slate-900">{{ $appointment->created_at->format('j M Y') }}</dd></div>
                @if ($appointment->notes)
                    <div class="sm:col-span-2"><dt class="text-slate-500">Your note</dt><dd class="mt-1 whitespace-pre-line rounded-xl bg-slate-50 p-4 text-slate-800">{{ $appointment->notes }}</dd></div>
                @endif
            </dl>
        </section>

        <aside class="space-y-6">
            @if (config('psychoafia.queue.enabled') && $appointment->status === 'confirmed' && $appointment->bookedAt()?->isToday())
                @php $qs = \App\Services\ClinicQueue::status($appointment); @endphp
                <div class="card border-2 border-brand-300 p-6">
                    <h3 class="flex items-center gap-2 font-sans text-base font-semibold text-slate-900"><x-icon name="users" class="size-5 text-brand-600" /> {{ $appointment->isRemote() ? 'Virtual waiting room' : 'Waiting room' }}</h3>
                    <p class="mt-2 text-sm text-slate-600">
                        @if ($qs['state'] === 'called') <strong class="text-emerald-700">The doctor is calling you now!</strong>
                        @elseif ($qs['state'] === 'waiting') You’re number <strong>{{ $qs['position'] }}</strong> in the queue{{ $qs['wait_minutes'] !== null ? ' (about '.$qs['wait_minutes'].' min)' : '' }}.
                        @else Check in when you’re ready – the doctor will call you from the queue.
                        @endif
                    </p>
                    <a href="{{ $appointment->waitingRoomUrl() }}" class="btn-primary btn-sm mt-4 w-full">Open waiting room</a>
                </div>
            @endif
            @if ($appointment->clinicalRecord?->plan_sent_at)
                @php $planRec = $appointment->clinicalRecord; @endphp
                <div class="card border-brand-200 bg-brand-50/50 p-6">
                    <h3 class="flex items-center gap-2 font-sans text-base font-semibold text-slate-900"><x-icon name="file-text" class="size-5 text-brand-600" /> Your treatment plan</h3>
                    <p class="mt-2 text-sm text-slate-600">{{ count($planRec->prescriptions ?? []) }} {{ \Illuminate\Support\Str::plural('medicine', count($planRec->prescriptions ?? [])) }} prescribed by {{ $planRec->doctor?->display_name ?? 'your clinician' }}.</p>
                    @if ($planRec->follow_up_on)
                        <p class="mt-3 rounded-xl bg-white p-3 text-sm"><span class="text-slate-500">Next review</span><br><strong class="text-slate-900">{{ $planRec->follow_up_on->format('l j F Y') }}</strong></p>
                    @endif
                    <a href="{{ route('patient.appointments.plan', $appointment) }}" class="btn-primary btn-sm mt-4 w-full"><x-icon name="printer" class="size-4" /> View &amp; print plan</a>
                    @if ($appointment->prescription)
                        @php [$rxLabel] = \App\Models\Prescription::statePill($appointment->prescription->state); @endphp
                        <a href="{{ route('rx.print.auth', $appointment->prescription) }}" target="_blank" class="btn-secondary btn-sm mt-2 w-full"><x-icon name="file-text" class="size-4" /> Download prescription {{ $appointment->prescription->code }}</a>
                        <p class="mt-1 text-center text-xs text-slate-500">{{ $rxLabel }} · one dispensing only</p>
                        @if (($prx = $appointment->prescription)->pharmacy && $prx->status !== 'cancelled')
                            @php $ps = $prx->pharmacyState(); $ph = $prx->pharmacy; @endphp
                            <div class="mt-3 rounded-xl bg-white p-3 text-sm">
                                <p class="text-xs text-slate-500">Collect your medicines from</p>
                                <p class="font-semibold text-slate-900">{{ $ph->name }}</p>
                                <p class="text-slate-600">{{ $ph->location }}{{ $ph->address ? ' · '.$ph->address : '' }}</p>
                                <p class="mt-1 text-slate-600"><a href="tel:{{ $ph->phone }}" class="font-medium text-brand-700">{{ $ph->phone }}</a>{{ $ph->opening_hours ? ' · '.$ph->opening_hours : '' }}{{ $ph->delivers ? ' · delivers' : '' }}</p>
                                <span class="mt-2 inline-flex rounded-full px-2 py-0.5 text-xs font-medium ring-1 ring-inset {{ $ps[1] }}">{{ $ps[0] }}</span>
                            </div>
                        @endif
                    @endif
                </div>
            @endif
            @if ($appointment->amount_due !== null && $appointment->payment_status !== 'not_required')
                <div class="card p-6">
                    <div class="flex items-center justify-between gap-3">
                        <h3 class="flex items-center gap-2 font-sans text-base font-semibold text-slate-900"><x-icon name="wallet" class="size-5 text-brand-600" /> Payment</h3>
                        <span class="inline-flex rounded-full px-2.5 py-1 text-xs font-medium ring-1 ring-inset {{ $appointment->payment_classes }}">{{ $appointment->payment_label }}</span>
                    </div>
                    <p class="mt-3 text-2xl font-semibold text-slate-900">{{ $appointment->amount_label }}</p>
                    @php $receipt = $appointment->payments->firstWhere('status', 'paid'); @endphp
                    @if ($receipt?->mpesa_receipt)
                        <p class="mt-1 text-sm text-slate-500">M-Pesa receipt <span class="font-mono">{{ $receipt->mpesa_receipt }}</span></p>
                    @elseif ($appointment->payment_status === 'cash_due')
                        <p class="mt-1 text-sm text-slate-500">Please pay at reception when you arrive.</p>
                    @endif
                    @if ($appointment->needsPayment() && $appointment->status !== 'cancelled')
                        <a href="{{ route('patient.appointments.pay', $appointment->reference) }}" class="btn-primary mt-4 w-full"><x-icon name="smartphone" class="size-4" /> Pay now</a>
                    @endif
                </div>
            @endif

            @if ($appointment->doctor)
                <div class="card flex items-center gap-4 p-6">
                    <x-avatar :user="$appointment->doctor" size="size-14" />
                    <div>
                        <p class="font-medium text-slate-900">{{ $appointment->doctor->display_name }}</p>
                        <p class="text-sm text-slate-500">{{ $appointment->doctor->doctorProfile?->specialty }}</p>
                    </div>
                </div>
            @endif

            @if ($appointment->canBeCancelledByPatient())
                <form method="POST" action="{{ route('patient.appointments.cancel', $appointment) }}" class="card space-y-4 p-6" data-confirm="Cancel this appointment?">
                    @csrf @method('PATCH')
                    <h3 class="font-sans text-base font-semibold text-slate-900">Can’t make it?</h3>
                    <div>
                        <label for="cancellation_reason" class="label">Reason <span class="font-normal text-slate-400">(optional)</span></label>
                        <input id="cancellation_reason" name="cancellation_reason" class="input" maxlength="255">
                    </div>
                    <button class="btn-ghost btn-sm text-rose-600 hover:bg-rose-50">Cancel appointment</button>
                </form>
            @endif

            <div class="card p-6 text-sm text-slate-600">
                <p class="font-semibold text-slate-900">Questions?</p>
                <p class="mt-1">Call <a href="tel:{{ preg_replace('/\s+/', '', config('psychoafia.contact.phone')) }}" class="font-medium text-brand-700">{{ config('psychoafia.contact.phone') }}</a> and quote <span class="font-mono">{{ $appointment->reference }}</span>.</p>
            </div>
        </aside>
    </div>
@endsection
