@php
    $authUser = auth()->user();

    // [label, route, route params, active pattern, icon, badge]
    $groups = match ($authUser->role) {
        'admin', 'staff' => [
            'Overview' => [
                ['Dashboard', 'admin.dashboard', [], 'admin.dashboard', 'dashboard', null],
            ],
            'Front desk' => [
                ['Appointments', 'admin.appointments.index', [], 'admin.appointments.*', 'calendar', \App\Models\Appointment::submitted()->where('status', 'pending')->count() ?: null],
                ['Triage queue', 'admin.triage.index', [], 'admin.triage.*', 'stethoscope', \App\Models\Appointment::submitted()->whereNull('triage_level')->whereIn('status', ['pending', 'confirmed'])->whereDate('confirmed_for', today())->count() ?: null],
                ['Patients', 'admin.patients.index', [], 'admin.patients.*', 'heart', null],
                ['Messages', 'admin.messages.index', [], 'admin.messages.*', 'inbox', \App\Models\ContactMessage::unread()->count() ?: null],
                ['Payments', 'admin.payments.index', [], 'admin.payments.*', 'wallet', null],
            ],
            'Clinical' => [
                ['Doctors', 'admin.doctors.index', [], 'admin.doctors.*', 'users', (\App\Models\User::role('doctor')->where('status', 'pending')->count() + (config('psychoafia.licenses.enabled') ? \App\Models\User::role('doctor')->whereHas('latestLicense', fn ($q) => $q->where('status', 'unverified'))->count() : 0)) ?: null],
                ['Clinic schedule', 'admin.schedule.index', [], 'admin.schedule.*', 'calendar', null],
                ['Clinician workload', 'admin.workload.index', [], 'admin.workload.*', 'activity', null],
                ['Prescriptions', 'admin.prescriptions.index', [], 'admin.prescriptions.*', 'file-text', null],
                ['Clerking forms', 'admin.forms.index', [], 'admin.forms.*', 'clipboard-check', null],
            ],
            'Pharmacy' => [
                ['Medicine inventory', 'admin.inventory.index', [], 'admin.inventory.index|admin.inventory.create|admin.inventory.show|admin.inventory.edit', 'pill', \App\Models\Medicine::active()->whereColumn('stock_on_hand', '<=', 'reorder_level')->count() ?: null],
                ['Stock log', 'admin.inventory.logs', [], 'admin.inventory.logs', 'clipboard-check', null],
                ['Categories', 'admin.inventory.categories.index', [], 'admin.inventory.categories.*', 'layers', null],
                ['Suppliers', 'admin.inventory.suppliers.index', [], 'admin.inventory.suppliers.*', 'truck', null],
            ],
            'Website' => [
                ['Services', 'admin.services.index', [], 'admin.services.*', 'clipboard-check', null],
                ['Website content', 'admin.settings.edit', ['content'], 'admin.settings.edit:content', 'pencil', null],
                ['Contact & crisis lines', 'admin.settings.edit', ['contact'], 'admin.settings.edit:contact', 'phone', null],
            ],
            'Settings' => [
                ['General', 'admin.settings.edit', ['general'], 'admin.settings.edit:general', 'sparkles', null],
                ['Booking & accounts', 'admin.settings.edit', ['booking'], 'admin.settings.edit:booking', 'calendar', null],
                ['Payments & M-Pesa', 'admin.settings.edit', ['payments'], 'admin.settings.edit:payments', 'wallet', null],
                ['Express (VIP)', 'admin.settings.edit', ['express'], 'admin.settings.edit:express', 'zap', null],
                ['Self-assessment & AI', 'admin.settings.edit', ['screening'], 'admin.settings.edit:screening', 'activity', null],
                ['Telepsychiatry & Zoom', 'admin.settings.edit', ['telepsychiatry'], 'admin.settings.edit:telepsychiatry', 'video', null],
                ['Email', 'admin.settings.edit', ['email'], 'admin.settings.edit:email', 'mail', null],
                ['SMS', 'admin.settings.edit', ['sms'], 'admin.settings.edit:sms', 'message-circle', null],
                ['Notifications', 'admin.settings.edit', ['notifications'], 'admin.settings.edit:notifications', 'inbox', null],
                ['Notification log', 'admin.settings.logs', [], 'admin.settings.logs', 'clipboard-check', null],
            ],
            'Users & access' => [
                ['Staff users', 'admin.staff.index', [], 'admin.staff.*', 'users', null],
                ['Roles & permissions', 'admin.roles.index', [], 'admin.roles.*', 'shield-check', null],
            ],
        ],
        'doctor' => [
            'Overview' => [
                ['Dashboard', 'doctor.dashboard', [], 'doctor.dashboard', 'dashboard', null],
            ],
            'Today' => array_values(array_filter([
                config('psychoafia.queue.enabled') ? ['My queue', 'doctor.queue.index', [], 'doctor.queue.*', 'users', \App\Services\ClinicQueue::query($authUser->id)->whereNull('called_at')->count() ?: null] : null,
                ['My appointments', 'doctor.appointments.index', [], 'doctor.appointments.*|doctor.clerking.*|doctor.triage.*|doctor.records.*', 'calendar', \App\Models\Appointment::submitted()->where('doctor_id', $authUser->id)->where('status', 'pending')->count() ?: null],
            ])),
            'Clinic' => [
                ['Medicine stock', 'doctor.stock.index', [], 'doctor.stock.*', 'pill', null],
                ['Clerking forms', 'doctor.forms.index', [], 'doctor.forms.*', 'clipboard-check', null],
            ],
            'Account' => config('psychoafia.licenses.enabled') ? [
                ['Practising licence', 'doctor.license.edit', [], 'doctor.license.*', 'shield-check', in_array(\App\Services\LicenseTracker::state($authUser), ['expiring', 'expired', 'missing', 'rejected'], true) ? '!' : null],
            ] : [],
        ],
        default => [
            'Overview' => [
                ['Dashboard', 'patient.dashboard', [], 'patient.dashboard', 'dashboard', null],
            ],
            'Self-care' => array_values(array_filter([
                config('psychoafia.screening.enabled') && \App\Support\ScreeningTools::enabledIn('assessment') ? ['Self-assessment', 'patient.assessment.index', [], 'selfcare:assessment', 'sparkles', null] : null,
                config('psychoafia.screening.enabled') && \App\Support\ScreeningTools::enabledIn('screening') ? ['Screening', 'patient.screening.index', [], 'selfcare:screening', 'activity', null] : null,
            ])),
            'Appointments' => [
                ['My appointments', 'patient.appointments.index', [], 'patient.appointments.*', 'calendar', null],
                ['Book appointment', 'appointments.create', [], '__none', 'plus', null],
                ...(config('psychoafia.telepsychiatry.enabled') ? [['Request video consultation', 'appointments.create', ['mode' => 'telepsychiatry'], '__none', 'video', null]] : []),
            ],
        ],
    };

    // Hide links this user isn't allowed to open (staff roles).
    if ($authUser->canAccessAdmin()) {
        $settingsTabs = \App\Support\SettingsRegistry::tabs();
        $permissionFor = function (string $route, array $params) use ($settingsTabs) {
            return match (true) {
                $route === 'admin.dashboard' => 'dashboard.view',
                $route === 'admin.settings.edit' => $settingsTabs[$params[0] ?? 'general']['permission'] ?? 'settings.manage',
                $route === 'admin.settings.logs' => 'settings.messaging',
                $route === 'admin.services.index' => 'services.manage',
                $route === 'admin.schedule.index' => 'schedule.manage',
                $route === 'admin.workload.index' => 'doctors.view',
                $route === 'admin.triage.index' => 'appointments.triage',
                in_array($route, ['admin.inventory.categories.index', 'admin.inventory.suppliers.index'], true) => 'inventory.manage',
                $route === 'admin.prescriptions.index' => 'appointments.clinical_notes',
                $route === 'admin.forms.index' => 'appointments.view',
                in_array($route, ['admin.staff.index', 'admin.roles.index'], true) => 'users.manage',
                default => \Illuminate\Support\Str::of($route)->after('admin.')->before('.')->append('.view')->toString(),
            };
        };

        foreach ($groups as $label => $items) {
            $groups[$label] = array_values(array_filter($items, fn ($item) => $authUser->can($permissionFor($item[1], $item[2]))));
            if ($groups[$label] === []) {
                unset($groups[$label]);
            }
        }
    }
    $groups = array_filter($groups, fn ($items) => $items !== []);

    $groups['Account'] = array_merge($groups['Account'] ?? [], [['My profile', 'profile.edit', [], 'profile.*', 'pencil', null]]);
    if ($authUser->isDoctor() && $authUser->isActive() && $authUser->doctorProfile?->is_public) {
        $groups['Account'][] = ['My public profile', 'team.show', [$authUser->id], '__none', 'external', null];
    }

    // "admin.settings.edit:email" = route name + tab parameter must both match.
    // Which self-care tab the current page belongs to (forms and results pages included).
    $selfcareTab = match (true) {
        request()->routeIs('patient.assessment.index') => 'assessment',
        request()->routeIs('patient.screening.index') => 'screening',
        request()->routeIs('patient.screening.*') => \App\Support\ScreeningTools::section(
            (string) (request()->route('tool') ?? optional(request()->route('screening'))->tool ?? '')
        ),
        default => null,
    };

    $isActive = function (string $pattern) use ($selfcareTab) {
        if (str_starts_with($pattern, 'selfcare:')) {
            return $selfcareTab === substr($pattern, 9);
        }

        if (str_contains($pattern, ':')) {
            [$name, $param] = explode(':', $pattern, 2);

            return request()->routeIs($name) && (request()->route('tab') ?? 'general') === $param;
        }

        return request()->routeIs(...explode('|', $pattern));
    };

    $areaLabel = match ($authUser->role) {
        'admin' => 'Admin',
        'staff' => 'Staff · '.($authUser->accessRole?->name ?? 'No role'),
        'doctor' => 'Doctor panel',
        default => 'Patient portal',
    };
    $favicon = config('psychoafia.branding.favicon');

    // Badge colour by meaning: urgent (red), needs action (amber), info (blue).
    $badgeTone = fn (string $route) => match ($route) {
        'admin.triage.index', 'admin.inventory.index', 'doctor.license.edit' => 'bg-rose-500 text-white',
        'admin.messages.index' => 'bg-sky-400 text-sky-950',
        'doctor.queue.index' => 'bg-emerald-400 text-emerald-950',
        default => 'bg-amber-400 text-amber-950',
    };

    // Long, rarely-used groups start folded (the user's own choice is remembered in the browser).
    $foldedByDefault = ['Settings', 'Users & access', 'Website'];

    // One main action per area.
    $quickAction = match (true) {
        $authUser->isDoctor() && config('psychoafia.queue.enabled') => ['Call next patient', route('doctor.queue.index'), 'users'],
        $authUser->isPatient() => ['Book appointment', route('appointments.create'), 'plus'],
        $authUser->canAccessAdmin() && $authUser->can('appointments.triage') => ['Today’s triage queue', route('admin.triage.index'), 'stethoscope'],
        $authUser->canAccessAdmin() && $authUser->can('appointments.view') => ['Appointments', route('admin.appointments.index'), 'calendar'],
        default => null,
    };
@endphp
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <meta name="robots" content="noindex, nofollow">
    <title>@yield('title', 'Dashboard') · {{ $areaLabel }} · {{ config('psychoafia.name') }}</title>
    @if ($favicon)
        <link rel="icon" href="{{ \Illuminate\Support\Facades\Storage::disk('public')->url($favicon) }}">
    @endif
    <link rel="preconnect" href="https://fonts.bunny.net">
    <link href="https://fonts.bunny.net/css?family=fraunces:500|inter:400,500,600" rel="stylesheet">
    <script>try { if (localStorage.getItem('pa.sidebar.mini') === '1') document.documentElement.classList.add('sidebar-mini'); } catch (e) {}</script>
    @vite(['resources/css/app.css', 'resources/js/app.js'])
</head>
<body class="bg-slate-50 text-slate-700">
    {{-- Mobile backdrop --}}
    <div class="fixed inset-0 z-30 hidden bg-slate-900/40 backdrop-blur-sm lg:hidden" data-sidebar-backdrop></div>

    <div class="flex min-h-screen">
        <aside class="fixed inset-y-0 left-0 z-40 flex w-68 -translate-x-full flex-col bg-brand-950 text-brand-100 shadow-xl shadow-brand-950/20 transition-[transform,width] duration-200 lg:translate-x-0" data-sidebar>
            {{-- Brand --}}
            <div class="flex h-16 shrink-0 items-center justify-between gap-2 px-4" data-sidebar-head>
                <a href="{{ route('home') }}" title="View website" class="min-w-0" data-mini-hide><x-logo light /></a>
                <button type="button" class="hidden rounded-lg p-1.5 text-brand-300 hover:bg-white/10 hover:text-white lg:block" data-sidebar-mini aria-label="Collapse menu" title="Collapse menu ( [ )">
                    <svg class="size-5 transition-transform" data-mini-chevron viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><path d="m11 17-5-5 5-5"/><path d="m18 17-5-5 5-5"/></svg>
                </button>
                <button type="button" class="rounded-lg p-1.5 text-brand-200 hover:bg-white/10 lg:hidden" data-sidebar-close aria-label="Close menu"><x-icon name="x" /></button>
            </div>

            {{-- Area + quick action --}}
            <div class="space-y-2 px-3" data-mini-hide>
                <div class="flex items-center gap-2 rounded-lg bg-white/5 px-3 py-2 text-[11px] font-semibold uppercase tracking-wider text-brand-300">
                    <span class="size-1.5 rounded-full bg-emerald-400"></span> {{ $areaLabel }}
                </div>
                @if ($quickAction)
                    <a href="{{ $quickAction[1] }}" class="flex items-center justify-center gap-2 rounded-xl bg-brand-500 px-3 py-2.5 text-sm font-semibold text-white shadow-sm transition hover:bg-brand-400">
                        <x-icon :name="$quickAction[2]" class="size-4" /> {{ $quickAction[0] }}
                    </a>
                @endif
                {{-- Menu search --}}
                <div class="relative">
                    <x-icon name="search" class="pointer-events-none absolute left-3 top-1/2 size-4 -translate-y-1/2 text-brand-400" />
                    <input type="search" placeholder="Search menu…" autocomplete="off" aria-label="Search menu"
                           class="w-full rounded-lg border border-white/10 bg-white/5 py-2 pl-9 pr-8 text-sm text-white placeholder:text-brand-400 focus:border-brand-400 focus:bg-white/10 focus:outline-none" data-nav-search>
                    <kbd class="pointer-events-none absolute right-2 top-1/2 -translate-y-1/2 rounded border border-white/15 px-1.5 text-[10px] text-brand-400">/</kbd>
                </div>
            </div>

            {{-- Navigation --}}
            <nav class="mt-3 flex-1 space-y-1 overflow-y-auto overflow-x-hidden px-3 pb-6 [scrollbar-width:thin]" aria-label="Portal" data-nav>
                @foreach ($groups as $groupLabel => $items)
                    @php
                        $groupId = \Illuminate\Support\Str::slug($groupLabel);
                        $hasActive = collect($items)->contains(fn ($i) => $isActive($i[3]));
                        $open = $hasActive || ! in_array($groupLabel, $foldedByDefault, true);
                        $groupBadges = collect($items)->pluck(5)->filter(fn ($b) => is_numeric($b))->sum();
                        $single = count($items) === 1 && $groupLabel === 'Overview';
                    @endphp
                    <div class="py-1" data-nav-group="{{ $groupId }}" data-default-open="{{ $open ? '1' : '0' }}" @if ($hasActive) data-has-active @endif>
                        @unless ($single)
                            <button type="button" class="flex w-full items-center gap-2 rounded-md px-3 py-1.5 text-[11px] font-semibold uppercase tracking-wider text-brand-400/90 hover:text-brand-200" aria-expanded="{{ $open ? 'true' : 'false' }}" data-nav-toggle data-mini-hide>
                                <span class="flex-1 text-left">{{ $groupLabel }}</span>
                                @if ($groupBadges)
                                    <span class="rounded-full bg-white/10 px-1.5 text-[10px] text-brand-200 {{ $open ? 'hidden' : '' }}" data-group-badge>{{ $groupBadges }}</span>
                                @endif
                                <svg class="size-3.5 transition-transform {{ $open ? 'rotate-90' : '' }}" data-nav-chevron viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.5" stroke-linecap="round" stroke-linejoin="round"><path d="m9 18 6-6-6-6"/></svg>
                            </button>
                        @endunless
                        <div @class(['mt-0.5 space-y-0.5', 'hidden' => ! $open]) data-nav-items>
                            @foreach ($items as [$label, $route, $params, $pattern, $icon, $badge])
                                @php $active = $isActive($pattern); @endphp
                                <a href="{{ route($route, $params) }}"
                                   @if ($route === 'team.show') target="_blank" @endif
                                   data-nav-link data-label="{{ $label }}" data-search="{{ strtolower($label.' '.$groupLabel) }}"
                                   @class([
                                       'group relative flex items-center gap-3 rounded-lg px-3 py-2 text-sm font-medium outline-none transition focus-visible:ring-2 focus-visible:ring-brand-300',
                                       'bg-white/10 text-white shadow-inner shadow-black/10' => $active,
                                       'text-brand-200 hover:bg-white/5 hover:text-white' => ! $active,
                                   ])
                                   @if ($active) aria-current="page" @endif>
                                    @if ($active)
                                        <span class="absolute inset-y-1.5 left-0 w-1 rounded-r-full bg-brand-300"></span>
                                    @endif
                                    <span class="relative shrink-0">
                                        <x-icon :name="$icon" class="size-[18px] {{ $active ? 'text-white' : 'opacity-80 group-hover:opacity-100' }}" />
                                        @if ($badge)
                                            <span class="absolute -right-1.5 -top-1.5 hidden size-2.5 rounded-full ring-2 ring-brand-950 {{ \Illuminate\Support\Str::before($badgeTone($route), ' ') }}" data-mini-dot></span>
                                        @endif
                                    </span>
                                    <span class="flex-1 truncate" data-mini-hide>{{ $label }}</span>
                                    @if ($badge)
                                        <span class="min-w-5 rounded-full px-1.5 py-0.5 text-center text-[11px] font-semibold {{ $badgeTone($route) }}" data-mini-hide>{{ $badge }}</span>
                                    @endif
                                </a>
                            @endforeach
                        </div>
                    </div>
                @endforeach
                <p class="hidden px-3 py-6 text-center text-sm text-brand-400" data-nav-empty>No menu item matches.</p>
            </nav>

            {{-- Account --}}
            <div class="relative shrink-0 border-t border-white/10 p-3">
                <button type="button" class="flex w-full items-center gap-3 rounded-lg px-2 py-2 text-left hover:bg-white/5" data-account-toggle aria-expanded="false">
                    <x-avatar :user="$authUser" size="size-9" text="text-xs" />
                    <span class="min-w-0 flex-1" data-mini-hide>
                        <span class="block truncate text-sm font-medium text-white">{{ $authUser->display_name }}</span>
                        <span class="block truncate text-xs text-brand-300">{{ $authUser->email }}</span>
                    </span>
                    <svg class="size-4 text-brand-300" data-mini-hide viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><path d="m18 15-6-6-6 6"/></svg>
                </button>
                <div class="absolute bottom-full left-3 right-3 mb-2 hidden overflow-hidden rounded-xl border border-white/10 bg-brand-900 py-1 text-sm shadow-2xl" data-account-menu>
                    <a href="{{ route('profile.edit') }}" class="flex items-center gap-3 px-4 py-2.5 text-brand-100 hover:bg-white/10"><x-icon name="pencil" class="size-4" /> My profile</a>
                    <a href="{{ route('home') }}" target="_blank" class="flex items-center gap-3 px-4 py-2.5 text-brand-100 hover:bg-white/10"><x-icon name="external" class="size-4" /> View website</a>
                    <button type="button" class="hidden w-full items-center gap-3 px-4 py-2.5 text-left text-brand-100 hover:bg-white/10 lg:flex" data-sidebar-mini><x-icon name="layers" class="size-4" /> <span data-mini-label>Collapse menu</span></button>
                    <form method="POST" action="{{ route('logout') }}" class="border-t border-white/10">
                        @csrf
                        <button class="flex w-full items-center gap-3 px-4 py-2.5 text-left text-rose-200 hover:bg-white/10"><x-icon name="logout" class="size-4" /> Log out</button>
                    </form>
                </div>
            </div>
        </aside>
        <div class="pointer-events-none fixed z-50 hidden rounded-md bg-slate-900 px-2.5 py-1.5 text-xs font-medium text-white shadow-lg" data-nav-tooltip></div>

        <div class="flex min-w-0 flex-1 flex-col transition-[padding] duration-200 lg:pl-68" data-main>
            <header class="sticky top-0 z-20 border-b border-slate-200 bg-white/90 backdrop-blur transition-shadow" data-portal-header>
                <div class="flex min-h-16 flex-wrap items-center justify-between gap-x-4 gap-y-2 px-5 py-2.5 sm:px-8">
                    <div class="flex min-w-0 items-center gap-3">
                        <button type="button" class="-ml-2 rounded-lg p-2 text-slate-600 hover:bg-slate-100 lg:hidden" data-sidebar-open aria-label="Open menu"><x-icon name="menu" class="size-6" /></button>
                        <div class="min-w-0">
                            <h1 class="truncate font-sans text-lg font-semibold tracking-tight text-slate-900">@yield('title', 'Dashboard')</h1>
                            @hasSection('subtitle')
                                <p class="truncate text-xs text-slate-500">@yield('subtitle')</p>
                            @endif
                        </div>
                    </div>
                    <div class="-mx-1 flex max-w-full shrink-0 items-center gap-2 overflow-x-auto px-1 pb-0.5 [&>*]:shrink-0">
                        @yield('actions')
                        <a href="{{ route('home') }}" class="hidden rounded-lg p-2 text-slate-500 hover:bg-slate-100 hover:text-slate-800 sm:block" title="View website" target="_blank"><x-icon name="external" class="size-5" /></a>
                    </div>
                </div>
            </header>

            <main class="flex-1 p-4 sm:p-8">
                @if ($authUser->isDoctor() && config('psychoafia.licenses.enabled') && ! request()->routeIs('doctor.license.*') && \App\Services\LicenseTracker::state($authUser) === 'expiring')
                    @php $licDays = \App\Services\LicenseTracker::daysLeft($authUser); @endphp
                    <a href="{{ route('doctor.license.edit') }}" class="mb-6 flex items-center gap-3 rounded-2xl border border-amber-200 bg-amber-50 px-4 py-3 text-sm text-amber-900 hover:bg-amber-100">
                        <x-icon name="calendar" class="size-5 shrink-0" />
                        <span>Your practising licence expires <strong>{{ $licDays === 0 ? 'today' : 'in '.$licDays.' '.\Illuminate\Support\Str::plural('day', $licDays) }}</strong>. Upload the renewed licence to avoid being locked out →</span>
                    </a>
                @endif
                @yield('content')
            </main>
        </div>
    </div>

    @include('partials.toast')
</body>
</html>
