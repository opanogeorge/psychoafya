{{-- Illustration: a patient in a video consultation (used when no About image is uploaded). --}}
<svg class="mx-auto w-full max-w-lg" viewBox="0 0 520 380" role="img" aria-label="A patient talking to a clinician by video">
    <defs>
        <linearGradient id="ab-tab" x1="0" y1="0" x2="1" y2="1"><stop offset="0" stop-color="#3fbf98"/><stop offset="1" stop-color="#10664f"/></linearGradient>
        <linearGradient id="ab-scr" x1="0" y1="0" x2="0" y2="1"><stop offset="0" stop-color="#e6f5ee"/><stop offset="1" stop-color="#c9ead9"/></linearGradient>
        <filter id="ab-sh" x="-10%" y="-10%" width="120%" height="130%"><feDropShadow dx="0" dy="10" stdDeviation="10" flood-color="#0e3d33" flood-opacity=".18"/></filter>
    </defs>
    {{-- leaves --}}
    <g fill="#43a784" opacity=".55">
        <path d="M40 210c-30-40-10-90 30-100 10 40-5 80-30 100z"/><path d="M70 230c10-45 55-70 90-55-15 40-55 60-90 55z"/>
    </g>
    <g fill="#77c6a7" opacity=".7"><path d="M470 60c40 0 55 50 30 80-30-15-40-50-30-80z"/><path d="M500 150c-35 5-55 40-45 70 35-5 55-40 45-70z"/></g>
    {{-- tablet --}}
    <g filter="url(#ab-sh)" transform="rotate(4 380 190)">
        <rect x="290" y="40" width="190" height="270" rx="24" fill="url(#ab-tab)"/>
        <rect x="302" y="54" width="166" height="242" rx="14" fill="url(#ab-scr)"/>
        <circle cx="385" cy="135" r="34" fill="#6b3e22"/>
        <circle cx="385" cy="150" r="26" fill="#8a5333"/>
        <path d="M335 270c4-50 30-75 50-75s46 25 50 75z" fill="#f1ede4"/>
        <path d="M368 200l17 30 17-30z" fill="#10664f"/>
        <g transform="translate(355 262)"><circle r="9" fill="#2bb07f"/><circle cx="30" r="9" fill="#e5484d"/><circle cx="60" r="9" fill="#2bb07f"/></g>
    </g>
    {{-- chair & person --}}
    <path d="M70 330c0-70 20-110 70-120h70c40 10 55 50 55 120z" fill="#5fb59a"/>
    <rect x="95" y="320" width="10" height="45" rx="5" fill="#b87a3e"/><rect x="230" y="320" width="10" height="45" rx="5" fill="#b87a3e"/>
    <circle cx="190" cy="120" r="30" fill="#5a3620"/>
    <path d="M150 260c0-60 15-100 45-110 35 5 55 40 55 105z" fill="#e8a32c"/>
    <path d="M240 200c25-10 40-25 55-45" stroke="#e8a32c" stroke-width="20" stroke-linecap="round" fill="none"/>
    <path d="M150 260h120l20 60h-25l-15-35h-95z" fill="#2c4a6e"/>
    <ellipse cx="300" cy="330" rx="22" ry="9" fill="#ffffff"/>
    {{-- books --}}
    <rect x="60" y="345" width="110" height="16" rx="3" fill="#3c7f68"/><rect x="66" y="331" width="98" height="16" rx="3" fill="#d9e8df"/>
</svg>
