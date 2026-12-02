@props(['user', 'size' => 'size-10', 'text' => 'text-sm'])

@if ($user->avatar_url)
    <img src="{{ $user->avatar_url }}" alt="{{ $user->name }}" {{ $attributes->merge(['class' => "$size shrink-0 rounded-full object-cover"]) }}>
@else
    <span {{ $attributes->merge(['class' => "$size $text grid shrink-0 place-items-center rounded-full bg-brand-100 font-semibold text-brand-800"]) }}>{{ $user->initials }}</span>
@endif
