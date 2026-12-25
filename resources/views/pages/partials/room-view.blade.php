{{-- "4D view" of the hero photo: slow camera move, viewpoint and time-of-day sliders. --}}
<dialog class="m-auto w-[min(62rem,96vw)] overflow-hidden rounded-[1.75rem] p-0 shadow-2xl backdrop:bg-slate-900/60 backdrop:backdrop-blur-sm" aria-labelledby="room-view-title" data-room>
    <div class="flex items-center justify-between px-7 py-5">
        <h2 id="room-view-title" class="font-sans text-xl font-semibold tracking-tight text-brand-950">{{ $title }} · 4D view</h2>
        <button type="button" class="rounded-lg p-2 text-slate-700 hover:bg-slate-100" data-room-close aria-label="Close"><x-icon name="x" class="size-6" /></button>
    </div>

    <div class="relative aspect-[16/11] overflow-hidden bg-slate-900 sm:aspect-[3/2]" data-room-stage>
        <img src="{{ $image }}" alt="" class="absolute inset-0 size-full object-cover will-change-transform" style="transform: scale(1.2)" data-room-img>
        {{-- light of the day --}}
        <div class="pointer-events-none absolute inset-0 mix-blend-soft-light transition-colors duration-300" data-room-tint></div>
        <div class="pointer-events-none absolute inset-0 transition-colors duration-300" data-room-shade></div>
        {{-- floating dust in the light --}}
        <div class="pointer-events-none absolute inset-0" aria-hidden="true">
            @foreach ([[62, 18, 0], [70, 34, 3], [55, 46, 6], [78, 22, 9], [66, 60, 2], [84, 50, 5], [48, 28, 8], [74, 70, 4]] as [$x, $y, $d])
                <span class="room-dust absolute size-1 rounded-full bg-white/80" style="left: {{ $x }}%; top: {{ $y }}%; animation-delay: -{{ $d }}s"></span>
            @endforeach
        </div>
        <button type="button" class="absolute bottom-6 right-6 grid size-14 place-items-center rounded-full bg-brand-950/85 text-white shadow-lg backdrop-blur hover:bg-brand-900" data-room-play aria-label="Pause">
            <x-icon name="pause" class="size-5" data-icon-pause /><x-icon name="play" class="hidden size-5" data-icon-play />
        </button>
    </div>

    <div class="px-7 pb-7 pt-5">
        <p class="text-[17px] text-slate-600">Move across the room or use the sliders to change your view and the light.</p>
        <div class="mt-5 grid items-end gap-6 sm:grid-cols-[1fr_1fr_auto]">
            <label class="block">
                <span class="mb-3 block text-[17px] font-semibold text-brand-950">Viewpoint</span>
                <input type="range" min="0" max="100" value="10" class="room-range w-full" data-room-view>
            </label>
            <label class="block">
                <span class="mb-3 flex justify-between text-[17px] font-semibold text-brand-950">Time of day <output class="font-medium text-brand-700" data-room-clock>12:00 pm</output></span>
                <input type="range" min="360" max="1200" step="15" value="720" class="room-range w-full" data-room-time>
            </label>
            <button type="button" class="btn rounded-xl border border-slate-200 bg-white px-5 py-3 text-[17px] text-brand-950 hover:bg-slate-50" data-room-reset><x-icon name="rotate-ccw" class="size-4" /> Reset</button>
        </div>
    </div>
</dialog>
