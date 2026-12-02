<a href="{{ route('team.show', $doctor) }}" class="group card overflow-hidden transition hover:-translate-y-1 hover:shadow-xl hover:shadow-brand-900/5">
    <div class="aspect-[4/3] overflow-hidden bg-gradient-to-br from-brand-100 to-brand-200">
        @if ($doctor->avatar_url)
            <img src="{{ $doctor->avatar_url }}" alt="{{ $doctor->display_name }}" class="size-full object-cover transition duration-500 group-hover:scale-105" loading="lazy">
        @else
            <div class="grid size-full place-items-center font-serif text-5xl text-brand-700/70">{{ $doctor->initials }}</div>
        @endif
    </div>
    <div class="p-5">
        <h3 class="text-lg font-medium group-hover:text-brand-600">{{ $doctor->display_name }}</h3>
        <p class="text-sm font-medium text-brand-700">{{ $doctor->doctorProfile?->specialty }}</p>
        @if ($doctor->doctorProfile?->qualifications)
            <p class="mt-1 text-xs text-slate-500">{{ $doctor->doctorProfile->qualifications }}</p>
        @endif
    </div>
</a>
