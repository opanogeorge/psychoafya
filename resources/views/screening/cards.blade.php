{{-- Screening tool cards (home page and /screening). Expects $tools. --}}
<div class="grid gap-4 sm:grid-cols-2 lg:grid-cols-4">
    @foreach ($tools as $key => $t)
        <a href="{{ route('screening.public.show', $key) }}" class="group card flex flex-col p-6 transition hover:-translate-y-1 hover:border-brand-200 hover:shadow-xl hover:shadow-brand-900/5">
            <span class="grid size-11 place-items-center rounded-xl bg-brand-50 text-brand-700 transition group-hover:bg-brand-700 group-hover:text-white"><x-icon :name="$t['icon'] ?? 'heart'" class="size-5" /></span>
            <h3 class="mt-4 text-lg font-medium">{{ $t['short'] }}</h3>
            <p class="mt-1 flex-1 text-sm leading-relaxed text-slate-600">{{ \Illuminate\Support\Str::limit($t['about'] ?? '', 130) }}</p>
            <span class="mt-4 flex items-center justify-between text-sm">
                <span class="text-slate-500">{{ count($t['items']) }} questions · ~{{ $t['minutes'] ?? 3 }} min</span>
                <span class="inline-flex items-center gap-1 font-semibold text-brand-700">Start <x-icon name="arrow-right" class="size-4 transition group-hover:translate-x-1" /></span>
            </span>
        </a>
    @endforeach
</div>
