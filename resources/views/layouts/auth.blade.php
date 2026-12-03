{{-- Full-screen sign-in layout: brand panel + form, without the website header and footer. --}}
@php
    $site = config('psychoafia');
    $pageTitle = html_entity_decode(trim($__env->yieldContent('title')), ENT_QUOTES);
    $crisis = collect($site['crisis_lines'] ?? []);
    $reminders = [
        'Asking for help is a sign of strength.',
        'Small steps every day still move you forward.',
        'You don’t have to carry everything alone.',
        'Rest is part of recovery, not a pause from it.',
        'Your feelings are valid, and support is here.',
        'Progress isn’t always visible – keep going.',
        'Be as kind to yourself as you are to others.',
    ];
    $reminder = $reminders[now()->dayOfYear % count($reminders)];
@endphp
<!DOCTYPE html>
<html lang="{{ str_replace('_', '-', app()->getLocale()) }}" class="h-full">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <meta name="robots" content="noindex">
    <meta name="theme-color" content="#1f4d47">
    <title>{{ $pageTitle ? $pageTitle.' — ' : '' }}{{ $site['name'] }}</title>
    @if (! empty($site['branding']['favicon']))
        <link rel="icon" href="{{ \Illuminate\Support\Facades\Storage::disk('public')->url($site['branding']['favicon']) }}">
    @endif
    <link rel="preconnect" href="https://fonts.bunny.net">
    <link href="https://fonts.bunny.net/css?family=fraunces:400,500,600|inter:400,500,600" rel="stylesheet">
    @vite(['resources/css/app.css', 'resources/js/app.js'])
</head>
<body class="h-full bg-sand-50 text-slate-800 antialiased">
    <div class="flex min-h-full">
        {{-- Brand panel (desktop) --}}
        <aside class="relative hidden w-[44%] max-w-2xl shrink-0 flex-col overflow-hidden bg-brand-900 px-12 py-10 text-white lg:flex xl:px-16">
            <div class="pointer-events-none absolute -right-32 -top-32 size-[28rem] rounded-full bg-brand-700/40 blur-3xl"></div>
            <div class="pointer-events-none absolute -bottom-40 -left-24 size-[30rem] rounded-full bg-brand-500/15 blur-3xl"></div>
            <svg class="pointer-events-none absolute inset-0 size-full opacity-[0.05]" aria-hidden="true"><defs><pattern id="auth-dots" width="22" height="22" patternUnits="userSpaceOnUse"><circle cx="2" cy="2" r="1.5" fill="white"/></pattern></defs><rect width="100%" height="100%" fill="url(#auth-dots)"/></svg>

            <a href="{{ route('home') }}" class="relative w-fit" aria-label="{{ $site['name'] }} – website"><x-logo light /></a>

            <div class="relative my-auto py-12">
                @hasSection('panel')
                    @yield('panel')
                @else
                    <h1 class="text-4xl font-medium leading-tight tracking-tight text-white xl:text-5xl">{{ $site['tagline'] ?? $site['name'] }}</h1>
                @endif

                <figure class="mt-12 max-w-md border-l-2 border-brand-400/60 pl-5">
                    <blockquote class="font-serif text-lg italic leading-relaxed text-brand-100">“{{ $reminder }}”</blockquote>
                    <figcaption class="mt-2 text-xs uppercase tracking-wider text-brand-300">Today’s gentle reminder</figcaption>
                </figure>
            </div>

            @if ($crisis->isNotEmpty())
                <div class="relative rounded-2xl bg-white/5 p-4 text-sm ring-1 ring-white/10">
                    <p class="flex items-center gap-2 font-semibold text-white"><x-icon name="alert" class="size-4 text-amber-300" /> In crisis or thinking of harming yourself?</p>
                    <p class="mt-1.5 leading-relaxed text-brand-200">
                        @foreach ($crisis as $line)
                            {{ $line['name'] }} <a href="tel:{{ $line['tel'] }}" class="font-semibold text-white underline decoration-white/30 underline-offset-2 hover:decoration-white">{{ $line['number'] }}</a>@if (! $loop->last)<span class="px-1 text-brand-400">·</span>@endif
                        @endforeach
                    </p>
                </div>
            @endif
        </aside>

        {{-- Form side --}}
        <div class="flex min-h-full flex-1 flex-col">
            <header class="flex items-center justify-between gap-4 px-6 py-5 sm:px-10">
                <a href="{{ route('home') }}" class="lg:hidden" aria-label="{{ $site['name'] }} home"><x-logo /></a>
                <a href="{{ route('home') }}" class="ml-auto inline-flex items-center gap-1.5 rounded-full px-3 py-1.5 text-sm font-medium text-slate-600 hover:bg-white hover:text-brand-800">
                    <svg class="size-4" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><path d="m12 19-7-7 7-7"/><path d="M19 12H5"/></svg>
                    Back to website
                </a>
            </header>

            <main id="main" class="flex flex-1 items-center justify-center px-5 pb-10 sm:px-10">
                <div class="w-full max-w-md rounded-3xl bg-white p-7 shadow-xl shadow-slate-900/5 ring-1 ring-slate-200/70 sm:p-10">
                    @yield('content')
                </div>
            </main>

            <footer class="px-6 pb-6 text-center text-xs text-slate-500 sm:px-10">
                @if ($crisis->isNotEmpty())
                    <p class="mb-2 lg:hidden">In a crisis call
                        @foreach ($crisis->take(2) as $line)<a href="tel:{{ $line['tel'] }}" class="font-semibold text-rose-700">{{ $line['number'] }}</a>@if (! $loop->last) or @endif @endforeach
                    </p>
                @endif
                <p>&copy; {{ date('Y') }} {{ $site['name'] }} · <a href="{{ route('contact') }}" class="hover:text-brand-700 hover:underline">Contact</a> · <a href="tel:{{ preg_replace('/[^0-9+]/', '', $site['contact']['phone'] ?? '') }}" class="hover:text-brand-700 hover:underline">{{ $site['contact']['phone'] ?? '' }}</a></p>
            </footer>
        </div>
    </div>

    @include('partials.toast', ['onlyAlerts' => true])
</body>
</html>
