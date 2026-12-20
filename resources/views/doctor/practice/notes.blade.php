@extends('layouts.portal')

@section('title', 'Clinical notes')

@section('content')
    <div class="max-w-6xl space-y-5">
        <nav class="flex w-fit gap-1 rounded-xl bg-slate-100 p-1 text-sm">
            @foreach (['open' => 'To complete', 'signed' => 'Signed'] as $k => $l)
                <a href="{{ route('doctor.notes.index', $k === 'open' ? [] : ['tab' => $k]) }}" class="rounded-lg px-3 py-1.5 font-medium {{ $tab === $k ? 'bg-white text-slate-900 shadow-sm' : 'text-slate-600 hover:text-slate-900' }}">{{ $l }} <span class="ml-1 text-xs text-slate-400">{{ $counts[$k] }}</span></a>
            @endforeach
        </nav>

        @if ($tab === 'open' && $unclerked->isNotEmpty())
            <section class="rounded-2xl border border-amber-200 bg-amber-50 p-5">
                <h3 class="font-sans text-sm font-semibold text-amber-900">Seen but not clerked (last 60 days)</h3>
                <ul class="mt-2 divide-y divide-amber-100 text-sm">
                    @foreach ($unclerked as $a)
                        <li class="flex flex-wrap items-center justify-between gap-2 py-2">
                            <span><span class="font-medium text-slate-900">{{ $a->full_name }}</span> <span class="text-slate-600">· {{ $a->service?->name }} · {{ $a->confirmed_for?->format('j M') }}</span></span>
                            <a href="{{ route('doctor.clerking.edit', $a) }}" class="btn-secondary btn-sm">Start notes</a>
                        </li>
                    @endforeach
                </ul>
            </section>
        @endif

        <section class="overflow-hidden rounded-2xl border border-slate-200 bg-white">
            <ul class="divide-y divide-slate-100">
                @forelse ($records as $r)
                    @php $a = $r->appointment; [$short, $pill] = \App\Support\ClerkingForms::style($r->form_type); @endphp
                    <li class="flex flex-wrap items-center gap-x-4 gap-y-1 px-5 py-4">
                        <div class="min-w-0 flex-1">
                            <p class="font-semibold text-slate-900">{{ $a?->full_name }}</p>
                            <p class="truncate text-sm text-slate-500">{{ \Illuminate\Support\Str::limit($r->presenting_complaint, 90) ?: 'No presenting complaint yet' }}</p>
                        </div>
                        <span class="rounded-full px-2 py-0.5 text-xs font-medium ring-1 ring-inset {{ $pill }}">{{ $short }}</span>
                        <span class="w-36 text-right text-xs text-slate-500">{{ $r->isSigned() ? 'Signed '.$r->signed_at->format('j M Y') : 'Updated '.$r->updated_at->diffForHumans() }}</span>
                        <a href="{{ $r->isSigned() ? route('doctor.records.show', $r) : route('doctor.clerking.edit', $a) }}" class="btn-secondary btn-sm">{{ $r->isSigned() ? 'View' : 'Continue' }}</a>
                    </li>
                @empty
                    <li class="px-6 py-12 text-center text-sm text-slate-500">{{ $tab === 'open' ? 'No notes waiting – well done.' : 'No signed notes yet.' }}</li>
                @endforelse
            </ul>
        </section>
        {{ $records->links() }}
    </div>
@endsection
