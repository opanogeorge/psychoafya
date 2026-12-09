{{-- One-time prescription – printable (A4/A5). --}}
@php
    $a = $rx->appointment;
    $doc = $rx->prescriber;
    $logo = config('psychoafia.branding.logo') ? \Illuminate\Support\Facades\Storage::disk('public')->url(config('psychoafia.branding.logo')) : null;
    $state = $rx->state;
    [$stateLabel] = \App\Models\Prescription::statePill($state);
    $verifyUrl = \App\Services\Prescriptions::verifyUrl();
@endphp
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <meta name="robots" content="noindex">
    <title>Prescription {{ $rx->code }} – {{ $a->full_name }}</title>
    <link rel="preconnect" href="https://fonts.bunny.net">
    <link href="https://fonts.bunny.net/css?family=raleway:400,500,600,700|inter:400,500,600" rel="stylesheet">
    @vite(['resources/css/app.css', 'resources/js/app.js'])
    <style>
        @page { size: A4; margin: 12mm; }
        @media print { .no-print { display: none !important; } body { background: #fff !important; } .sheet { box-shadow: none !important; border: 0 !important; margin: 0 !important; } }
    </style>
</head>
<body class="bg-slate-100 text-slate-900 antialiased">
    <div class="no-print sticky top-0 z-10 border-b border-slate-200 bg-white/95 backdrop-blur">
        <div class="mx-auto flex max-w-3xl items-center justify-between gap-3 px-5 py-3">
            <a href="javascript:history.back()" class="btn-secondary btn-sm">&larr; Back</a>
            <button type="button" onclick="window.print()" class="btn-primary btn-sm"><x-icon name="printer" class="size-4" /> Print / save as PDF</button>
        </div>
    </div>

    <main class="sheet relative mx-auto my-6 max-w-3xl overflow-hidden rounded-2xl border border-slate-200 bg-white p-8 shadow-sm sm:p-10">
        @if ($state !== 'valid')
            <div class="pointer-events-none absolute inset-0 grid place-items-center">
                <span class="-rotate-12 rounded-2xl border-8 border-rose-500/40 px-8 py-4 text-5xl font-black uppercase tracking-widest text-rose-500/40">{{ $state === 'dispensed' ? 'Dispensed' : ($state === 'expired' ? 'Expired' : 'Cancelled') }}</span>
            </div>
        @endif

        <header class="flex items-start justify-between gap-6 border-b-2 border-brand-700 pb-4">
            <div>
                @if ($logo)<img src="{{ $logo }}" alt="{{ config('psychoafia.name') }}" class="h-12 w-auto">@else<p class="font-serif text-2xl text-brand-800">{{ config('psychoafia.name') }}</p>@endif
                <p class="mt-1 text-xs leading-relaxed text-slate-500">{{ config('psychoafia.contact.address') }}<br>{{ config('psychoafia.contact.phone') }} · {{ config('psychoafia.contact.email') }}</p>
            </div>
            <div class="text-right">
                <p class="text-xs font-semibold uppercase tracking-widest text-rose-700">One-time prescription</p>
                <p class="mt-1 font-mono text-2xl font-bold tracking-widest">{{ $rx->code }}</p>
                <p class="text-xs text-slate-500">Issued {{ $rx->issued_at->format('j M Y') }} · valid until <strong>{{ $rx->expires_at->format('j M Y') }}</strong></p>
            </div>
        </header>

        <section class="mt-4 grid gap-3 rounded-xl bg-slate-50 p-4 text-sm sm:grid-cols-4">
            <div class="sm:col-span-2"><p class="text-xs text-slate-500">Patient</p><p class="font-semibold">{{ $a->full_name }}</p></div>
            <div><p class="text-xs text-slate-500">Age / sex</p><p class="font-medium">{{ $a->ageLabel() ?? '—' }}{{ $a->sex() ? ' · '.$a->sex() : '' }}</p></div>
            <div><p class="text-xs text-slate-500">Ref.</p><p class="font-mono font-medium">{{ $a->reference }}</p></div>
            @if ($rx->record?->allergies)
                <div class="sm:col-span-4"><p class="text-xs text-slate-500">Allergies</p><p class="font-medium text-rose-700">{{ $rx->record->allergies }}</p></div>
            @endif
        </section>

        <section class="mt-5">
            <p class="font-serif text-3xl text-brand-800">℞</p>
            <table class="mt-2 w-full border-collapse text-left text-sm">
                <thead>
                    <tr class="border-b-2 border-slate-200 text-xs uppercase tracking-wide text-slate-500">
                        <th class="py-2 pr-2 font-medium">#</th>
                        <th class="py-2 pr-3 font-medium">Medicine &amp; strength</th>
                        <th class="py-2 pr-3 font-medium">Dose / frequency</th>
                        <th class="py-2 pr-3 font-medium">Duration</th>
                        <th class="py-2 pr-3 font-medium">Qty</th>
                        <th class="py-2 font-medium">Instructions</th>
                    </tr>
                </thead>
                <tbody>
                    @foreach ($rx->items as $n => $i)
                        <tr @class(['border-b border-slate-100 align-top', 'text-slate-400' => ! empty($i['supplied'])])>
                            <td class="py-2.5 pr-2">{{ $n + 1 }}</td>
                            <td class="py-2.5 pr-3"><span @class(['font-semibold', 'line-through' => ! empty($i['supplied'])])>{{ $i['drug'] }}</span> {{ $i['dose'] }}</td>
                            <td class="py-2.5 pr-3">{{ $i['frequency_code'] ? $i['frequency_code'].' – ' : '' }}{{ $i['frequency'] }}{{ $i['route'] && $i['route'] !== 'By mouth' ? ' · '.$i['route'] : '' }}</td>
                            <td class="py-2.5 pr-3">{{ $i['duration'] ?: '—' }}</td>
                            <td class="py-2.5 pr-3">{{ $i['quantity'] ? $i['quantity'].' '.($i['unit'] ?? '') : '—' }}</td>
                            <td class="py-2.5">
                                {{ $i['instructions'] }}
                                @if (! empty($i['supplied']))<span class="block text-xs font-semibold text-slate-500">Supplied at the clinic ({{ $i['supplied'] }}) – do not dispense</span>@endif
                            </td>
                        </tr>
                    @endforeach
                </tbody>
            </table>
        </section>

        <section class="mt-8 grid gap-8 text-sm sm:grid-cols-2">
            <div>
                <div class="h-10 border-b border-slate-400"></div>
                <p class="mt-1 font-medium">{{ $doc?->display_name ?? 'Prescriber' }}</p>
                <p class="text-xs text-slate-500">{{ $doc?->doctorProfile?->specialty }}{{ $doc?->doctorProfile?->registration_number ? ' · Reg. no. '.$doc->doctorProfile->registration_number : '' }}</p>
            </div>
            <div>
                <div class="h-10 border-b border-slate-400"></div>
                <p class="mt-1 text-slate-600">Clinic stamp</p>
            </div>
        </section>

        {{-- Pharmacist box --}}
        <section class="mt-8 rounded-2xl border-2 border-dashed border-rose-300 p-5 text-sm">
            <p class="font-semibold uppercase tracking-wide text-rose-800">For the pharmacist – valid for ONE dispensing only</p>
            <ol class="mt-2 list-decimal space-y-1 pl-5 text-slate-700">
                <li>Verify this prescription at <strong>{{ $verifyUrl }}</strong> using code <strong class="font-mono">{{ $rx->code }}</strong> (or call {{ config('psychoafia.contact.phone') }}).</li>
                <li>Dispense only if it shows <strong>VALID</strong>.</li>
                <li>After dispensing, tick <strong>“Dispensed”</strong> online – this cancels the prescription so it cannot be used again.</li>
                <li>Tick the box below, sign, stamp and keep this copy.</li>
            </ol>
            <div class="mt-4 grid gap-4 sm:grid-cols-[auto_1fr_1fr]">
                <p class="flex items-center gap-2 font-semibold"><span class="inline-block size-6 rounded border-2 border-slate-700"></span> Dispensed</p>
                <div><div class="h-8 border-b border-slate-400"></div><p class="mt-1 text-xs text-slate-500">Pharmacist name, signature &amp; date</p></div>
                <div><div class="h-8 border-b border-slate-400"></div><p class="mt-1 text-xs text-slate-500">Pharmacy stamp</p></div>
            </div>
        </section>

        <footer class="mt-6 flex flex-wrap justify-between gap-2 text-xs text-slate-500">
            <span>Status when printed: {{ $stateLabel }}</span>
            <span>Printed {{ now()->format('j M Y, g:i a') }}</span>
        </footer>
    </main>
</body>
</html>
