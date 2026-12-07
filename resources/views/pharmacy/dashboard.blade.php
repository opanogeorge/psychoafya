@extends('layouts.portal')

@section('title', 'Dashboard')

@section('actions')
    <a href="{{ route('pharmacy.prescriptions.index') }}" class="btn-primary btn-sm"><x-icon name="inbox" class="size-4" /> Prescriptions</a>
@endsection

@section('content')
    <div class="max-w-5xl space-y-6">
        <div class="rounded-2xl bg-gradient-to-br from-brand-700 to-brand-800 p-7 text-white sm:p-8">
            <p class="text-sm text-brand-200">{{ now()->format('l, j F') }} · Partner pharmacy</p>
            <h2 class="mt-1 text-3xl font-medium text-white">{{ $pharmacy->name }}</h2>
            <p class="mt-2 max-w-xl text-brand-100">{{ $pharmacy->location }}. Prescriptions from {{ config('psychoafia.name') }} clinicians for patients near you appear here.</p>
        </div>

        @if ($pharmacy->licence_expires_on && $pharmacy->licence_expires_on->lte(now()->addDays(30)))
            <div class="flex flex-wrap items-center justify-between gap-4 rounded-2xl border {{ $pharmacy->licenceExpired() ? 'border-rose-200 bg-rose-50 text-rose-900' : 'border-amber-200 bg-amber-50 text-amber-900' }} p-5 text-sm">
                <p><strong>Premises licence {{ $pharmacy->licenceExpired() ? 'expired' : 'expires' }} {{ $pharmacy->licence_expires_on->format('j M Y') }}.</strong> {{ $pharmacy->licenceExpired() ? 'You won’t receive new prescriptions until you upload the renewed licence.' : 'Upload the renewed licence so you keep receiving prescriptions.' }}</p>
                <a href="{{ route('pharmacy.details.edit') }}" class="btn-secondary btn-sm">Update licence</a>
            </div>
        @endif

        <div class="grid gap-4 sm:grid-cols-4">
            @foreach ([['New', $stats['new'], 'new', 'text-amber-700'], ['Preparing / ready', $stats['progress'], 'progress', 'text-indigo-700'], ['Dispensed this month', $stats['month'], 'done', 'text-emerald-700'], ['Dispensed in total', $stats['total'], 'done', 'text-slate-900']] as [$l, $n, $tab, $tone])
                <a href="{{ route('pharmacy.prescriptions.index', ['tab' => $tab]) }}" class="card p-5 transition hover:border-brand-300">
                    <p class="text-xs font-medium uppercase tracking-wide text-slate-500">{{ $l }}</p>
                    <p class="mt-2 text-3xl font-semibold {{ $tone }}">{{ $n }}</p>
                </a>
            @endforeach
        </div>

        <section class="card overflow-hidden">
            <div class="flex items-center justify-between gap-3 border-b border-slate-100 px-5 py-4">
                <h3 class="font-sans text-base font-semibold text-slate-900">To do</h3>
                <a href="{{ route('pharmacy.prescriptions.index') }}" class="text-sm font-medium text-brand-700 hover:underline">All prescriptions</a>
            </div>
            <ul class="divide-y divide-slate-100">
                @forelse ($latest as $rx)
                    @include('pharmacy.row', ['rx' => $rx])
                @empty
                    <li class="px-5 py-12 text-center text-sm text-slate-500">Nothing waiting. New prescriptions will appear here – you’ll also get an SMS and email.</li>
                @endforelse
            </ul>
        </section>
    </div>
@endsection
