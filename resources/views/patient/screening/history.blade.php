{{-- Results list for one tab. Expects $history and $emptyText. --}}
<section class="card overflow-hidden">
    <div class="border-b border-slate-100 px-6 py-4">
        <h3 class="font-sans text-base font-semibold text-slate-900">Your results</h3>
        <p class="text-xs text-slate-500">Private to you unless you choose to share a result with the clinic.</p>
    </div>
    <ul class="divide-y divide-slate-100">
        @forelse ($history as $item)
            <li>
                <a href="{{ route('patient.screening.show', $item) }}" class="flex flex-wrap items-center justify-between gap-3 px-6 py-4 hover:bg-slate-50">
                    <span>
                        <span class="block font-medium text-slate-900">{{ $item->tool_name }}</span>
                        <span class="block text-xs text-slate-500">{{ $item->created_at->format('j M Y, g:i a') }}{{ $item->ai_summary ? ' · AI summary' : '' }}</span>
                    </span>
                    <span class="flex items-center gap-2">
                        @if ($item->shared_at) <span class="text-xs text-brand-700">Shared</span> @endif
                        <span class="rounded-full px-2.5 py-1 text-xs font-medium {{ \App\Support\ScreeningTools::toneClasses($item->band_tone)['pill'] }}">{{ $item->band_label }}</span>
                    </span>
                </a>
            </li>
        @empty
            <li class="px-6 py-10 text-center text-sm text-slate-500">{{ $emptyText }}</li>
        @endforelse
    </ul>
</section>
