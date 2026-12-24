{{-- Soft "3D" illustrations for the Free Services cards. $art: screening | pause | message --}}
@switch($art)
    @case('screening')
        <svg class="size-[5.5rem]" viewBox="0 0 96 96" aria-hidden="true">
            <defs>
                <linearGradient id="fa-board" x1="0" y1="0" x2="1" y2="1"><stop offset="0" stop-color="#ffffff"/><stop offset="1" stop-color="#dcefe7"/></linearGradient>
                <linearGradient id="fa-clip" x1="0" y1="0" x2="0" y2="1"><stop offset="0" stop-color="#ffb547"/><stop offset="1" stop-color="#f08a1c"/></linearGradient>
                <linearGradient id="fa-tick" x1="0" y1="0" x2="1" y2="1"><stop offset="0" stop-color="#3fcf8e"/><stop offset="1" stop-color="#129466"/></linearGradient>
                <filter id="fa-sh" x="-20%" y="-20%" width="140%" height="140%"><feDropShadow dx="0" dy="4" stdDeviation="3" flood-color="#0e3d33" flood-opacity=".18"/></filter>
            </defs>
            <g filter="url(#fa-sh)" transform="rotate(-6 46 50)">
                <rect x="18" y="14" width="52" height="68" rx="9" fill="#2bb07f"/>
                <rect x="22" y="18" width="44" height="60" rx="6" fill="url(#fa-board)"/>
                <rect x="33" y="9" width="22" height="11" rx="4" fill="url(#fa-clip)"/>
                @foreach ([30, 42, 54] as $y)
                    <path d="M28 {{ $y }}l3 3 5-6" fill="none" stroke="#1f9e70" stroke-width="3" stroke-linecap="round" stroke-linejoin="round"/>
                    <rect x="40" y="{{ $y - 3 }}" width="20" height="4" rx="2" fill="#9fc9b8"/>
                @endforeach
            </g>
            <g filter="url(#fa-sh)">
                <circle cx="68" cy="68" r="15" fill="url(#fa-tick)"/>
                <path d="M61 68l5 5 9-10" fill="none" stroke="#fff" stroke-width="4" stroke-linecap="round" stroke-linejoin="round"/>
            </g>
        </svg>
        @break
    @case('pause')
        <svg class="size-[5.5rem]" viewBox="0 0 96 96" aria-hidden="true">
            <defs>
                <linearGradient id="fp-a" x1="0" y1="0" x2="1" y2="1"><stop offset="0" stop-color="#5ab0ff"/><stop offset="1" stop-color="#2c5cf0"/></linearGradient>
                <linearGradient id="fp-b" x1="0" y1="0" x2="1" y2="1"><stop offset="0" stop-color="#c06bff"/><stop offset="1" stop-color="#6a2ee8"/></linearGradient>
                <radialGradient id="fp-c" cx=".35" cy=".3" r=".8"><stop offset="0" stop-color="#ffffff"/><stop offset=".35" stop-color="#9fd0ff"/><stop offset="1" stop-color="#3466f2"/></radialGradient>
                <filter id="fp-sh" x="-20%" y="-20%" width="140%" height="140%"><feDropShadow dx="0" dy="4" stdDeviation="3" flood-color="#2a1a6b" flood-opacity=".25"/></filter>
            </defs>
            <g filter="url(#fp-sh)">
                <ellipse cx="48" cy="52" rx="34" ry="13" transform="rotate(-28 48 52)" fill="none" stroke="url(#fp-b)" stroke-width="9"/>
                <path d="M44 14 C 58 26, 58 44, 48 52 C 38 60, 40 76, 52 86" fill="none" stroke="url(#fp-a)" stroke-width="10" stroke-linecap="round"/>
                <circle cx="48" cy="50" r="10" fill="url(#fp-c)"/>
            </g>
        </svg>
        @break
    @default
        <svg class="size-[5.5rem]" viewBox="0 0 96 96" aria-hidden="true">
            <defs>
                <linearGradient id="fm-a" x1="0" y1="0" x2="1" y2="1"><stop offset="0" stop-color="#ffb066"/><stop offset="1" stop-color="#f26b1d"/></linearGradient>
                <linearGradient id="fm-b" x1="0" y1="0" x2="1" y2="1"><stop offset="0" stop-color="#ffffff"/><stop offset="1" stop-color="#f6e3d2"/></linearGradient>
                <filter id="fm-sh" x="-20%" y="-20%" width="140%" height="140%"><feDropShadow dx="0" dy="4" stdDeviation="3" flood-color="#7a3a0c" flood-opacity=".22"/></filter>
            </defs>
            <g filter="url(#fm-sh)">
                <path d="M52 12c17 0 30 11 30 25s-13 25-30 25c-3 0-5 0-8-1l-11 7 3-11c-8-5-14-12-14-20 0-14 13-25 30-25z" fill="url(#fm-a)"/>
                <path d="M36 36c15 0 26 10 26 22s-11 22-26 22c-2 0-5 0-7-1l-12 7 3-11c-6-4-10-10-10-17 0-12 11-22 26-22z" fill="url(#fm-b)"/>
                <circle cx="27" cy="58" r="3.6" fill="#ef5b2a"/><circle cx="37" cy="58" r="3.6" fill="#ef5b2a"/><circle cx="47" cy="58" r="3.6" fill="#ef5b2a"/>
            </g>
        </svg>
@endswitch
