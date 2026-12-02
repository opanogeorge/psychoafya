@props(['appointment' => null, 'level' => null, 'size' => 'sm'])
@php
    $lvl = $level ?? $appointment?->triage_level;
@endphp
@if ($lvl)
    <span {{ $attributes->merge(['class' => 'inline-flex items-center gap-1 rounded-full font-semibold ring-1 ring-inset '.\App\Support\Clinical::triageClasses((int) $lvl).' '.($size === 'lg' ? 'px-3 py-1 text-sm' : 'px-2 py-0.5 text-[11px]')]) }} title="Triage category">
        {{ \App\Support\Clinical::triageName((int) $lvl) }}
    </span>
@endif
