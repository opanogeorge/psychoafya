@extends('layouts.app')

@section('title', 'One minute pause')
@section('description', 'A free one-minute breathing exercise to help you slow down.')

@section('content')
    <section class="pb-14 pt-4">
        <div class="container-site">
            <div class="mx-auto max-w-3xl rounded-[2rem] bg-[#efedfb] px-6 py-12 text-center sm:px-12" data-pause>
                <p class="text-sm font-bold uppercase tracking-[0.12em] text-violet-700">Free · one minute</p>
                <h1 class="mt-3 text-4xl sm:text-5xl">One minute pause</h1>
                <p class="mx-auto mt-3 max-w-lg text-lg text-slate-600">Follow the circle. Breathe in as it grows, hold, and breathe out slowly as it shrinks.</p>

                <div class="relative mx-auto mt-10 grid size-72 place-items-center sm:size-80">
                    <div class="absolute inset-0 rounded-full bg-violet-200/50"></div>
                    <div class="absolute rounded-full bg-gradient-to-br from-sky-400 via-violet-500 to-indigo-600 shadow-2xl shadow-violet-500/30 transition-all ease-in-out" style="width: 40%; height: 40%; transition-duration: 1s" data-pause-orb></div>
                    <div class="relative text-white">
                        <p class="text-2xl font-bold drop-shadow" data-pause-cue>Ready?</p>
                        <p class="mt-1 text-sm font-medium opacity-90" data-pause-time>1:00</p>
                    </div>
                </div>

                <div class="mt-10 flex flex-wrap justify-center gap-3">
                    <button type="button" class="btn-primary rounded-xl px-8 py-3.5 text-lg" data-pause-start>Start</button>
                    <button type="button" class="btn rounded-xl border border-slate-200 bg-white px-6 py-3.5 text-lg text-brand-950 hover:bg-slate-50" data-pause-reset>Reset</button>
                </div>
                <p class="mt-8 hidden text-lg font-medium text-brand-800" data-pause-done>Well done. Notice how you feel now. 🌿</p>
                <p class="mt-6 text-sm text-slate-500">Feeling overwhelmed most days? <a href="{{ route('screening.public') }}" class="font-semibold text-brand-700 underline">Try a free screening</a> or <a href="{{ route('appointments.create') }}" class="font-semibold text-brand-700 underline">book a visit</a>.</p>
            </div>
        </div>
    </section>
@endsection
