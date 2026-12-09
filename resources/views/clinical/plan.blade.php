{{-- Patient's medication plan – printable. Contains no diagnosis or clinical notes. --}}
@php
    $C = \App\Support\Clinical::class;
    $a = $record->appointment;
    $pp = $a->patient?->patientProfile;
    $logo = config('psychoafia.branding.logo') ? \Illuminate\Support\Facades\Storage::disk('public')->url(config('psychoafia.branding.logo')) : null;
    $meds = $record->prescriptions ?? [];
    $email = $record->patientEmail();
@endphp
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <meta name="robots" content="noindex">
    <title>Medication plan – {{ $a->full_name }} – {{ config('psychoafia.name') }}</title>
    <link rel="preconnect" href="https://fonts.bunny.net">
    <link href="https://fonts.bunny.net/css?family=raleway:400,500,600,700|inter:400,500,600" rel="stylesheet">
    @vite(['resources/css/app.css', 'resources/js/app.js'])
    <style>
        @page { size: A4; margin: 14mm; }
        @media print { .no-print { display: none !important; } body { background: #fff !important; } .sheet { box-shadow: none !important; border: 0 !important; margin: 0 !important; padding: 0 !important; max-width: none !important; } }
    </style>
</head>
<body class="bg-slate-100 text-slate-900 antialiased">
    <div class="no-print sticky top-0 z-10 border-b border-slate-200 bg-white/95 backdrop-blur">
        <div class="mx-auto flex max-w-3xl flex-wrap items-center justify-between gap-3 px-5 py-3">
            <a href="{{ $back }}" class="btn-secondary btn-sm">&larr; Back</a>
            <div class="flex flex-wrap items-center gap-2">
                @if ($sendUrl)
                    <form method="POST" action="{{ $sendUrl }}" data-confirm="{{ $email ? 'Email this plan to '.$email.'?' : 'This patient has no email. Send an SMS with the follow-up date instead?' }}">
                        @csrf
                        <button class="btn-secondary btn-sm" data-loading-text="Sending…"><x-icon name="mail" class="size-4" /> {{ $record->plan_sent_at ? 'Send again' : 'Email to patient' }}</button>
                    </form>
                @endif
                <button type="button" onclick="window.print()" class="btn-primary btn-sm"><x-icon name="printer" class="size-4" /> Print</button>
            </div>
        </div>
        @if (session('status') || session('error'))
            <div class="mx-auto max-w-3xl px-5 pb-3">
                <p @class(['rounded-xl px-4 py-2 text-sm', 'bg-emerald-50 text-emerald-800' => session('status'), 'bg-rose-50 text-rose-800' => session('error')])>{{ session('status') ?? session('error') }}</p>
            </div>
        @endif
        @if ($record->plan_sent_at)
            <p class="mx-auto max-w-3xl px-5 pb-3 text-xs text-slate-500">Last sent to the patient {{ $record->plan_sent_at->format('j M Y, g:i a') }}.</p>
        @elseif (! $record->isSigned() && $sendUrl === null && ! request()->routeIs('patient.*'))
            <p class="mx-auto max-w-3xl px-5 pb-3 text-xs text-amber-700">Draft – sign the clerking to email this plan to the patient.</p>
        @endif
    </div>

    <main class="sheet mx-auto my-6 max-w-3xl rounded-2xl border border-slate-200 bg-white p-8 shadow-sm sm:p-10">
        <header class="flex items-start justify-between gap-6 border-b-2 border-brand-700 pb-5">
            <div>
                @if ($logo)
                    <img src="{{ $logo }}" alt="{{ config('psychoafia.name') }}" class="h-12 w-auto">
                @else
                    <p class="font-serif text-2xl text-brand-800">{{ config('psychoafia.name') }}</p>
                @endif
                <p class="mt-2 text-xs leading-relaxed text-slate-500">
                    {{ config('psychoafia.contact.address') }}<br>
                    {{ config('psychoafia.contact.phone') }} · {{ config('psychoafia.contact.email') }}
                </p>
            </div>
            <div class="text-right">
                <p class="text-lg font-semibold uppercase tracking-wide text-brand-800">Medication plan</p>
                <p class="text-sm text-slate-500">{{ ($a->confirmed_for ?? $a->preferred_date)->format('j F Y') }}</p>
                @unless ($record->isSigned())<p class="mt-1 inline-block rounded bg-amber-100 px-2 py-0.5 text-xs font-semibold text-amber-800">DRAFT</p>@endunless
            </div>
        </header>

        <section class="mt-5 grid gap-3 rounded-xl bg-slate-50 p-4 text-sm sm:grid-cols-3">
            <div><p class="text-xs text-slate-500">Patient</p><p class="font-semibold">{{ $a->full_name }}</p></div>
            <div><p class="text-xs text-slate-500">Age / Sex</p><p class="font-medium">{{ $pp?->age ? $pp->age.' yrs' : '—' }}{{ $pp?->gender ? ' · '.ucfirst($pp->gender) : '' }}</p></div>
            <div><p class="text-xs text-slate-500">Ref.</p><p class="font-mono font-medium">{{ $a->reference }}</p></div>
            <div><p class="text-xs text-slate-500">Phone</p><p class="font-medium">{{ $a->phone }}</p></div>
            <div class="sm:col-span-2"><p class="text-xs text-slate-500">Clinician</p><p class="font-medium">{{ $record->doctor?->display_name ?? '—' }}</p></div>
            @if ($record->allergies)
                <div class="sm:col-span-3"><p class="text-xs text-slate-500">Allergies</p><p class="font-medium text-rose-700">{{ $record->allergies }}</p></div>
            @endif
        </section>

        <section class="mt-6">
            <h2 class="text-sm font-semibold uppercase tracking-wide text-brand-800">Your medicines</h2>
            @if ($meds)
                <table class="mt-3 w-full border-collapse text-left text-sm">
                    <thead>
                        <tr class="border-b-2 border-slate-200 text-xs uppercase tracking-wide text-slate-500">
                            <th class="py-2 pr-3 font-medium">#</th>
                            <th class="py-2 pr-3 font-medium">Medicine &amp; strength</th>
                            <th class="py-2 pr-3 font-medium">How to take it</th>
                            <th class="py-2 pr-3 font-medium">For how long</th>
                            <th class="py-2 pr-3 font-medium">Notes</th>
                            <th class="py-2 font-medium">Supply</th>
                        </tr>
                    </thead>
                    <tbody>
                        @foreach ($meds as $n => $m)
                            <tr class="border-b border-slate-100 align-top">
                                <td class="py-3 pr-3 text-slate-400">{{ $n + 1 }}</td>
                                <td class="py-3 pr-3"><span class="font-semibold text-slate-900">{{ $m['drug'] }}</span>@if (! empty($m['dose']))<span class="block text-slate-600">{{ $m['dose'] }}</span>@endif</td>
                                <td class="py-3 pr-3">
                                    {{ $C::FREQUENCIES[$m['frequency'] ?? ''][1] ?? '—' }}
                                    @if (! empty($m['route']) && $m['route'] !== 'oral')<span class="block text-xs text-slate-500">{{ $C::ROUTES[$m['route']] ?? '' }}</span>@endif
                                </td>
                                <td class="py-3 pr-3">{{ $m['duration'] ?: '—' }}</td>
                                <td class="py-3 pr-3 text-slate-700">{{ $m['instructions'] ?: '' }}</td>
                                <td class="py-3 text-xs">
                                    @if ((int) ($m['dispensed'] ?? 0) > 0)
                                        <span class="font-semibold text-emerald-700">Given here</span><span class="block text-slate-500">{{ $m['dispensed'] }} {{ $m['unit'] ?? '' }}</span>
                                    @else
                                        <span class="font-medium text-slate-700">Get from a pharmacy</span>
                                    @endif
                                </td>
                            </tr>
                        @endforeach
                    </tbody>
                </table>
                <p class="mt-3 text-xs text-slate-500">Take your medicines exactly as shown. Do not stop or change them without talking to your clinician — some medicines cause problems if stopped suddenly. Avoid alcohol unless your clinician says it is safe.</p>
            @else
                <p class="mt-2 text-sm text-slate-500">No medicines prescribed at this visit.</p>
            @endif
        </section>

        @if ($record->patient_advice)
            <section class="mt-6">
                <h2 class="text-sm font-semibold uppercase tracking-wide text-brand-800">Advice</h2>
                <p class="mt-2 whitespace-pre-line text-sm leading-relaxed text-slate-700">{{ $record->patient_advice }}</p>
            </section>
        @endif

        <section class="mt-6 flex items-start gap-4 rounded-xl border-2 border-brand-200 bg-brand-50/60 p-4">
            <x-icon name="calendar" class="mt-0.5 size-6 shrink-0 text-brand-700" />
            <div class="text-sm">
                <p class="font-semibold text-brand-900">Next review (follow-up)</p>
                @if ($record->follow_up_on)
                    <p class="mt-0.5 text-lg font-semibold text-slate-900">{{ $record->follow_up_on->format('l j F Y') }}</p>
                    @if ($record->follow_up_note)<p class="text-slate-700">{{ $record->follow_up_note }}</p>@endif
                    <p class="mt-1 text-xs text-slate-500">Bring this sheet and your medicines. To reschedule call {{ config('psychoafia.contact.phone') }}.</p>
                @else
                    <p class="mt-0.5 text-slate-700">As needed — call {{ config('psychoafia.contact.phone') }} to book.</p>
                @endif
            </div>
        </section>

        <section class="mt-10 grid grid-cols-2 gap-10 text-sm">
            <div>
                <div class="h-10 border-b border-slate-400"></div>
                <p class="mt-1 text-slate-600">{{ $record->doctor?->display_name ?? 'Clinician' }}</p>
                @if ($record->doctor?->doctorProfile?->registration_number)<p class="text-xs text-slate-500">Reg. no. {{ $record->doctor->doctorProfile->registration_number }}</p>@endif
            </div>
            <div>
                <div class="h-10 border-b border-slate-400"></div>
                <p class="mt-1 text-slate-600">Date &amp; clinic stamp</p>
            </div>
        </section>

        <footer class="mt-8 rounded-xl bg-rose-50 p-3 text-xs text-rose-900">
            <strong>If you feel unsafe or have thoughts of harming yourself:</strong> call 999 / 112, Kenya Red Cross 1199 (free, 24/7), or come to the nearest hospital emergency department.
        </footer>
    </main>
</body>
</html>
