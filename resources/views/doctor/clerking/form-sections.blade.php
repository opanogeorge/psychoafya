{{-- A form rendered from its definition (child & adolescent, forensic…). Variables come from edit.blade.php --}}
@foreach (\App\Support\ClerkingForms::definitions($formType) as $letter => $sec)
<div class="space-y-6 scroll-mt-24" id="step-{{ $letter }}" data-form-step="{{ $letter }}">
    <section id="sec-{{ $letter }}" class="card @container scroll-mt-36 p-4 sm:p-6" data-form-section>
        <h3 class="text-lg font-medium text-slate-900">
            <div role="button" tabindex="0" class="flex w-full cursor-pointer select-none items-center gap-3 rounded-lg text-left outline-none focus-visible:ring-2 focus-visible:ring-brand-200" data-section-toggle aria-expanded="true" title="Fold / unfold this section">
                <span class="grid size-8 shrink-0 place-items-center rounded-lg font-sans text-sm font-bold {{ \App\Support\ClerkingForms::style($formType)[2] ?? 'bg-slate-100 text-slate-700' }}">{{ $letter }}</span>
                <span class="flex-1">{{ $sec[0] }}</span>
                <span class="hidden rounded-full bg-slate-100 px-2 py-0.5 text-xs font-medium text-slate-500" data-section-filled></span>
                <svg class="size-5 shrink-0 text-slate-400 transition-transform" data-section-chevron viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><path d="m6 9 6 6 6-6"/></svg>
            </div>
        </h3>
        <div class="mt-5 grid gap-4 @2xl:grid-cols-2" data-section-body>
            @foreach ($sec[1] as $raw)
                @include('doctor.clerking.field', ['f' => \App\Support\ClerkingForms::field($raw), 'rawField' => $raw])
            @endforeach
        </div>
    </section>

    @if (($sec['component'] ?? null) === 'diagnosis')
        @include('doctor.clerking.diagnosis')
    @elseif (($sec['component'] ?? null) === 'plan')
        @include('doctor.clerking.plan')
    @endif
</div>
@endforeach
