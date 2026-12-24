{{-- One sidebar link. $item = [label, route, params, active pattern, icon, badge, children?], $child = nested under a parent --}}
@php
    [$label, $route, $params, $pattern, $icon, $badge] = $item;
    $child ??= false;
    $active = $isActive($pattern);
    $href = route($route, $params);
    $pinId = $route.($params ? ':'.implode(',', $params) : '');
@endphp
<div class="group/link relative" data-nav-row>
    <a href="{{ $href }}"
       @if ($route === 'team.show') target="_blank" @endif
       data-nav-link data-label="{{ $label }}" data-search="{{ strtolower($label.' '.$groupLabel) }}" data-pin-id="{{ $pinId }}" data-icon="{{ $icon }}"
       @class([
           'relative flex items-center gap-3 rounded-lg pr-9 text-sm font-medium outline-none transition focus-visible:ring-2 focus-visible:ring-brand-300',
           'py-2 pl-3' => ! $child && ! ($adminArea ?? false),
           'py-2.5 pl-3.5 text-[15px]' => ! $child && ($adminArea ?? false),
           'py-1.5 pl-3 text-[13px]' => $child,
           'bg-white/10 text-white shadow-inner shadow-black/10' => $active && ! ($adminArea ?? false),
           'bg-brand-600 text-white shadow-sm shadow-black/20' => $active && ($adminArea ?? false),
           'text-brand-200 hover:bg-white/5 hover:text-white' => ! $active && ! ($adminArea ?? false),
           'text-white/80 hover:bg-white/5 hover:text-white' => ! $active && ($adminArea ?? false),
       ])
       @if ($active) aria-current="page" @endif>
        @if ($active && ! $child && ! ($adminArea ?? false))
            <span class="absolute inset-y-1.5 left-0 w-1 rounded-r-full bg-brand-300"></span>
        @endif
        <span class="relative shrink-0">
            <x-icon :name="$icon" class="{{ $child ? 'size-4' : (($adminArea ?? false) ? 'size-5' : 'size-[18px]') }} {{ $active ? 'text-white' : 'opacity-80 group-hover/link:opacity-100' }}" />
            @if ($badge)
                <span class="absolute -right-1.5 -top-1.5 hidden size-2.5 rounded-full ring-2 ring-brand-950 {{ \Illuminate\Support\Str::before($badgeTone($route), ' ') }}" data-mini-dot></span>
            @endif
        </span>
        <span class="flex-1 truncate" data-mini-hide>{{ $label }}</span>
        @if ($badge)
            <span class="min-w-5 rounded-full px-1.5 py-0.5 text-center text-[11px] font-semibold {{ $badgeTone($route) }}" data-mini-hide>{{ $badge }}</span>
        @endif
    </a>
    <button type="button" class="absolute right-1.5 top-1/2 hidden -translate-y-1/2 rounded-md p-1 text-brand-400 opacity-0 transition hover:bg-white/10 hover:text-amber-300 focus:opacity-100 group-hover/link:opacity-100 lg:block" data-pin-toggle data-mini-hide aria-label="Pin {{ $label }} to the top" title="Pin to the top">
        <x-icon name="star" class="size-3.5" />
    </button>
</div>
