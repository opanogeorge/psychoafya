{{-- A form rendered from its definition (child & adolescent, forensic…). Variables come from edit.blade.php --}}
@foreach (\App\Support\ClerkingForms::definitions($formType) as $letter => $sec)
    <section id="sec-{{ $letter }}" class="card scroll-mt-20 p-6">
        <h3 class="flex items-center gap-3 text-lg font-medium text-slate-900">
            <span class="grid size-8 shrink-0 place-items-center rounded-lg font-sans text-sm font-bold {{ \App\Support\ClerkingForms::STYLE[$formType][2] ?? 'bg-slate-100 text-slate-700' }}">{{ $letter }}</span>
            {{ $sec[0] }}
        </h3>
        <div class="mt-5 grid gap-4 lg:grid-cols-2">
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
@endforeach
