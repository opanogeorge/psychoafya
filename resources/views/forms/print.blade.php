{{-- Blank printable clerking form (paper backup). Generated from the same definition the system uses. --}}
@php
    $CF = \App\Support\ClerkingForms::class;
    $logo = config('psychoafia.branding.logo') ? \Illuminate\Support\Facades\Storage::disk('public')->url(config('psychoafia.branding.logo')) : null;
    $notes = [
        'safeguarding' => 'Complete sensitively and privately where appropriate. Follow hospital child protection and reporting procedures.',
        'forensic_note' => 'Confidential forensic record. Record the source of each material fact, distinguish reported information from direct observation, and do not present an allegation as an established fact.',
        'fitness_note' => 'Assess each ability separately and record the supporting clinical evidence. This is a clinical opinion and does not replace the court’s legal determination.',
        'screening' => 'Use authorised versions of validated tools and interpret results alongside clinical assessment.',
    ];
    $line = 'border-b border-dotted border-slate-400';
@endphp
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <meta name="robots" content="noindex">
    <title>{{ $CF::types()[$type] }} – blank form</title>
    <link rel="preconnect" href="https://fonts.bunny.net">
    <link href="https://fonts.bunny.net/css?family=raleway:400,500,600,700|inter:400,500,600" rel="stylesheet">
    @vite(['resources/css/app.css', 'resources/js/app.js'])
    <style>
        @page { size: A4; margin: 12mm; }
        @media print { .no-print { display: none !important; } body { background: #fff !important; } .sheet { box-shadow: none !important; border: 0 !important; margin: 0 !important; padding: 0 !important; max-width: none !important; } }
        .box { display: inline-block; width: 0.85em; height: 0.85em; border: 1.5px solid #334155; border-radius: 2px; vertical-align: -0.1em; margin-right: 0.3em; }
    </style>
</head>
<body class="bg-slate-100 text-slate-900 antialiased">
    <div class="no-print sticky top-0 z-10 border-b border-slate-200 bg-white/95 backdrop-blur">
        <div class="mx-auto flex max-w-4xl items-center justify-between gap-3 px-5 py-3">
            <span class="text-sm text-slate-500">Blank form – print or save as PDF for paper backup</span>
            <button type="button" onclick="window.print()" class="btn-primary btn-sm"><x-icon name="printer" class="size-4" /> Print</button>
        </div>
    </div>

    <main class="sheet mx-auto my-6 max-w-4xl rounded-2xl border border-slate-200 bg-white p-8 text-[13px] leading-snug shadow-sm sm:p-10">
        <header class="flex items-start justify-between gap-6 border-b-2 border-brand-700 pb-4">
            <div>
                @if ($logo)<img src="{{ $logo }}" alt="{{ config('psychoafia.name') }}" class="h-11 w-auto">@else<p class="font-serif text-2xl text-brand-800">{{ config('psychoafia.name') }}</p>@endif
                <p class="mt-1 text-[11px] text-slate-500">Department of Mental Health · Confidential clinical record</p>
            </div>
            <p class="max-w-xs text-right text-base font-semibold uppercase tracking-wide text-brand-800">{{ $CF::types()[$type] }}</p>
        </header>

        @foreach ($outline as $letter => $sec)
            <section class="mt-6 break-inside-avoid-page">
                <h2 class="mb-3 bg-slate-100 px-2 py-1 font-sans text-sm font-bold uppercase tracking-wide text-slate-800">{{ $letter }}. {{ $sec[0] }}</h2>
                <div class="grid grid-cols-2 gap-x-6 gap-y-3">
                    @foreach ($sec[1] as $raw)
                        @php
                            $f = $CF::field($raw);
                            $t = $f['type'];
                            $wide = $f['wide'] || in_array($t, ['grid', 'milestones', 'heading', 'info', 'note', 'checks', 'scale'], true) || ($t === 'radio' && count($f['choices'] ?? []) > 3);
                        @endphp
                        @if ($t === 'heading')
                            <h3 class="col-span-2 mt-1 text-xs font-bold uppercase tracking-wide text-slate-500">{{ $f['label'] }}</h3>
                        @elseif ($t === 'note')
                            <p class="col-span-2 whitespace-pre-line rounded border border-slate-300 px-2 py-1.5 text-[11px] text-slate-600">{{ $f['label'] }}</p>
                        @elseif ($t === 'info' && $f['key'] === 'demographics')
                            <div class="col-span-2 grid grid-cols-4 gap-4">
                                @foreach (['Full name', 'Date of birth', 'Age', 'Sex'] as $lbl)
                                    <div @class(['col-span-2' => $lbl === 'Full name'])><p class="text-[11px] text-slate-500">{{ $lbl }}</p><div class="h-6 {{ $line }}"></div></div>
                                @endforeach
                            </div>
                        @elseif ($t === 'info' && $f['key'] === 'certification')
                            <p class="col-span-2 text-[11px] leading-relaxed text-slate-600">I certify that I conducted the assessment documented above and that this record accurately reflects the information available to me, my clinical observations and my professional opinion. I have identified relevant limitations and sources of information where applicable.</p>
                            <div class="col-span-2 grid grid-cols-3 gap-4">
                                @foreach (['Assessing psychiatrist', 'Registration no.', 'Signature & date'] as $lbl)
                                    <div><p class="text-[11px] text-slate-500">{{ $lbl }}</p><div class="h-6 {{ $line }}"></div></div>
                                @endforeach
                            </div>
                        @elseif ($t === 'info')
                            @if ($f['key'] !== null && isset($notes[$f['key']]))<p class="col-span-2 rounded border border-slate-300 px-2 py-1.5 text-[11px] text-slate-600">{{ $notes[$f['key']] }}</p>@endif
                        @elseif ($t === 'grid')
                            <table class="col-span-2 w-full border-collapse text-[12px]">
                                <thead><tr class="bg-slate-50"><th class="border border-slate-300 px-2 py-1 text-left">{{ $f['label'] }}</th>@foreach ($f['options'] as $o)<th class="w-16 border border-slate-300 px-1 py-1">{{ $o }}</th>@endforeach<th class="border border-slate-300 px-2 py-1 text-left">{{ $f['detail'] ?? 'Details' }}</th></tr></thead>
                                <tbody>
                                    @foreach ($f['choices'] as $rowLabel)
                                        <tr><td class="border border-slate-300 px-2 py-1.5">{{ $rowLabel }}</td>@foreach ($f['options'] as $o)<td class="border border-slate-300 text-center"><span class="box !mr-0"></span></td>@endforeach<td class="w-2/5 border border-slate-300"></td></tr>
                                    @endforeach
                                </tbody>
                            </table>
                        @elseif ($t === 'scale')
                            @php $items = $CF::scaleItems($f); $common = ! empty($f['options']) && collect($items)->every(fn ($it) => $it[1] === $f['options']); @endphp
                            <div class="col-span-2">
                                @if ($common)
                                    <table class="w-full border-collapse text-[12px]">
                                        <thead><tr class="bg-slate-50"><th class="border border-slate-300 px-2 py-1 text-left">{{ $f['label'] }}</th>@foreach ($f['options'] as $sc => $o)<th class="w-16 border border-slate-300 px-1 py-1 text-[10px] leading-tight">{{ $o }} ({{ $sc }})</th>@endforeach</tr></thead>
                                        <tbody>
                                            @foreach ($items as [$q])
                                                <tr><td class="border border-slate-300 px-2 py-1.5">{{ $loop->iteration }}. {{ $q }}</td>@foreach ($f['options'] as $o)<td class="border border-slate-300 text-center"><span class="box !mr-0"></span></td>@endforeach</tr>
                                            @endforeach
                                        </tbody>
                                    </table>
                                @else
                                    @foreach ($items as [$q, $opts])
                                        <p class="mt-2 font-medium">{{ $loop->iteration }}. {{ $q }}</p>
                                        <p class="mt-1 flex flex-wrap gap-x-4 gap-y-1">@foreach ($opts as $sc => $o)<span><span class="box"></span>{{ $o }} ({{ $sc }})</span>@endforeach</p>
                                    @endforeach
                                @endif
                                <p class="mt-2 text-[12px]"><strong>{{ $f['score_label'] ?? 'Score' }}:</strong> ______ @if (! empty($f['max']))/ {{ $f['max'] }}@endif
                                    @if (! empty($f['percent']))&nbsp;&nbsp; <strong>Percentage:</strong> ______ / 100 @endif</p>
                                @if (! empty($f['bands']))
                                    <p class="text-[11px] text-slate-600">{{ collect($f['bands'])->map(fn ($b) => $b[0].'–'.$b[1].': '.$b[2])->implode(' · ') }}{{ ! empty($f['percent']) ? ' (percentage score)' : '' }}</p>
                                @endif
                            </div>
                        @elseif ($t === 'milestones')
                            <div class="col-span-2">
                                <p class="mb-1 font-medium">{{ $f['label'] }}</p>
                                <table class="w-full border-collapse text-[12px]">
                                    @foreach ($f['choices'] as $rowLabel)
                                        <tr><td class="w-1/3 border border-slate-300 px-2 py-1.5">{{ $rowLabel }}</td><td class="border border-slate-300"></td></tr>
                                    @endforeach
                                </table>
                            </div>
                        @elseif (in_array($t, ['radio', 'checks'], true))
                            <div @class(['col-span-2' => $wide])>
                                <p class="font-medium">{{ $f['label'] }} @if ($t === 'radio' && count($f['choices']) > 2)<span class="font-normal text-slate-400">(tick one)</span>@endif</p>
                                <p class="mt-1 flex flex-wrap gap-x-4 gap-y-1">
                                    @foreach ($f['choices'] as $optLabel)<span><span class="box"></span>{{ $optLabel }}</span>@endforeach
                                </p>
                            </div>
                        @elseif ($t === 'textarea')
                            <div @class(['col-span-2' => $wide])>
                                <p class="font-medium">{{ $f['label'] }}</p>
                                @if (! empty($f['hint']))<p class="text-[11px] text-slate-500">{{ $f['hint'] }}</p>@endif
                                @for ($i = 0; $i < max(2, min(6, (int) ($f['rows'] ?? 3))); $i++)<div class="h-6 {{ $line }}"></div>@endfor
                            </div>
                        @else
                            <div @class(['col-span-2' => $wide])>
                                <p class="text-[11px] text-slate-500">{{ $f['label'] }}</p>
                                <div class="h-6 {{ $line }}"></div>
                            </div>
                        @endif
                    @endforeach

                    @if (($sec['component'] ?? null) === 'diagnosis')
                        <div class="col-span-2">
                            <p class="mb-1 font-medium">Diagnosis (ICD-11)</p>
                            <table class="w-full border-collapse text-[12px]">
                                <thead><tr class="bg-slate-50"><th class="w-24 border border-slate-300 px-2 py-1 text-left">Code</th><th class="border border-slate-300 px-2 py-1 text-left">Diagnosis</th><th class="w-32 border border-slate-300 px-2 py-1">Primary / secondary</th><th class="w-40 border border-slate-300 px-2 py-1">Provisional / confirmed / differential</th></tr></thead>
                                <tbody>@for ($i = 0; $i < 4; $i++)<tr><td class="h-7 border border-slate-300"></td><td class="border border-slate-300"></td><td class="border border-slate-300"></td><td class="border border-slate-300"></td></tr>@endfor</tbody>
                            </table>
                        </div>
                    @elseif (($sec['component'] ?? null) === 'plan')
                        <div class="col-span-2">
                            <p class="mb-1 font-medium">Medication</p>
                            <table class="w-full border-collapse text-[12px]">
                                <thead><tr class="bg-slate-50">@foreach (['Medicine', 'Dose', 'Frequency', 'Route', 'Duration', 'Qty', 'Instructions'] as $h)<th class="border border-slate-300 px-2 py-1 text-left">{{ $h }}</th>@endforeach</tr></thead>
                                <tbody>@for ($i = 0; $i < 5; $i++)<tr>@for ($j = 0; $j < 7; $j++)<td class="h-7 border border-slate-300"></td>@endfor</tr>@endfor</tbody>
                            </table>
                        </div>
                        <div><p class="text-[11px] text-slate-500">Follow-up date</p><div class="h-6 {{ $line }}"></div></div>
                        <div><p class="text-[11px] text-slate-500">Follow-up note</p><div class="h-6 {{ $line }}"></div></div>
                    @endif
                </div>
            </section>
        @endforeach

        <footer class="mt-10 grid grid-cols-3 gap-6 border-t border-slate-300 pt-4 text-[11px] text-slate-500 break-inside-avoid-page">
            <div><div class="h-7 {{ $line }}"></div>Clinician’s name</div>
            <div><div class="h-7 {{ $line }}"></div>Signature</div>
            <div><div class="h-7 {{ $line }}"></div>Date &amp; time</div>
        </footer>
    </main>
</body>
</html>
