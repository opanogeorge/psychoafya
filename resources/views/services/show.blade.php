@extends('layouts.app')

@section('title', $service->name)
@section('description', $service->summary)

@section('content')
    <section class="border-b border-slate-200/70 bg-gradient-to-br from-brand-50 via-sand-50 to-white">
        <div class="container-site py-16 lg:py-20">
            <a href="{{ route('services.index') }}" class="text-sm font-medium text-brand-700 hover:underline">&larr; All services</a>
            <div class="mt-6 flex items-start gap-5">
                <span class="hidden size-16 shrink-0 place-items-center rounded-2xl bg-white text-brand-700 shadow-sm sm:grid">
                    <x-icon :name="$service->icon" class="size-8" />
                </span>
                <div>
                    <h1 class="text-4xl font-medium tracking-tight sm:text-5xl">{{ $service->name }}</h1>
                    <p class="mt-4 max-w-2xl text-lg leading-relaxed text-slate-600">{{ $service->summary }}</p>
                </div>
            </div>
        </div>
    </section>

    <section class="py-16">
        <div class="container-site grid gap-12 lg:grid-cols-[1.6fr_1fr]">
            <div class="prose-site max-w-none text-lg text-slate-700">
                @if ($service->image_url)
                    <img src="{{ $service->image_url }}" alt="{{ $service->name }}" class="mb-8 aspect-[16/9] w-full rounded-2xl object-cover">
                @endif
                @foreach (preg_split("/\R{2,}/", (string) $service->description) as $paragraph)
                    @if (trim($paragraph) !== '')
                        <p>{!! nl2br(e(trim($paragraph))) !!}</p>
                    @endif
                @endforeach
            </div>

            <aside class="space-y-5">
                <div class="card p-7">
                    <h2 class="font-sans text-base font-semibold text-slate-900">At a glance</h2>
                    <ul class="mt-4 space-y-3 text-sm text-slate-600">
                        @if ($service->duration_minutes)
                            <li class="flex items-center gap-2.5"><x-icon name="clock" class="size-4 text-brand-600" /> About {{ $service->duration_minutes }} minutes</li>
                        @endif
                        <li class="flex items-center gap-2.5"><x-icon name="map-pin" class="size-4 text-brand-600" /> In person at the clinic</li>
                        @if ($service->offers_telehealth)
                            <li class="flex items-center gap-2.5"><x-icon name="video" class="size-4 text-brand-600" /> Also available by secure video</li>
                        @endif
                        <li class="flex items-center gap-2.5"><x-icon name="shield-check" class="size-4 text-brand-600" /> Strictly confidential</li>
                        @if ($service->fee_label)
                            <li class="flex items-start gap-2.5 border-t border-slate-100 pt-3">
                                <span class="mt-0.5 text-xs font-semibold uppercase tracking-wide text-brand-600">Fee</span>
                                <span><strong class="text-slate-900">{{ $service->fee_label }}</strong>@if ($service->fee_note)<span class="block text-xs text-slate-500">{{ $service->fee_note }}</span>@endif</span>
                            </li>
                        @endif
                    </ul>
                    <a href="{{ route('appointments.create', ['service' => $service->slug]) }}" class="btn-primary mt-6 w-full">
                        Book this service <x-icon name="arrow-right" class="size-4" />
                    </a>
                </div>

                <div class="rounded-2xl border border-amber-200 bg-amber-50 p-6 text-sm text-amber-900">
                    <p class="font-semibold">Need urgent help?</p>
                    <p class="mt-1">This service is not for emergencies. Call <a href="tel:999" class="font-semibold underline">999 / 112</a> or Kenya Red Cross <a href="tel:1199" class="font-semibold underline">1199</a> (24/7).</p>
                </div>
            </aside>
        </div>
    </section>

    @if ($doctors->isNotEmpty())
        <section class="pb-16">
            <div class="container-site">
                <h2 class="text-2xl font-medium sm:text-3xl">Clinicians offering this service</h2>
                <div class="mt-8 grid gap-5 sm:grid-cols-2 lg:grid-cols-4">
                    @foreach ($doctors as $doctor)
                        @include('team.partials.card', ['doctor' => $doctor])
                    @endforeach
                </div>
            </div>
        </section>
    @endif

    @if ($others->isNotEmpty())
        <section class="bg-white py-12 lg:py-14">
            <div class="container-site">
                <h2 class="text-2xl font-medium sm:text-3xl">Other services</h2>
                <div class="mt-8 grid gap-5 md:grid-cols-3">
                    @foreach ($others as $other)
                        <a href="{{ route('services.show', $other) }}" class="group card p-6 transition hover:border-brand-200 hover:shadow-lg">
                            <x-icon :name="$other->icon" class="size-6 text-brand-600" />
                            <h3 class="mt-4 text-lg font-medium group-hover:text-brand-600">{{ $other->name }}</h3>
                            <p class="mt-1.5 line-clamp-2 text-sm text-slate-600">{{ $other->summary }}</p>
                        </a>
                    @endforeach
                </div>
            </div>
        </section>
    @endif
@endsection
