{{-- Child & adolescent psychiatric clerking (JOOTRH Child and Adolescent Psychiatry Clinic form, sections A–P). --}}
@foreach (\App\Support\ClerkingForms::child() as $letter => $sec)
    <section id="sec-{{ $letter }}" class="card scroll-mt-20 p-6">
        <h3 class="flex items-center gap-3 text-lg font-medium text-slate-900">
            <span class="grid size-8 shrink-0 place-items-center rounded-lg bg-violet-50 font-sans text-sm font-bold text-violet-700">{{ $letter }}</span>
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
