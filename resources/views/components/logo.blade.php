@props(['light' => false])

@php
    // Priority: logo uploaded in Settings → General, then public/images/logo.png, then the built-in mark.
    $uploaded = config('psychoafia.branding.logo');
    $src = $uploaded
        ? \Illuminate\Support\Facades\Storage::disk('public')->url($uploaded)
        : (file_exists(public_path('images/logo.png')) ? asset('images/logo.png') : null);
@endphp

@if ($src)
    <span @class(['inline-flex items-center', 'rounded-lg bg-white px-2 py-1' => $light])>
        <img src="{{ $src }}" alt="{{ config('psychoafia.name') }}" class="h-10 w-auto max-w-44 object-contain">
    </span>
@else
    <span class="flex items-center gap-2.5">
        <span @class([
            'grid size-10 place-items-center rounded-xl',
            'bg-brand-700 text-white' => ! $light,
            'bg-white/10 text-white ring-1 ring-white/20' => $light,
        ])>
            <x-icon name="leaf" class="size-5" />
        </span>
        <span class="leading-tight">
            <span @class(['block font-serif text-lg font-semibold', 'text-brand-900' => ! $light, 'text-white' => $light])>{{ config('psychoafia.name') }}</span>
            @if (config('psychoafia.tagline'))
                <span @class(['block text-[11px] tracking-wide', 'text-slate-500' => ! $light, 'text-brand-200' => $light])>{{ config('psychoafia.tagline') }}</span>
            @endif
        </span>
    </span>
@endif
