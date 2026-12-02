@extends('layouts.portal')

@section('title', 'My appointments')

@section('actions')
    <a href="{{ route('appointments.create') }}" class="btn-primary btn-sm"><x-icon name="plus" class="size-4" /> Book appointment</a>
@endsection

@section('content')
    <div class="max-w-5xl">
        <div class="mb-5 flex flex-wrap gap-2">
            <a href="{{ route('patient.appointments.index') }}"
               @class(['rounded-full px-4 py-1.5 text-sm font-medium', 'bg-brand-700 text-white' => ! request('status'), 'bg-white text-slate-600 ring-1 ring-slate-200 hover:bg-slate-50' => request('status')])>All</a>
            @foreach (\App\Models\Appointment::STATUSES as $key => $label)
                <a href="{{ route('patient.appointments.index', ['status' => $key]) }}"
                   @class(['rounded-full px-4 py-1.5 text-sm font-medium', 'bg-brand-700 text-white' => request('status') === $key, 'bg-white text-slate-600 ring-1 ring-slate-200 hover:bg-slate-50' => request('status') !== $key])>{{ $label }}</a>
            @endforeach
        </div>

        <div class="card overflow-hidden">
            @forelse ($appointments as $a)
                @include('patient.partials.appointment-row', ['a' => $a])
            @empty
                <div class="px-6 py-14 text-center text-slate-500">
                    No appointments yet. <a href="{{ route('appointments.create') }}" class="font-medium text-brand-700 underline">Book your first one</a>.
                </div>
            @endforelse
        </div>

        <div class="mt-5">{{ $appointments->links() }}</div>
    </div>
@endsection
