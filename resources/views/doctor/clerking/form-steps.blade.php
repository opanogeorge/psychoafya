{{-- Long forms: a column of sections on the left – pick one and only that part of the form is shown. --}}
@php
    $stepDefs = \App\Support\ClerkingForms::definitions($formType);
    $stepChip = \App\Support\ClerkingForms::style($formType)[2] ?? 'bg-slate-100 text-slate-700';
@endphp
<div class="grid gap-5 lg:grid-cols-[16rem_minmax(0,1fr)]" data-steps>
    <nav class="card overflow-hidden p-2 lg:sticky lg:top-20 lg:max-h-[calc(100vh-6rem)] lg:self-start lg:overflow-y-auto [scrollbar-width:thin]" aria-label="Form sections" data-step-nav>
        <p class="hidden px-2 pb-1 pt-1 text-[11px] font-semibold uppercase tracking-wider text-slate-400 lg:block">Sections</p>
        <ol class="flex gap-1 overflow-x-auto pb-1 lg:block lg:space-y-0.5 lg:overflow-visible lg:pb-0">
            @foreach ($stepDefs as $letter => $sec)
                <li class="shrink-0">
                    <a href="#step-{{ $letter }}" data-step-link="{{ $letter }}"
                       class="flex items-center gap-2.5 rounded-xl px-2 py-1.5 text-sm text-slate-600 transition hover:bg-slate-50 hover:text-slate-900 lg:py-2">
                        <span class="grid size-7 shrink-0 place-items-center rounded-lg text-xs font-bold {{ $stepChip }}" data-step-chip>{{ $letter }}</span>
                        <span class="min-w-0 flex-1 whitespace-nowrap lg:whitespace-normal lg:leading-snug">{{ $sec[0] }}</span>
                        <span class="hidden shrink-0 rounded-full bg-slate-100 px-1.5 text-[10px] font-semibold text-slate-500 lg:inline" data-step-count></span>
                    </a>
                </li>
            @endforeach
        </ol>
        <div class="mt-2 hidden items-center justify-between gap-2 border-t border-slate-100 px-2 pt-2 lg:flex">
            <a href="#" class="text-xs font-medium text-brand-700 hover:underline" data-steps-mode>Show all sections</a>
            <span role="button" tabindex="0" class="hidden cursor-pointer rounded-lg p-1.5 text-slate-500 hover:bg-slate-100 hover:text-slate-800 2xl:block" data-clerk-wide title="Wide view – hide the side panel" aria-pressed="false">
                <svg class="size-4" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><path d="M15 3h6v6"/><path d="M9 21H3v-6"/><path d="M21 3l-7 7"/><path d="M3 21l7-7"/></svg>
            </span>
        </div>
    </nav>

    <div class="min-w-0 space-y-6" data-steps-body>
        @include('doctor.clerking.form-sections')

        <div class="flex items-center justify-between gap-3 rounded-2xl border border-slate-200 bg-white px-4 py-3" data-step-pager>
            <a href="#" class="inline-flex items-center gap-1.5 rounded-lg px-3 py-2 text-sm font-medium text-slate-600 hover:bg-slate-100" data-step-prev>← Previous</a>
            <span class="text-xs text-slate-500" data-step-pos></span>
            <a href="#" class="inline-flex items-center gap-1.5 rounded-lg bg-brand-50 px-3 py-2 text-sm font-semibold text-brand-800 hover:bg-brand-100" data-step-next>Next →</a>
        </div>
    </div>
</div>
