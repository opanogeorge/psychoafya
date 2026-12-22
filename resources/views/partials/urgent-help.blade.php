{{-- "Urgent help" pop-up. Numbers come from Settings → Contact & crisis lines.
     Emergency numbers (999 / 112 / 911) go in the red box; mobile numbers get Call + SMS; the rest are listed. --}}
@php
    $lines = collect(config('psychoafia.crisis_lines', []));
    $isEmergency = fn ($l) => in_array(preg_replace('/\D/', '', $l['tel'] ?? ''), ['999', '112', '911'], true);
    $isMobile = fn ($l) => (bool) preg_match('/^(\+?2547|\+?2541|07|01)\d{7,8}$/', preg_replace('/[^\d+]/', '', $l['tel'] ?? ''));
    $emergency = $lines->filter($isEmergency)
        ->flatMap(fn ($l) => collect(preg_split('/\s*[\/,]\s*/', $l['number']))->map(fn ($n) => trim($n)))
        ->filter()->unique()->values();
    if ($emergency->isEmpty()) { $emergency = collect(['999', '112']); }
    $support = $lines->reject($isEmergency)->filter($isMobile)->values();
    $others = $lines->reject($isEmergency)->reject($isMobile)->values();
    $country = config('psychoafia.country', 'Kenya');
@endphp
<dialog id="urgent-help" class="m-auto w-[min(34rem,94vw)] rounded-2xl p-0 shadow-2xl backdrop:bg-slate-900/60" aria-labelledby="urgent-help-title" data-urgent-dialog>
    <div class="flex max-h-[90vh] flex-col">
        <div class="flex items-center justify-between border-b border-slate-200 px-6 py-4">
            <h2 id="urgent-help-title" class="font-sans text-lg font-semibold text-slate-900">Urgent help in {{ $country }}</h2>
            <button type="button" class="grid size-9 place-items-center rounded-lg text-slate-500 hover:bg-slate-100" data-urgent-close aria-label="Close"><x-icon name="x" class="size-5" /></button>
        </div>
        <div class="space-y-6 overflow-y-auto px-6 py-5">
            <section class="rounded-2xl bg-rose-50 p-5">
                <h3 class="font-sans text-lg font-semibold text-rose-900">Immediate danger</h3>
                <p class="mt-1 text-sm leading-relaxed text-rose-900/90">If you or someone else cannot stay safe, call emergency services or go to the nearest hospital emergency department now.</p>
                <div class="mt-4 grid gap-2" style="grid-template-columns: repeat({{ min(3, max(1, $emergency->count())) }}, minmax(0, 1fr))">
                    @foreach ($emergency as $n)
                        <a href="tel:{{ preg_replace('/\D/', '', $n) }}" class="flex items-center justify-center gap-2 rounded-xl bg-rose-700 py-3 text-lg font-bold text-white shadow-sm hover:bg-rose-800"><x-icon name="phone" class="size-4" /> {{ $n }}</a>
                    @endforeach
                </div>
            </section>
            <p class="-mt-3 text-sm text-slate-600"><strong class="text-slate-800">Tap a number to call.</strong> This website cannot send help – please don’t wait for a reply here.</p>

            @if ($support->isNotEmpty())
                <section>
                    <h3 class="font-sans text-base font-semibold text-brand-900">Crisis and emotional support</h3>
                    <div class="mt-3 space-y-4">
                        @foreach ($support as $l)
                            <div>
                                <p class="font-semibold text-slate-900">{{ $l['name'] }}</p>
                                @if (! empty($l['note']))<p class="text-sm text-slate-500">{{ $l['note'] }}</p>@endif
                                <div class="mt-2 grid grid-cols-2 gap-2">
                                    <a href="tel:{{ $l['tel'] }}" class="rounded-xl bg-brand-50 py-3 text-center font-semibold text-brand-900 hover:bg-brand-100">Call {{ $l['number'] }}</a>
                                    <a href="sms:{{ $l['tel'] }}" class="rounded-xl bg-brand-50 py-3 text-center font-semibold text-brand-900 hover:bg-brand-100">SMS {{ $l['number'] }}</a>
                                </div>
                            </div>
                        @endforeach
                    </div>
                </section>
            @endif

            @if ($others->isNotEmpty())
                <section>
                    <h3 class="font-sans text-base font-semibold text-brand-900">Other services</h3>
                    <ul class="mt-2 divide-y divide-slate-100 border-t border-slate-100">
                        @foreach ($others as $l)
                            <li class="flex items-center justify-between gap-3 py-3">
                                <span><span class="font-medium text-slate-900">{{ $l['name'] }}</span>@if (! empty($l['note']))<span class="block text-xs text-slate-500">{{ $l['note'] }}</span>@endif</span>
                                <a href="tel:{{ $l['tel'] }}" class="inline-flex shrink-0 items-center gap-1.5 rounded-xl bg-brand-50 px-4 py-2 font-bold text-brand-900 hover:bg-brand-100"><x-icon name="phone" class="size-4" /> {{ $l['number'] }}</a>
                            </li>
                        @endforeach
                    </ul>
                </section>
            @endif

            <p class="text-xs text-slate-500">Not urgent? <a href="{{ route('appointments.create') }}" class="font-medium text-brand-700 underline">Book an appointment</a>@if (config('psychoafia.screening.public', true) && Route::has('screening.public')) or <a href="{{ route('screening.public') }}" class="font-medium text-brand-700 underline">do a free screening</a>@endif.</p>
        </div>
    </div>
</dialog>
