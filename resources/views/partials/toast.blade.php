{{-- Flash messages as toasts: success, error, warning, info – plus a summary when a form has errors. --}}
@php
    $onlyAlerts = $onlyAlerts ?? false;
    $toasts = collect($onlyAlerts
        ? [['error', 'error'], ['warning', 'warning']]
        : [['status', 'success'], ['success', 'success'], ['error', 'error'], ['warning', 'warning'], ['info', 'info']])->map(fn ($t) => session($t[0]) ? ['text' => session($t[0]), 'tone' => $t[1]] : null)->filter()->values();

    $errorCount = isset($errors) ? $errors->count() : 0;
    if ($errorCount && ! session('error') && ! $onlyAlerts) {
        $toasts->push([
            'text' => $errorCount === 1 ? $errors->first() : $errorCount.' fields need your attention.',
            'tone' => 'error',
            'jump' => true,
        ]);
    }

    $tones = [
        'success' => ['border-emerald-200', 'bg-emerald-100 text-emerald-700', 'check', 'bg-emerald-500'],
        'error' => ['border-rose-200', 'bg-rose-100 text-rose-700', 'alert', 'bg-rose-500'],
        'warning' => ['border-amber-200', 'bg-amber-100 text-amber-700', 'alert', 'bg-amber-500'],
        'info' => ['border-sky-200', 'bg-sky-100 text-sky-700', 'sparkles', 'bg-sky-500'],
    ];
@endphp
@if ($toasts->isNotEmpty())
    <div class="pointer-events-none fixed inset-x-4 top-4 z-[70] flex flex-col items-center gap-3 sm:inset-x-auto sm:right-6 sm:top-6 sm:items-end" aria-live="polite">
        @foreach ($toasts as $t)
            @php [$border, $iconTone, $icon, $bar] = $tones[$t['tone']]; @endphp
            <div class="pointer-events-auto relative flex w-full max-w-md items-start gap-3 overflow-hidden rounded-2xl border {{ $border }} bg-white p-4 pr-3 text-sm text-slate-800 shadow-xl shadow-slate-900/10 transition duration-300 sm:w-96"
                 role="{{ $t['tone'] === 'error' ? 'alert' : 'status' }}" data-toast data-toast-tone="{{ $t['tone'] }}">
                <span class="grid size-7 shrink-0 place-items-center rounded-full {{ $iconTone }}"><x-icon :name="$icon" class="size-4" /></span>
                <div class="flex-1 pt-1">
                    <p>{{ $t['text'] }}</p>
                    @if (! empty($t['jump']))
                        <button type="button" class="mt-1.5 text-xs font-semibold text-rose-700 hover:underline" data-toast-jump>Show me →</button>
                    @endif
                </div>
                <button type="button" class="rounded-lg p-1 text-slate-400 hover:bg-slate-100 hover:text-slate-700" data-toast-close aria-label="Dismiss"><x-icon name="x" class="size-4" /></button>
                <span class="absolute inset-x-0 bottom-0 h-0.5 origin-left {{ $bar }} opacity-60" data-toast-bar></span>
            </div>
        @endforeach
    </div>
@endif
