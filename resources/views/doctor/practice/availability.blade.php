@extends('layouts.portal')

@section('title', 'Availability')
@section('subtitle', 'Set when patients can request appointments with you. Times use EAT.')

@section('actions')
    <a href="{{ route('doctor.appointments.index', ['when' => 'upcoming']) }}" class="btn-secondary btn-sm"><x-icon name="calendar" class="size-4" /> My schedule</a>
@endsection

@section('content')
    @php
        $days = old('days', $profile?->available_days ?? [1, 2, 3, 4, 5]);
        $days = array_map('intval', (array) $days);
    @endphp
    <div class="mx-auto max-w-[90rem] space-y-6">
        <div class="grid items-start gap-6 xl:grid-cols-2">
            <form method="POST" action="{{ route('doctor.availability.update') }}" class="rounded-2xl border border-slate-200 bg-white p-6 sm:p-7">
                @csrf @method('PUT')
                <h2 class="font-sans text-xl font-semibold text-slate-900">Weekly hours</h2>
                @unless ($profile?->available_days)
                    <p class="mt-1 text-sm text-amber-700">Not set yet – patients can book you in any clinic session you’re on.</p>
                @endunless
                <div class="mt-5 flex flex-wrap gap-x-6 gap-y-3">
                    @foreach (\App\Services\DoctorAvailability::DAYS as $n => $d)
                        <label class="flex cursor-pointer items-center gap-2 text-slate-800">
                            <input type="checkbox" name="days[]" value="{{ $n }}" class="size-5 accent-brand-700" @checked(in_array($n, $days, true))> {{ $d }}
                        </label>
                    @endforeach
                </div>
                @error('days') <p class="field-error">{{ $message }}</p> @enderror
                <div class="mt-6 grid gap-4 sm:grid-cols-2">
                    <div><label for="from" class="label">Start</label><input id="from" type="time" name="from" value="{{ old('from', $profile?->available_from ? substr($profile->available_from, 0, 5) : '08:00') }}" class="input">@error('from')<p class="field-error">{{ $message }}</p>@enderror</div>
                    <div><label for="to" class="label">Finish</label><input id="to" type="time" name="to" value="{{ old('to', $profile?->available_to ? substr($profile->available_to, 0, 5) : '17:00') }}" class="input">@error('to')<p class="field-error">{{ $message }}</p>@enderror</div>
                </div>
                <p class="mt-5 flex items-start gap-2 rounded-xl bg-brand-50/70 p-4 text-sm text-brand-900"><x-icon name="info" class="mt-0.5 size-4 shrink-0" /> We keep existing appointments. New bookings with you must fall on these days and within these hours (in the clinic sessions you’re on), and cannot overlap.</p>
                <div class="mt-5 flex justify-end"><button class="btn-primary" data-loading-text="Saving…">Save availability</button></div>
            </form>

            <div class="space-y-6">
                <form method="POST" action="{{ route('doctor.availability.block') }}" class="rounded-2xl border border-slate-200 bg-white p-6 sm:p-7">
                    @csrf
                    <h2 class="font-sans text-xl font-semibold text-slate-900">Time off</h2>
                    <div class="mt-5 grid gap-4 sm:grid-cols-2">
                        <div><label for="date" class="label">Unavailable date</label><input id="date" type="date" name="date" min="{{ today()->toDateString() }}" value="{{ old('date') }}" required class="input @error('date') input-error @enderror">@error('date')<p class="field-error">{{ $message }}</p>@enderror</div>
                        <div><label for="reason" class="label">Reason <span class="font-normal text-slate-400">(optional, private)</span></label><input id="reason" name="reason" value="{{ old('reason') }}" maxlength="150" class="input" placeholder="e.g. Leave, conference"></div>
                    </div>
                    <div class="mt-5 flex justify-end"><button class="btn-primary">Block date</button></div>

                    @if ($timeOff->isNotEmpty())
                        <ul class="mt-5 divide-y divide-slate-100 border-t border-slate-100">
                            @foreach ($timeOff as $off)
                                <li class="flex items-center justify-between gap-3 py-2.5 text-sm">
                                    <span><span class="font-medium text-slate-900">{{ \Illuminate\Support\Carbon::parse($off->date)->format('D j M Y') }}</span>@if ($off->reason)<span class="text-slate-500"> · {{ $off->reason }}</span>@endif</span>
                                    <button form="unblock-{{ $off->id }}" class="text-xs font-medium text-rose-600 hover:underline">Remove</button>
                                </li>
                            @endforeach
                        </ul>
                    @endif
                </form>
                @foreach ($timeOff as $off)
                    <form id="unblock-{{ $off->id }}" method="POST" action="{{ route('doctor.availability.unblock', $off->id) }}" class="hidden">@csrf @method('DELETE')</form>
                @endforeach

                <section class="rounded-2xl border border-slate-200 bg-white p-6 sm:p-7">
                    <h2 class="font-sans text-lg font-semibold text-slate-900">Clinic sessions you’re on</h2>
                    <p class="text-sm text-slate-500">Set by the clinic (Clinic schedule). Your hours above narrow these down.</p>
                    <ul class="mt-3 divide-y divide-slate-100 text-sm">
                        @forelse ($mine as $s)
                            <li class="flex flex-wrap items-center justify-between gap-3 py-2.5"><span class="font-medium text-slate-900">{{ $s->name }}</span><span class="text-slate-500">{{ $s->days_label }} · {{ $s->hours }}</span></li>
                        @empty
                            <li class="py-4 text-slate-500">Not on a specific session – you can be booked in any session that offers your services.</li>
                        @endforelse
                    </ul>
                    @if ($services->isNotEmpty())
                        <p class="mt-3 text-xs text-slate-500">Services: {{ $services->pluck('name')->implode(', ') }} · <a href="{{ route('doctor.profile-fees.edit') }}" class="font-medium text-brand-700 hover:underline">change</a></p>
                    @endif
                </section>
            </div>
        </div>
    </div>
@endsection
