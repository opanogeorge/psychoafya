@extends('layouts.portal')

@section('title', 'Prescriptions')

@section('content')
    <div class="max-w-5xl space-y-5">
        <div class="flex flex-wrap items-center justify-between gap-3">
            <nav class="flex flex-wrap gap-1 rounded-xl bg-slate-100 p-1 text-sm">
                @foreach ($tabs as $k => $l)
                    <a href="{{ route('pharmacy.prescriptions.index', ['tab' => $k]) }}" class="rounded-lg px-3 py-1.5 font-medium {{ $tab === $k ? 'bg-white text-slate-900 shadow-sm' : 'text-slate-600 hover:text-slate-900' }}">{{ $l }}</a>
                @endforeach
            </nav>
            <form method="GET" class="flex gap-2">
                <input type="hidden" name="tab" value="{{ $tab }}">
                <input name="q" value="{{ request('q') }}" class="input py-1.5" placeholder="Code, patient or phone">
                <button class="btn-secondary btn-sm">Search</button>
            </form>
        </div>

        <section class="card overflow-hidden">
            <ul class="divide-y divide-slate-100">
                @forelse ($rxs as $rx)
                    @include('pharmacy.row', ['rx' => $rx])
                @empty
                    <li class="px-5 py-12 text-center text-sm text-slate-500">No prescriptions here.</li>
                @endforelse
            </ul>
        </section>
        {{ $rxs->links() }}
    </div>
@endsection
