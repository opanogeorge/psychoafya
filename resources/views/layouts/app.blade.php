@php
    $site = config('psychoafia');
    // @section('x', 'value') stores escaped text, so decode before {{ }} escapes it again.
    $pageTitle = html_entity_decode(trim($__env->yieldContent('title')), ENT_QUOTES);
    $fullTitle = $pageTitle ? "{$pageTitle} — {$site['name']}" : "{$site['name']} — {$site['tagline']}";
    $metaDescription = html_entity_decode(trim($__env->yieldContent('description')), ENT_QUOTES) ?: $site['description'];
    $nav = [
        ['label' => 'Home', 'route' => 'home', 'active' => 'home', 'wide_only' => true],
        ['label' => 'Services', 'route' => 'services.index', 'active' => 'services.*'],
        ...(config('psychoafia.telepsychiatry.show_page') ? [['label' => 'Telepsychiatry', 'route' => 'telepsychiatry', 'active' => 'telepsychiatry']] : []),
        ['label' => 'Our specialists', 'route' => 'team.index', 'active' => 'team.*', 'children' => [
            ['label' => 'Psychiatrists', 'url' => route('team.index', ['type' => 'psychiatrists']), 'hint' => 'Assessment, diagnosis & medication'],
            ['label' => 'Psychologists', 'url' => route('team.index', ['type' => 'psychologists']), 'hint' => 'Psychological assessment & therapy'],
            ['label' => 'Counsellors', 'url' => route('team.index', ['type' => 'counsellors']), 'hint' => 'Supportive counselling'],
            ['label' => 'All specialists', 'url' => route('team.index'), 'hint' => null],
        ]],
        ...(config('psychoafia.facilities.enabled', true) ? [['label' => 'Our clinics', 'route' => 'clinics.index', 'active' => 'clinics.*', 'children' => [
            ['label' => 'Find a clinic near you', 'url' => route('clinics.index'), 'hint' => 'Mental health facilities in your area'],
            ['label' => 'Add a facility', 'url' => route('clinics.create'), 'hint' => 'Listed after verification'],
        ]]] : []),
        ...(config('psychoafia.screening.enabled') && config('psychoafia.screening.public', true) ? [['label' => 'Free screening', 'route' => 'screening.public', 'active' => 'screening.public*']] : []),
        ['label' => 'About', 'route' => 'about', 'active' => 'about'],
        ['label' => 'Contact', 'route' => 'contact', 'active' => 'contact'],
    ];
@endphp
<!DOCTYPE html>
<html lang="{{ str_replace('_', '-', app()->getLocale()) }}">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title>{{ $fullTitle }}</title>
    <meta name="description" content="{{ $metaDescription }}">
    <meta name="theme-color" content="#10664f">
    <link rel="canonical" href="{{ url()->current() }}">

    <meta property="og:type" content="website">
    <meta property="og:site_name" content="{{ $site['name'] }}">
    <meta property="og:title" content="{{ $fullTitle }}">
    <meta property="og:description" content="{{ $metaDescription }}">
    <meta property="og:url" content="{{ url()->current() }}">
    @if (file_exists(public_path('images/og.jpg')))
        <meta property="og:image" content="{{ asset('images/og.jpg') }}">
    @elseif (! empty($site['home']['hero_image']))
        <meta property="og:image" content="{{ \Illuminate\Support\Facades\Storage::disk('public')->url($site['home']['hero_image']) }}">
    @endif
    @if (! empty($site['branding']['favicon']))
        <link rel="icon" href="{{ \Illuminate\Support\Facades\Storage::disk('public')->url($site['branding']['favicon']) }}">
    @endif

    <link rel="preconnect" href="https://fonts.bunny.net">
    <link href="https://fonts.bunny.net/css?family=figtree:400,500,600,700,800" rel="stylesheet">

    @vite(['resources/css/app.css', 'resources/js/app.js'])
    @stack('head')
</head>
<body class="site flex min-h-screen flex-col">
    <a href="#main" class="sr-only focus:not-sr-only focus:fixed focus:left-4 focus:top-4 focus:z-50 focus:rounded-lg focus:bg-white focus:px-4 focus:py-2 focus:shadow">Skip to content</a>

    {{-- Urgent help: always visible, one tap opens the crisis numbers --}}
    <div class="bg-brand-900 text-brand-50">
        <div class="container-site flex items-center gap-3 py-1.5 text-xs sm:text-sm">
            <button type="button" class="inline-flex items-center gap-2 rounded-lg bg-rose-50 px-3.5 py-1.5 font-semibold text-rose-800 shadow-sm transition hover:bg-white" data-urgent-open aria-haspopup="dialog">
                <x-icon name="phone" class="size-4" /> Urgent help
            </button>
            <span class="hidden text-brand-100 sm:inline">In danger now? Call <a href="tel:999" class="font-semibold text-white underline decoration-brand-400 underline-offset-2">999</a> or <a href="tel:112" class="font-semibold text-white underline decoration-brand-400 underline-offset-2">112</a></span>
            <span class="ml-auto hidden items-center gap-1.5 text-brand-200 md:inline-flex"><x-icon name="shield-check" class="size-3.5" /> Private &amp; confidential</span>
            {{-- Account links on phones and tablets (the desktop header has its own) --}}
            <span class="ml-auto flex items-center gap-3 font-semibold md:ml-4 lg:hidden">
                @auth
                    <a href="{{ route('dashboard') }}" class="text-white underline-offset-2 hover:underline">My account</a>
                @else
                    <a href="{{ route('login') }}" class="text-white underline-offset-2 hover:underline">Log in</a>
                    @if ($site['registration']['patients_open'])
                        <span class="text-brand-400" aria-hidden="true">·</span>
                        <a href="{{ route('register') }}" class="text-white underline-offset-2 hover:underline">Create account</a>
                    @endif
                @endauth
            </span>
        </div>
    </div>
    @include('partials.urgent-help')

    {{-- Announcement bar (Settings → Website content) --}}
    @if (! empty($site['announcement']['enabled']) && filled($site['announcement']['text'] ?? null))
        <div class="bg-sand-100 text-brand-900">
            <div class="container-site flex flex-wrap items-center justify-center gap-x-3 gap-y-1 py-2.5 text-center text-sm">
                <x-icon name="sparkles" class="size-4 text-brand-600" />
                <span>{{ $site['announcement']['text'] }}</span>
                @php
                    // Forgiving link: "/book", "book", "www.site.com", "https://…", "tel:…". Anything unusable → the booking page.
                    $annLink = trim((string) ($site['announcement']['link_url'] ?? ''));
                    $annHref = match (true) {
                        $annLink === '' => route('appointments.create'),
                        (bool) preg_match('#^(https?://|mailto:|tel:)#i', $annLink) => $annLink,
                        (bool) preg_match('#^www\.[a-z0-9-]+\.[a-z]{2,}#i', $annLink) => 'https://'.$annLink,
                        (bool) preg_match('#^/?[a-z0-9][a-z0-9/_\-\#?=&]*$#i', $annLink) && ! str_starts_with(strtolower($annLink), 'www') => url('/'.ltrim($annLink, '/')),
                        default => route('appointments.create'),
                    };
                @endphp
                @if (filled($site['announcement']['link_text'] ?? null) || filled($site['announcement']['link_url'] ?? null))
                    <a href="{{ $annHref }}" class="inline-flex items-center gap-1 font-semibold text-brand-700 underline underline-offset-2 hover:text-brand-900">
                        {{ $site['announcement']['link_text'] ?: 'Learn more' }} <x-icon name="arrow-right" class="size-3.5" />
                    </a>
                @endif
            </div>
        </div>
    @endif

    <header class="sticky top-0 z-40 border-b border-slate-200/70 bg-white/90 backdrop-blur-md transition-shadow" data-elevate>
        <div class="container-site flex h-[72px] items-center justify-between gap-6">
            <a href="{{ route('home') }}" class="shrink-0" aria-label="{{ $site['name'] }} home"><x-logo /></a>

            <nav class="hidden items-center gap-0.5 lg:flex" aria-label="Main">
                @foreach ($nav as $item)
                    @php $isOn = request()->routeIs($item['active']); @endphp
                    @if (! empty($item['wide_only']))
                        <a href="{{ route($item['route']) }}" @class(['hidden rounded-lg px-3 py-2 text-[15px] font-medium transition xl:inline-block', 'text-brand-800 bg-brand-50' => $isOn, 'text-slate-600 hover:text-brand-800 hover:bg-slate-50' => ! $isOn])>{{ $item['label'] }}</a>
                    @elseif (! empty($item['children']))
                        <div class="group relative">
                            <a href="{{ route($item['route']) }}" aria-haspopup="true"
                               @class(['inline-flex items-center gap-1 rounded-lg px-3 py-2 text-[15px] font-medium transition', 'text-brand-800 bg-brand-50' => $isOn, 'text-slate-600 hover:text-brand-800 hover:bg-slate-50' => ! $isOn])>
                                {{ $item['label'] }} <x-icon name="chevron-down" class="size-3.5 transition group-hover:rotate-180 group-focus-within:rotate-180" />
                            </a>
                            <div class="invisible absolute left-0 top-full z-40 w-72 pt-2 opacity-0 transition group-hover:visible group-hover:opacity-100 group-focus-within:visible group-focus-within:opacity-100">
                                <div class="rounded-2xl border border-slate-200 bg-white p-2 shadow-xl shadow-brand-900/10">
                                    @foreach ($item['children'] as $child)
                                        <a href="{{ $child['url'] }}" class="block rounded-xl px-3 py-2.5 hover:bg-brand-50">
                                            <span class="block text-sm font-semibold text-slate-900">{{ $child['label'] }}</span>
                                            @if ($child['hint'])<span class="block text-xs text-slate-500">{{ $child['hint'] }}</span>@endif
                                        </a>
                                    @endforeach
                                </div>
                            </div>
                        </div>
                    @else
                        <a href="{{ route($item['route']) }}"
                           @class(['rounded-lg px-3 py-2 text-[15px] font-medium transition', 'text-brand-800 bg-brand-50' => $isOn, 'text-slate-600 hover:text-brand-800 hover:bg-slate-50' => ! $isOn])
                           @if ($isOn) aria-current="page" @endif>{{ $item['label'] }}</a>
                    @endif
                @endforeach
            </nav>

            <div class="flex items-center gap-2">
                @auth
                    <a href="{{ route('dashboard') }}" class="btn-ghost hidden items-center gap-2 lg:inline-flex">
                        <x-avatar :user="auth()->user()" size="size-7" text="text-[10px]" /> My account
                    </a>
                @else
                    <a href="{{ route('login') }}" class="btn-ghost hidden lg:inline-flex">Log in</a>
                @endauth
                <a href="{{ route('appointments.create') }}" class="btn-primary hidden sm:inline-flex">Book appointment</a>
                @auth
                    <a href="{{ route('dashboard') }}" class="lg:hidden" aria-label="My account"><x-avatar :user="auth()->user()" size="size-9" text="text-xs" /></a>
                @else
                    <a href="{{ route('login') }}" class="inline-flex items-center gap-1.5 rounded-xl border border-brand-200 px-3 py-2 text-sm font-semibold text-brand-800 hover:bg-brand-50 lg:hidden"><x-icon name="user" class="size-4" /> Log in</a>
                @endauth
                <button type="button" class="btn-ghost px-3 lg:hidden" data-toggle="mobile-nav" aria-controls="mobile-nav" aria-expanded="false" aria-label="Open menu">
                    <x-icon name="menu" class="size-6" />
                </button>
            </div>
        </div>

        <nav id="mobile-nav" class="hidden border-t border-slate-200 bg-white lg:hidden" aria-label="Mobile">
            <div class="container-site flex flex-col gap-1 py-4">
                @guest
                    <div class="mb-3 grid grid-cols-2 gap-2">
                        <a href="{{ route('login') }}" class="inline-flex items-center justify-center gap-2 rounded-xl border border-slate-200 px-4 py-3 font-semibold text-brand-900 hover:bg-slate-50"><x-icon name="user" class="size-4" /> Log in</a>
                        @if ($site['registration']['patients_open'])
                            <a href="{{ route('register') }}" class="inline-flex items-center justify-center gap-2 rounded-xl bg-brand-700 px-4 py-3 font-semibold text-white hover:bg-brand-800"><x-icon name="user-plus" class="size-4" /> Create account</a>
                        @endif
                    </div>
                @endguest
                @foreach ($nav as $item)
                    <a href="{{ route($item['route']) }}" class="rounded-lg px-3 py-2.5 font-medium text-slate-700 hover:bg-brand-50">{{ $item['label'] }}</a>
                    @foreach ($item['children'] ?? [] as $child)
                        <a href="{{ $child['url'] }}" class="ml-4 rounded-lg border-l-2 border-brand-100 px-3 py-2 text-sm text-slate-600 hover:bg-brand-50">{{ $child['label'] }}</a>
                    @endforeach
                @endforeach
                @auth
                    <a href="{{ route('dashboard') }}" class="rounded-lg px-3 py-2.5 font-medium text-slate-700 hover:bg-brand-50">My account</a>
                @endauth
                <a href="{{ route('appointments.create') }}" class="btn-primary mt-2">Book appointment</a>
            </div>
        </nav>
    </header>

    <main id="main" class="flex-1">
        @yield('content')
    </main>

    <footer class="mt-24 bg-brand-950 text-brand-100">
        <div class="container-site grid gap-12 py-16 md:grid-cols-2 lg:grid-cols-4">
            <div class="lg:col-span-1">
                <x-logo light />
                @if (filled($site['footer_blurb'] ?? null))
                    <p class="mt-5 max-w-xs text-sm leading-relaxed text-brand-200/80">{{ $site['footer_blurb'] }}</p>
                @endif
                @php
                    $socialLabels = ['facebook' => 'Facebook', 'instagram' => 'Instagram', 'x' => 'X', 'linkedin' => 'LinkedIn', 'tiktok' => 'TikTok', 'youtube' => 'YouTube'];
                    $socials = collect($site['social'] ?? [])->filter();
                @endphp
                @if ($socials->isNotEmpty())
                    <div class="mt-6 flex flex-wrap gap-2">
                        @foreach ($socials as $network => $url)
                            <a href="{{ $url }}" target="_blank" rel="noopener" class="rounded-full border border-white/15 px-3 py-1.5 text-xs font-medium text-brand-100 transition hover:border-white/40 hover:bg-white/10 hover:text-white">{{ $socialLabels[$network] ?? ucfirst($network) }}</a>
                        @endforeach
                    </div>
                @endif
            </div>

            <div>
                <h2 class="font-sans text-sm font-semibold uppercase tracking-wider text-white">Services</h2>
                <ul class="mt-4 space-y-2.5 text-sm">
                    @foreach (\App\Models\Service::active()->ordered()->limit(6)->get(['name', 'slug']) as $footerService)
                        <li><a href="{{ route('services.show', $footerService) }}" class="hover:text-white">{{ $footerService->name }}</a></li>
                    @endforeach
                </ul>
            </div>

            <div>
                <h2 class="font-sans text-sm font-semibold uppercase tracking-wider text-white">Contact</h2>
                <ul class="mt-4 space-y-3 text-sm">
                    <li class="flex gap-2.5"><x-icon name="phone" class="mt-0.5 size-4 shrink-0 text-brand-300" /><a href="tel:{{ preg_replace('/\s+/', '', $site['contact']['phone']) }}" class="hover:text-white">{{ $site['contact']['phone'] }}</a></li>
                    <li class="flex gap-2.5"><x-icon name="mail" class="mt-0.5 size-4 shrink-0 text-brand-300" /><a href="mailto:{{ $site['contact']['email'] }}" class="hover:text-white">{{ $site['contact']['email'] }}</a></li>
                    <li class="flex gap-2.5"><x-icon name="map-pin" class="mt-0.5 size-4 shrink-0 text-brand-300" />{{ $site['contact']['address'] }}</li>
                    <li class="flex gap-2.5"><x-icon name="clock" class="mt-0.5 size-4 shrink-0 text-brand-300" />{{ $site['contact']['hours'] }}</li>
                </ul>
            </div>

            <div>
                <h2 class="font-sans text-sm font-semibold uppercase tracking-wider text-white">Urgent help</h2>
                <ul class="mt-4 space-y-3 text-sm">
                    @foreach ($site['crisis_lines'] as $line)
                        <li>
                            <a href="tel:{{ $line['tel'] }}" class="font-semibold text-white hover:underline">{{ $line['number'] }}</a>
                            <span class="block text-brand-200/70">{{ $line['name'] }} · {{ $line['note'] }}</span>
                        </li>
                    @endforeach
                </ul>
            </div>
        </div>

        <div class="border-t border-white/10">
            <div class="container-site flex flex-col gap-3 py-6 text-xs text-brand-200/70 sm:flex-row sm:items-center sm:justify-between">
                <p>&copy; {{ date('Y') }} {{ $site['name'] }}. All rights reserved.</p>
                <p class="flex flex-wrap gap-x-5 gap-y-2">
                    <a href="{{ route('about') }}#privacy" class="hover:text-white">Privacy &amp; confidentiality</a>
                    <a href="{{ route('team.index') }}" class="hover:text-white">Our team</a>
                    @if ($site['registration']['doctors_open'])
                        <a href="{{ route('register.doctor') }}" class="hover:text-white">Clinician sign-up</a>
                    @endif
                    @if (config('psychoafia.pharmacies.enabled') && config('psychoafia.pharmacies.applications_open'))
                        <a href="{{ route('pharmacies.apply') }}" class="hover:text-white">Partner pharmacies</a>
                    @endif
                    @if (config('psychoafia.donations.enabled', true))
                        <a href="{{ route('donate.index') }}" class="inline-flex items-center gap-1 font-semibold text-white hover:underline"><x-icon name="heart" class="size-3.5" /> Donate</a>
                    @endif
                    <a href="{{ route('feedback.create') }}" class="hover:text-white">Suggestions &amp; complaints</a>
                    <a href="{{ route('login') }}" class="hover:text-white">Log in</a>
                </p>
            </div>
        </div>
    </footer>

    {{-- Mobile: sticky booking bar so the main action is always one tap away --}}
    @unless (request()->routeIs('appointments.*', 'login', 'register*', 'password.*'))
        <div class="fixed inset-x-0 bottom-0 z-30 border-t border-slate-200 bg-white/95 p-3 backdrop-blur sm:hidden">
            <div class="flex gap-2">
                <a href="tel:{{ preg_replace('/\s+/', '', $site['contact']['phone']) }}" class="btn-secondary flex-1"><x-icon name="phone" class="size-4" /> Call</a>
                <a href="{{ route('appointments.create') }}" class="btn-primary flex-[2]">Book appointment</a>
            </div>
        </div>
        <div class="h-20 sm:hidden"></div>
    @endunless

    {{-- Floating WhatsApp button --}}
    @if ($site['contact']['whatsapp'])
        <a href="https://wa.me/{{ $site['contact']['whatsapp'] }}" target="_blank" rel="noopener"
           class="fixed bottom-24 right-4 z-40 sm:bottom-5 sm:right-5 grid size-14 place-items-center rounded-full bg-[#25D366] text-white shadow-lg shadow-black/20 transition hover:scale-105"
           aria-label="Chat with us on WhatsApp">
            <svg viewBox="0 0 24 24" class="size-7" fill="currentColor" aria-hidden="true"><path d="M17.47 14.38c-.3-.15-1.76-.87-2.03-.97-.27-.1-.47-.15-.67.15-.2.3-.77.97-.94 1.17-.17.2-.35.22-.64.07-.3-.15-1.26-.46-2.39-1.47-.88-.79-1.48-1.76-1.65-2.06-.17-.3-.02-.46.13-.6.13-.13.3-.35.45-.52.15-.17.2-.3.3-.5.1-.2.05-.37-.03-.52-.07-.15-.67-1.6-.92-2.2-.24-.58-.49-.5-.67-.5h-.57c-.2 0-.52.07-.79.37-.27.3-1.04 1.02-1.04 2.48 0 1.46 1.07 2.88 1.21 3.08.15.2 2.1 3.2 5.08 4.49.71.31 1.26.49 1.7.63.71.23 1.36.19 1.87.12.57-.09 1.76-.72 2.01-1.41.25-.7.25-1.29.17-1.41-.07-.13-.27-.2-.57-.35M12.05 21.79h-.01a9.87 9.87 0 0 1-5.03-1.38l-.36-.21-3.74.98 1-3.65-.24-.37a9.86 9.86 0 0 1-1.51-5.26c0-5.45 4.44-9.88 9.89-9.88 2.64 0 5.12 1.03 6.99 2.9a9.82 9.82 0 0 1 2.89 6.99c0 5.45-4.43 9.88-9.88 9.88m8.41-18.3A11.82 11.82 0 0 0 12.05 0C5.5 0 .16 5.34.16 11.89c0 2.1.55 4.14 1.59 5.95L.06 24l6.31-1.65a11.88 11.88 0 0 0 5.68 1.45h.01c6.55 0 11.89-5.34 11.89-11.89 0-3.18-1.24-6.16-3.49-8.41"/></svg>
        </a>
    @endif
    {{-- Public pages show their own success messages and form errors inline; toasts only for errors/warnings. --}}
    @include('partials.toast', ['onlyAlerts' => true])
</body>
</html>
