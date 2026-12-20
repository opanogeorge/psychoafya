@extends('layouts.portal')

@section('title', 'My sessions')

@section('content')
    <div class="max-w-5xl space-y-5">
        <section class="rounded-2xl border border-slate-200 bg-white p-6">
            <h3 class="font-sans text-lg font-semibold text-slate-900">Clinic sessions you’re on</h3>
            <p class="text-sm text-slate-500">Set by the clinic under Clinic schedule. Ask the clinic manager to change them.</p>
            <ul class="mt-4 divide-y divide-slate-100">
                @forelse ($mine as $s)
                    <li class="flex flex-wrap items-center justify-between gap-3 py-3">
                        <span><span class="font-semibold text-slate-900">{{ $s->name }}</span><span class="block text-sm text-slate-500">{{ $s->services_label ?: 'All services' }}</span></span>
                        <span class="text-right text-sm text-slate-700">{{ $s->days_label }}<span class="block text-slate-500">{{ $s->hours }}</span></span>
                    </li>
                @empty
                    <li class="py-8 text-center text-sm text-slate-500">You aren’t on any clinic session yet.</li>
                @endforelse
            </ul>
        </section>

        <section class="rounded-2xl border border-slate-200 bg-white p-6">
            <div class="flex items-center justify-between gap-3">
                <h3 class="font-sans text-lg font-semibold text-slate-900">Services you offer</h3>
                <a href="{{ route('profile.edit') }}" class="text-sm font-semibold text-brand-700 hover:underline">Edit in profile</a>
            </div>
            <div class="mt-3 flex flex-wrap gap-2">
                @forelse ($services as $svc)
                    <span class="rounded-full bg-brand-50 px-3 py-1 text-sm font-medium text-brand-800">{{ $svc->name }}</span>
                @empty
                    <p class="text-sm text-slate-500">None yet – add the services you provide so open requests reach you.</p>
                @endforelse
            </div>
        </section>

        @if ($others->isNotEmpty())
            <section class="rounded-2xl border border-slate-200 bg-white p-6">
                <h3 class="font-sans text-lg font-semibold text-slate-900">Other clinic sessions</h3>
                <ul class="mt-3 divide-y divide-slate-100 text-sm">
                    @foreach ($others as $s)
                        <li class="flex items-center justify-between gap-3 py-2.5"><span class="text-slate-800">{{ $s->name }}</span><span class="text-slate-500">{{ $s->days_label }} · {{ $s->hours }}</span></li>
                    @endforeach
                </ul>
            </section>
        @endif
    </div>
@endsection
