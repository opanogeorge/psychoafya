@extends('layouts.app')

@section('title', 'Services')
@section('description', 'Psychiatric assessment, psychotherapy, addiction care, specialist reports and telepsychiatry at '.config('psychoafia.name').'.')

@section('content')
    @include('partials.page-header', [
        'eyebrow' => 'Our services',
        'title' => 'Specialist mental health care, tailored to you',
        'intro' => 'Every plan starts with listening. Choose a service below, or book a first assessment and we will guide you.',
    ])

    <section class="py-12 lg:py-14">
        <div class="container-site space-y-5">
            @forelse ($services as $service)
                <article class="card grid gap-6 p-7 transition hover:border-brand-200 hover:shadow-lg hover:shadow-brand-900/5 md:grid-cols-[auto_1fr_auto] md:items-center md:p-9">
                    <span class="grid size-14 place-items-center rounded-2xl bg-brand-50 text-brand-700">
                        <x-icon :name="$service->icon" class="size-7" />
                    </span>
                    <div>
                        <h2 class="text-2xl font-medium">
                            <a href="{{ route('services.show', $service) }}" class="hover:text-brand-600">{{ $service->name }}</a>
                        </h2>
                        <p class="mt-2 max-w-2xl leading-relaxed text-slate-600">{{ $service->summary }}</p>
                        <div class="mt-4 flex flex-wrap gap-2 text-xs font-medium">
                            @if ($service->duration_minutes)
                                <span class="inline-flex items-center gap-1.5 rounded-full bg-slate-100 px-3 py-1 text-slate-700"><x-icon name="clock" class="size-3.5" /> About {{ $service->duration_minutes }} min</span>
                            @endif
                            @if ($service->fee_label)
                                <span class="inline-flex items-center gap-1.5 rounded-full bg-sand-100 px-3 py-1 text-slate-700">From {{ $service->fee_label }}</span>
                            @endif
                            @if ($service->offers_telehealth)
                                <span class="inline-flex items-center gap-1.5 rounded-full bg-brand-50 px-3 py-1 text-brand-700"><x-icon name="video" class="size-3.5" /> Available by video</span>
                            @endif
                        </div>
                    </div>
                    <div class="flex gap-2 md:flex-col">
                        <a href="{{ route('appointments.create', ['service' => $service->slug]) }}" class="btn-primary">Book</a>
                        <a href="{{ route('services.show', $service) }}" class="btn-secondary">Details</a>
                    </div>
                </article>
            @empty
                <p class="text-slate-600">Services will be listed here soon.</p>
            @endforelse
        </div>
    </section>

    @include('partials.cta')
@endsection
