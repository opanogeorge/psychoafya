@php
    $authUser = auth()->user();
    // ?embed=1: the page is shown inside the consultation room – content only, no menus.
    $embed = request()->boolean('embed');

    // [label, route, route params, active pattern, icon, badge]
    $groups = match ($authUser->role) {
        'admin', 'staff' => [
            'Workspace' => [
                ['Overview', 'admin.dashboard', [], 'admin.dashboard', 'dashboard', null],
                ['Appointments', 'admin.appointments.index', [], 'admin.appointments.*|admin.triage.*', 'calendar', \App\Models\Appointment::submitted()->where('status', 'pending')->count() ?: null],
                ['Patients', 'admin.patients.index', [], 'admin.patients.*', 'users', null],
                ['Clinicians', 'admin.doctors.index', [], 'admin.doctors.*', 'stethoscope', (\App\Models\User::role('doctor')->where('status', 'pending')->count() + (config('psychoafia.licenses.enabled') ? \App\Models\User::role('doctor')->whereHas('latestLicense', fn ($q) => $q->where('status', 'unverified'))->count() : 0)) ?: null, [
                    ['Clinician workload', 'admin.workload.index', [], 'admin.workload.*', 'activity', null],
                ]],
                ['Messages', 'admin.messages.index', [], 'admin.messages.*', 'message-circle', \App\Models\ContactMessage::unread()->count() ?: null],
                ['Suggestions & complaints', 'admin.feedback.index', [], 'admin.feedback.*', 'clipboard-check', \App\Models\Feedback::where('status', 'new')->count() ?: null],
                ['Payments', 'admin.payments.index', [], 'admin.payments.*', 'wallet', null],
                ...(config('psychoafia.donations.enabled', true) ? [['Donations', 'admin.donations.index', [], 'admin.donations.*', 'heart', null]] : []),
            ],
            'Care tools' => [
                ...(config('psychoafia.telepsychiatry.enabled') ? [['Video consults', 'admin.appointments.index', ['mode' => 'telepsychiatry'], 'query:admin.appointments.index?mode=telepsychiatry', 'video', null]] : []),
                ['Clinic schedule', 'admin.schedule.index', [], 'admin.schedule.*', 'clock', null],
                ['Prescriptions', 'admin.prescriptions.index', [], 'admin.prescriptions.*', 'file-text', null],
                ['Clerking forms', 'admin.forms.index', [], 'admin.forms.*', 'clipboard-check', null],
                ['Medicine inventory', 'admin.inventory.index', [], 'admin.inventory.index|admin.inventory.create|admin.inventory.show|admin.inventory.edit', 'pill', \App\Models\Medicine::active()->whereColumn('stock_on_hand', '<=', 'reorder_level')->count() ?: null, [
                    ['Stock log', 'admin.inventory.logs', [], 'admin.inventory.logs', 'clipboard-check', null],
                    ['Categories', 'admin.inventory.categories.index', [], 'admin.inventory.categories.*', 'layers', null],
                    ['Suppliers', 'admin.inventory.suppliers.index', [], 'admin.inventory.suppliers.*', 'truck', null],
                ]],
            ],
            'Partners' => [
                ...(config('psychoafia.pharmacies.enabled') ? [['Pharmacies', 'admin.pharmacies.index', [], 'admin.pharmacies.*', 'store', \App\Models\PartnerPharmacy::where('status', 'pending')->count() ?: null]] : []),
                ...(config('psychoafia.facilities.enabled', true) ? [['Clinics & facilities', 'admin.facilities.index', [], 'admin.facilities.*', 'map-pin', \App\Models\Facility::where('status', 'pending')->count() ?: null]] : []),
            ],
            'Website' => [
                ['Services', 'admin.services.index', [], 'admin.services.*', 'clipboard-check', null],
                ['Website content', 'admin.settings.edit', ['content'], 'admin.settings.edit:content', 'pencil', null, [
                    ['Contact & crisis lines', 'admin.settings.edit', ['contact'], 'admin.settings.edit:contact', 'phone', null],
                ]],
            ],
            'Administration' => [
                ['Settings', 'admin.settings.edit', ['__first'], 'settings:', 'settings', null],
                ['Staff users', 'admin.staff.index', [], 'admin.staff.*', 'users', null],
                ['Roles & permissions', 'admin.roles.index', [], 'admin.roles.*', 'shield-check', null],
                ['Audit trail', 'admin.audit.index', [], 'admin.audit.*', 'eye', null],
            ],
        ],
        'doctor' => [
            'Workspace' => array_values(array_filter([
                ['Overview', 'doctor.dashboard', [], 'doctor.dashboard', 'dashboard', null],
                config('psychoafia.queue.enabled') ? ['My queue', 'doctor.queue.index', [], 'doctor.queue.*', 'users', \App\Services\ClinicQueue::query($authUser->id)->whereNull('called_at')->count() ?: null] : null,
                ['Appointments', 'doctor.appointments.index', [], 'doctor.appointments.*|doctor.clerking.*|doctor.triage.*|doctor.records.*', 'calendar', \App\Models\Appointment::submitted()->where('doctor_id', $authUser->id)->where('status', 'pending')->count() ?: null],
                ['My patients', 'doctor.patients.index', [], 'doctor.patients.*', 'users', null],
                ['Clinical notes', 'doctor.notes.index', [], 'doctor.notes.*', 'clipboard-check', \App\Models\ClinicalRecord::whereNull('signed_at')->whereHas('appointment', fn ($q) => $q->where('doctor_id', $authUser->id))->count() ?: null],
            ])),
            'My practice' => array_values(array_filter([
                \App\Services\DoctorStats::earningsEnabled() ? ['Earnings', 'doctor.earnings', [], 'doctor.earnings', 'wallet', null] : null,
                ['Availability', 'doctor.availability', [], 'doctor.availability*', 'calendar', null],
                config('psychoafia.licenses.enabled') ? ['Practising licence', 'doctor.license.edit', [], 'doctor.license.*', 'shield-check', in_array(\App\Services\LicenseTracker::state($authUser), ['expiring', 'expired', 'missing', 'rejected'], true) ? '!' : null] : null,
                ['Profile & fees', 'doctor.profile-fees.edit', [], 'doctor.profile-fees.*', 'user', null],
            ])),
            'Clinic' => [
                ['Medicine stock', 'doctor.stock.index', [], 'doctor.stock.*', 'pill', null],
                ['Clerking forms', 'doctor.forms.index', [], 'doctor.forms.*', 'clipboard-check', null],
            ],
        ],
        'pharmacy' => [
            'Overview' => [
                ['Dashboard', 'pharmacy.dashboard', [], 'pharmacy.dashboard', 'dashboard', null],
            ],
            'Prescriptions' => [
                ['Prescriptions', 'pharmacy.prescriptions.index', [], 'pharmacy.prescriptions.*', 'inbox', $authUser->partnerPharmacy ? (\App\Models\Prescription::where('partner_pharmacy_id', $authUser->partnerPharmacy->id)->where('status', 'valid')->where('expires_at', '>', now())->where('pharmacy_status', 'sent')->count() ?: null) : null],
            ],
            'Pharmacy' => [
                ['Pharmacy details', 'pharmacy.details.edit', [], 'pharmacy.details.*', 'store', $authUser->partnerPharmacy?->licence_expires_on?->lte(now()->addDays(30)) ? '!' : null],
            ],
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

        // "Settings" opens the first settings tab this user may edit.
        $firstTab = collect($settingsTabs)->search(fn ($t) => $authUser->can($t['permission'] ?? 'settings.manage'));

        foreach ($groups as $label => $items) {
            $kept = [];
            foreach ($items as $item) {
                if ($item[1] === 'admin.settings.edit' && ($item[2][0] ?? null) === '__first') {
                    if ($firstTab === false) continue;
                    $item[2] = [$firstTab];
                } elseif (! $authUser->can($permissionFor($item[1], $item[2]))) {
                    continue;
                }
                if (! empty($item[6])) {
                    $item[6] = array_values(array_filter($item[6], fn ($c) => $authUser->can($permissionFor($c[1], $c[2]))));
                }
                $kept[] = $item;
            }
            $groups[$label] = $kept;
            if ($groups[$label] === []) {
                unset($groups[$label]);
            }
        }
    }
    $groups = array_filter($groups, fn ($items) => $items !== []);

    // "My profile" lives in the account menu at the bottom of the sidebar.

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
        if (str_starts_with($pattern, 'query:')) { // route + query string, e.g. query:admin.appointments.index?mode=telepsychiatry
            [$name, $qs] = explode('?', substr($pattern, 6), 2);
            parse_str($qs, $want);

            return request()->routeIs($name) && collect($want)->every(fn ($v, $k) => request()->query($k) === $v);
        }
        if (str_contains($pattern, 'admin.appointments.*') && request()->routeIs('admin.appointments.index') && request()->query('mode') === 'telepsychiatry' && config('psychoafia.telepsychiatry.enabled')) {
            return false;
        }
        if ($pattern === 'settings:') { // every settings page except the website tabs
            return request()->routeIs('admin.settings.*') && ! in_array(request()->route('tab'), ['content', 'contact'], true);
        }
        if (str_starts_with($pattern, 'selfcare:')) {
            return $selfcareTab === substr($pattern, 9);
        }

        if (str_contains($pattern, ':')) {
            [$name, $param] = explode(':', $pattern, 2);

            return request()->routeIs($name) && (request()->route('tab') ?? 'general') === $param;
        }

        return request()->routeIs(...explode('|', $pattern));
    };

    // Where am I? (header breadcrumb)
    $crumb = null;
    foreach ($groups as $gl => $its) {
        foreach ($its as $it) {
            foreach (array_merge([$it], $it[6] ?? []) as $c) {
                if (! $crumb && $isActive($c[3])) {
                    $crumb = [$gl, $it[0], route($it[1], $it[2]), $c === $it ? null : $c[0]];
                }
            }
        }
    }

    $areaLabel = match ($authUser->role) {
        'admin' => 'Admin',
        'staff' => 'Staff · '.($authUser->accessRole?->name ?? 'No role'),
        'doctor' => 'Clinician portal',
        'pharmacy' => 'Partner pharmacy',
        default => 'Patient portal',
    };
    $favicon = config('psychoafia.branding.favicon');

    // Badge colour by meaning: urgent (red), needs action (amber), info (blue).
    $badgeTone = fn (string $route) => match ($route) {
        'admin.triage.index', 'admin.inventory.index', 'doctor.license.edit', 'pharmacy.details.edit' => 'bg-rose-500 text-white',
        'pharmacy.prescriptions.index' => 'bg-emerald-400 text-emerald-950',
        'admin.messages.index' => 'bg-emerald-300 text-emerald-950',
        'admin.feedback.index' => 'bg-rose-400 text-rose-950',
        'doctor.queue.index' => 'bg-emerald-400 text-emerald-950',
        default => 'bg-amber-400 text-amber-950',
    };

    // Long, rarely-used groups start folded (the user's own choice is remembered in the browser).
    $foldedByDefault = ['Administration', 'Website'];

    // Phone bottom bar: the first four everyday pages.
    $mobileTabs = collect($groups)->except(['Administration', 'Website', 'Account'])->flatten(1)
        ->filter(fn ($i) => is_array($i) && isset($i[1]) && $i[3] !== '__none')->take(4)->values()->all();
    $mobileLabel = ['Appointments' => 'Bookings', 'My appointments' => 'Bookings', 'Triage queue' => 'Triage', 'Medicine inventory' => 'Stock', 'Medicine stock' => 'Stock', 'Self-assessment' => 'Self-check', 'Partner pharmacies' => 'Pharmacies', 'Pharmacy details' => 'Details', 'My patients' => 'Patients', 'Clinical notes' => 'Notes', 'Overview' => 'Home'];

    // Admin & staff area: top bar with search, notifications and the account menu.
    $adminArea = $authUser->canAccessAdmin();
    $alerts = [];
    if ($adminArea) {
        foreach ($groups as $its) {
            foreach ($its as $it) {
                foreach (array_merge([$it], $it[6] ?? []) as $c) {
                    if ($c[5] && $c[3] !== '__none') {
                        $alerts[] = [$c[0], route($c[1], $c[2]), $c[5], $c[4], $badgeTone($c[1])];
                    }
                }
            }
        }
    }
    $roleLabel = match ($authUser->role) {
        'admin' => 'Administrator',
        'staff' => $authUser->accessRole?->name ?? 'Staff',
        'doctor' => 'Clinician',
        'pharmacy' => 'Partner pharmacy',
        default => 'Patient',
    };

    // One main action per area.
    $quickAction = match (true) {
        $authUser->isDoctor() && config('psychoafia.queue.enabled') => ['Call next patient', route('doctor.queue.index'), 'users'],
        $authUser->isPatient() => ['Book appointment', route('appointments.create'), 'plus'],
        $authUser->canAccessAdmin() && $authUser->can('appointments.view') => ['Appointments', route('admin.appointments.index'), 'calendar'],
        default => null,
    };
@endphp
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <meta name="csrf-token" content="{{ csrf_token() }}">
    <meta name="robots" content="noindex, nofollow">
    <title>@yield('title', 'Dashboard') · {{ $areaLabel }} · {{ config('psychoafia.name') }}</title>
    @if ($favicon)
        <link rel="icon" href="{{ \Illuminate\Support\Facades\Storage::disk('public')->url($favicon) }}">
    @endif
    <link rel="preconnect" href="https://fonts.bunny.net">
    <link href="https://fonts.bunny.net/css?family=figtree:400,500,600,700,800" rel="stylesheet">
    <script>try { if (localStorage.getItem('pa.sidebar.mini') === '1') document.documentElement.classList.add('sidebar-mini'); } catch (e) {}</script>
    @vite(['resources/css/app.css', 'resources/js/app.js'])
</head>
<body class="bg-slate-50 text-slate-700">
@if ($embed)
    <main class="p-4 sm:p-5" data-embedded>
        @yield('content')
    </main>
@else
    {{-- Mobile backdrop --}}
    <div class="fixed inset-0 z-30 hidden bg-slate-900/40 backdrop-blur-sm lg:hidden" data-sidebar-backdrop></div>

    <div class="flex min-h-screen">
        <aside class="fixed inset-y-0 left-0 z-40 flex w-[min(18rem,86vw)] -translate-x-full flex-col lg:w-68 {{ $adminArea ? 'bg-brand-900' : 'bg-brand-950' }} text-brand-100 shadow-xl shadow-brand-950/20 transition-[transform,width] duration-200 lg:translate-x-0" data-sidebar>
            {{-- Brand --}}
            <div @class(['flex shrink-0 items-center justify-between gap-2 px-4', 'h-16' => ! $adminArea, 'h-20 px-5' => $adminArea]) data-sidebar-head>
                <a href="{{ route('home') }}" title="View website" @class(['min-w-0', 'origin-left scale-110' => $adminArea]) data-mini-hide><x-logo light /></a>
                <button type="button" class="hidden rounded-lg p-1.5 text-brand-300 hover:bg-white/10 hover:text-white lg:block" data-sidebar-mini aria-label="Collapse menu" title="Collapse menu ( [ )">
                    <svg class="size-5 transition-transform" data-mini-chevron viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><path d="m11 17-5-5 5-5"/><path d="m18 17-5-5 5-5"/></svg>
                </button>
                <button type="button" class="rounded-lg p-1.5 text-brand-200 hover:bg-white/10 lg:hidden" data-sidebar-close aria-label="Close menu"><x-icon name="x" /></button>
            </div>

            {{-- Area + quick action (admin uses the search in the top bar instead) --}}
            @unless ($adminArea)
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
                           class="w-full rounded-lg border border-white/10 bg-white/5 py-2 pl-9 pr-12 text-sm text-white placeholder:text-brand-400 focus:border-brand-400 focus:bg-white/10 focus:outline-none" data-nav-search>
                    <kbd class="pointer-events-none absolute right-2 top-1/2 hidden -translate-y-1/2 rounded border border-white/15 px-1.5 text-[10px] text-brand-400 lg:block">Ctrl K</kbd>
                </div>
            </div>
            @endunless

            {{-- Navigation --}}
            <nav class="mt-3 flex-1 space-y-1 overflow-y-auto overflow-x-hidden px-3 pb-6 [scrollbar-width:thin]" aria-label="Portal" data-nav>
                {{-- Pinned links (filled from the browser's saved pins) --}}
                <div class="hidden py-1" data-pinned>
                    <p class="flex items-center gap-2 px-3 py-1.5 text-[11px] font-semibold uppercase tracking-wider text-amber-300/90" data-mini-hide><x-icon name="star" class="size-3" /> Pinned</p>
                    <div class="mt-0.5 space-y-0.5" data-pinned-items></div>
                </div>
                @foreach ($groups as $groupLabel => $items)
                    @php
                        $groupId = \Illuminate\Support\Str::slug($groupLabel);
                        $hasActive = collect($items)->contains(fn ($i) => $isActive($i[3]) || collect($i[6] ?? [])->contains(fn ($c) => $isActive($c[3])));
                        $open = $hasActive || ! in_array($groupLabel, $foldedByDefault, true);
                        $groupBadges = collect($items)->pluck(5)->filter(fn ($b) => is_numeric($b))->sum();
                        $single = count($items) === 1 && $groupLabel === 'Overview';
                        $groupId = $adminArea ? 'a-'.$groupId : $groupId;
                    @endphp
                    <div class="py-1" data-nav-group="{{ $groupId }}" data-default-open="{{ $open ? '1' : '0' }}" @if ($hasActive) data-has-active @endif>
                        @unless ($single)
                            <button type="button" @class(['flex w-full items-center gap-2 rounded-md px-3 font-semibold uppercase hover:text-brand-200', 'py-1.5 text-[11px] tracking-wider text-brand-400/90' => ! $adminArea, 'pb-1.5 pt-3 text-xs tracking-[0.12em] text-brand-200/60' => $adminArea]) aria-expanded="{{ $open ? 'true' : 'false' }}" data-nav-toggle data-mini-hide>
                                <span class="flex-1 text-left">{{ $groupLabel }}</span>
                                @if ($groupBadges)
                                    <span class="rounded-full bg-white/10 px-1.5 text-[10px] text-brand-200 {{ $open ? 'hidden' : '' }}" data-group-badge>{{ $groupBadges }}</span>
                                @endif
                                <svg class="size-3.5 transition-transform {{ $open ? 'rotate-90' : '' }}" data-nav-chevron viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.5" stroke-linecap="round" stroke-linejoin="round"><path d="m9 18 6-6-6-6"/></svg>
                            </button>
                        @endunless
                        <div @class(['mt-0.5 space-y-0.5', 'hidden' => ! $open]) data-nav-items>
                            @foreach ($items as $item)
                                @include('layouts.partials.nav-link', ['item' => $item, 'child' => false])
                                @if (! empty($item[6]))
                                    <div class="ml-5 space-y-0.5 border-l border-white/10 pl-2" data-mini-hide data-nav-children>
                                        @foreach ($item[6] as $sub)
                                            @include('layouts.partials.nav-link', ['item' => $sub, 'child' => true])
                                        @endforeach
                                    </div>
                                @endif
                            @endforeach
                        </div>
                    </div>
                @endforeach
                <p class="hidden px-3 py-6 text-center text-sm text-brand-400" data-nav-empty>No menu item matches.</p>
            </nav>

            {{-- Account (admin: in the top bar) --}}
            @unless ($adminArea)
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
                    @if ($authUser->isDoctor() && $authUser->isActive() && $authUser->doctorProfile?->is_public)
                        <a href="{{ route('team.show', $authUser) }}" target="_blank" class="flex items-center gap-3 px-4 py-2.5 text-brand-100 hover:bg-white/10"><x-icon name="users" class="size-4" /> My public profile</a>
                    @endif
                    <a href="{{ route('home') }}" target="_blank" class="flex items-center gap-3 px-4 py-2.5 text-brand-100 hover:bg-white/10"><x-icon name="external" class="size-4" /> View website</a>
                    <button type="button" class="hidden w-full items-center gap-3 px-4 py-2.5 text-left text-brand-100 hover:bg-white/10 lg:flex" data-sidebar-mini><x-icon name="layers" class="size-4" /> <span data-mini-label>Collapse menu</span></button>
                    <form method="POST" action="{{ route('logout') }}" class="border-t border-white/10">
                        @csrf
                        <button class="flex w-full items-center gap-3 px-4 py-2.5 text-left text-rose-200 hover:bg-white/10"><x-icon name="logout" class="size-4" /> Log out</button>
                    </form>
                </div>
            </div>
            @endunless
        </aside>
        <div class="pointer-events-none fixed z-50 hidden rounded-md bg-slate-900 px-2.5 py-1.5 text-xs font-medium text-white shadow-lg" data-nav-tooltip></div>

        <div class="flex min-w-0 flex-1 flex-col transition-[padding] duration-200 lg:pl-68" data-main>
            @if ($adminArea)
                <header class="sticky top-0 z-20 border-b border-slate-200 bg-white/90 backdrop-blur transition-shadow" data-portal-header>
                    <div class="flex h-[4.5rem] items-center gap-3 px-4 sm:px-8">
                        <button type="button" class="-ml-1 rounded-lg p-2 text-slate-600 hover:bg-slate-100 lg:hidden" data-sidebar-open aria-label="Open menu"><x-icon name="menu" class="size-6" /></button>
                        <form method="GET" action="{{ route('admin.search') }}" class="relative min-w-0 flex-1 sm:max-w-xl" role="search">
                            <x-icon name="search" class="pointer-events-none absolute left-4 top-1/2 size-5 -translate-y-1/2 text-slate-400" />
                            <input type="search" name="q" value="{{ request()->routeIs('admin.search') ? request('q') : '' }}" placeholder="Search patients, appointments…" autocomplete="off" aria-label="Search patients and appointments"
                                   class="h-12 w-full rounded-xl border border-slate-200 bg-white pl-12 pr-16 text-[15px] text-slate-800 placeholder:text-slate-400 focus:border-brand-400 focus:outline-none focus:ring-4 focus:ring-brand-100" data-top-search>
                            <kbd class="pointer-events-none absolute right-3 top-1/2 hidden -translate-y-1/2 rounded-md border border-slate-200 bg-slate-50 px-1.5 py-0.5 text-[11px] font-medium text-slate-500 sm:block">Ctrl K</kbd>
                        </form>

                        <div class="ml-auto flex items-center gap-1 sm:gap-2">
                            <a href="{{ route('home') }}" class="hidden rounded-xl p-2.5 text-slate-500 hover:bg-slate-100 hover:text-slate-800 md:block" title="View website" target="_blank"><x-icon name="external" class="size-5" /></a>

                            {{-- Notifications: everything that has a badge in the menu --}}
                            <div class="relative">
                                <button type="button" class="relative rounded-xl p-2.5 text-slate-600 hover:bg-slate-100 hover:text-slate-900" data-menu-toggle="alerts" aria-expanded="false" aria-label="Notifications">
                                    <x-icon name="bell" class="size-[22px]" />
                                    @if ($alerts)<span class="absolute right-2 top-2 size-2.5 rounded-full bg-rose-500 ring-2 ring-white"></span>@endif
                                </button>
                                <div class="absolute right-0 top-full mt-2 hidden w-80 overflow-hidden rounded-2xl border border-slate-200 bg-white shadow-xl shadow-slate-900/10" data-menu="alerts">
                                    <p class="border-b border-slate-100 px-4 py-3 text-sm font-semibold text-slate-900">Needs attention</p>
                                    @forelse ($alerts as [$aLabel, $aHref, $aCount, $aIcon, $aTone])
                                        <a href="{{ $aHref }}" class="flex items-center gap-3 px-4 py-3 text-sm text-slate-700 hover:bg-slate-50">
                                            <span class="grid size-8 place-items-center rounded-lg bg-slate-100 text-slate-600"><x-icon :name="$aIcon" class="size-4" /></span>
                                            <span class="flex-1">{{ $aLabel }}</span>
                                            <span class="min-w-6 rounded-full px-2 py-0.5 text-center text-xs font-semibold {{ $aTone }}">{{ $aCount }}</span>
                                        </a>
                                    @empty
                                        <p class="px-4 py-8 text-center text-sm text-slate-500">You’re all caught up.</p>
                                    @endforelse
                                </div>
                            </div>

                            <span class="mx-1 hidden h-9 w-px bg-slate-200 sm:block"></span>

                            {{-- Account --}}
                            <div class="relative">
                                <button type="button" class="flex items-center gap-3 rounded-xl py-1.5 pl-1.5 pr-2 text-left hover:bg-slate-100" data-menu-toggle="account" aria-expanded="false">
                                    <x-avatar :user="$authUser" size="size-10" text="text-sm" />
                                    <span class="hidden min-w-0 sm:block">
                                        <span class="block max-w-[11rem] truncate text-[15px] font-semibold text-slate-900">{{ $authUser->display_name }}</span>
                                        <span class="block max-w-[11rem] truncate text-xs text-slate-500">{{ $roleLabel }}</span>
                                    </span>
                                    <x-icon name="chevron-down" class="hidden size-4 text-slate-400 sm:block" />
                                </button>
                                <div class="absolute right-0 top-full mt-2 hidden w-60 overflow-hidden rounded-2xl border border-slate-200 bg-white py-1 text-sm shadow-xl shadow-slate-900/10" data-menu="account">
                                    <p class="truncate border-b border-slate-100 px-4 py-2.5 text-xs text-slate-500">{{ $authUser->email }}</p>
                                    <a href="{{ route('profile.edit') }}" class="flex items-center gap-3 px-4 py-2.5 text-slate-700 hover:bg-slate-50"><x-icon name="user" class="size-4" /> My profile</a>
                                    <a href="{{ route('home') }}" target="_blank" class="flex items-center gap-3 px-4 py-2.5 text-slate-700 hover:bg-slate-50"><x-icon name="external" class="size-4" /> View website</a>
                                    <button type="button" class="hidden w-full items-center gap-3 px-4 py-2.5 text-left text-slate-700 hover:bg-slate-50 lg:flex" data-sidebar-mini-proxy><x-icon name="layers" class="size-4" /> Collapse / expand menu</button>
                                    <form method="POST" action="{{ route('logout') }}" class="border-t border-slate-100">
                                        @csrf
                                        <button class="flex w-full items-center gap-3 px-4 py-2.5 text-left text-rose-700 hover:bg-rose-50"><x-icon name="logout" class="size-4" /> Log out</button>
                                    </form>
                                </div>
                            </div>
                        </div>
                    </div>
                </header>
            @else
            <header class="sticky top-0 z-20 border-b border-slate-200 bg-white/90 backdrop-blur transition-shadow" data-portal-header>
                <div class="flex min-h-16 flex-wrap items-center justify-between gap-x-4 gap-y-2 px-5 py-2.5 sm:px-8">
                    <div class="flex min-w-0 items-center gap-3">
                        <button type="button" class="-ml-2 rounded-lg p-2 text-slate-600 hover:bg-slate-100 lg:hidden" data-sidebar-open aria-label="Open menu"><x-icon name="menu" class="size-6" /></button>
                        <div class="min-w-0">
                            @if ($crumb && $crumb[0] !== 'Overview')
                                <nav class="flex items-center gap-1 text-[11px] font-medium text-slate-400" aria-label="Breadcrumb">
                                    <span>{{ $crumb[0] }}</span>
                                    <x-icon name="chevron-right" class="size-3" />
                                    <a href="{{ $crumb[2] }}" class="hover:text-brand-700">{{ $crumb[1] }}</a>
                                    @if ($crumb[3])<x-icon name="chevron-right" class="size-3" /><span>{{ $crumb[3] }}</span>@endif
                                </nav>
                            @endif
                            <h1 class="truncate font-sans text-lg font-semibold tracking-tight text-slate-900">@yield('title', 'Dashboard')</h1>
                            @hasSection('subtitle')
                                <p class="truncate text-xs text-slate-500">@yield('subtitle')</p>
                            @endif
                        </div>
                    </div>
                    <div class="-mx-1 flex max-w-full shrink-0 items-center gap-2 overflow-x-auto px-1 pb-0.5 [&>*]:shrink-0">
                        @yield('actions')
                        @if ($authUser->isPatient())
                            <button type="button" class="inline-flex items-center gap-1.5 rounded-lg bg-rose-50 px-3 py-1.5 text-sm font-semibold text-rose-800 ring-1 ring-inset ring-rose-200 hover:bg-rose-100" data-urgent-open aria-haspopup="dialog"><x-icon name="phone" class="size-4" /> Urgent help</button>
                        @endif
                        <a href="{{ route('home') }}" class="hidden rounded-lg p-2 text-slate-500 hover:bg-slate-100 hover:text-slate-800 sm:block" title="View website" target="_blank"><x-icon name="external" class="size-5" /></a>
                    </div>
                </div>
            </header>
            @endif

            <main class="flex-1 p-4 pb-24 sm:p-8 lg:pb-8">
                @if ($adminArea)
                    {{-- Page heading --}}
                    <div class="mb-7 flex flex-wrap items-end justify-between gap-4">
                        <div class="min-w-0">
                            @if ($crumb && ! request()->routeIs('admin.dashboard'))
                                <nav class="mb-1 flex items-center gap-1 text-xs font-medium text-slate-400" aria-label="Breadcrumb">
                                    <span>{{ $crumb[0] }}</span>
                                    <x-icon name="chevron-right" class="size-3" />
                                    <a href="{{ $crumb[2] }}" class="hover:text-brand-700">{{ $crumb[1] }}</a>
                                    @if ($crumb[3])<x-icon name="chevron-right" class="size-3" /><span>{{ $crumb[3] }}</span>@endif
                                </nav>
                            @endif
                            <h1 class="font-sans text-2xl font-bold tracking-[-0.025em] text-slate-900 sm:text-[2rem] sm:leading-tight">@yield('title', 'Dashboard')</h1>
                            @hasSection('subtitle')
                                <p class="mt-1.5 flex items-center gap-2 text-[15px] text-slate-500">@yield('subtitle')</p>
                            @endif
                        </div>
                        <div class="flex flex-wrap items-center gap-2.5">@yield('actions')</div>
                    </div>
                @endif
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

    @if ($authUser->isPatient())
        @include('partials.urgent-help')
    @endif

    {{-- Phone: the main pages one tap away --}}
    <nav class="fixed inset-x-0 bottom-0 z-20 border-t border-slate-200 bg-white/95 pb-[env(safe-area-inset-bottom)] backdrop-blur lg:hidden" aria-label="Quick menu" data-mobile-tabs>
        <div class="mx-auto grid max-w-lg" style="grid-template-columns: repeat({{ count($mobileTabs) + 1 }}, minmax(0, 1fr))">
            @foreach ($mobileTabs as [$label, $route, $params, $pattern, $icon, $badge])
                @php $on = $isActive($pattern); @endphp
                <a href="{{ route($route, $params) }}" @class(['relative flex flex-col items-center gap-0.5 px-1 pb-2 pt-2.5 text-[11px] font-medium', 'text-brand-700' => $on, 'text-slate-500' => ! $on])>
                    @if ($on)<span class="absolute inset-x-5 top-0 h-0.5 rounded-full bg-brand-600"></span>@endif
                    <span class="relative"><x-icon :name="$icon" class="size-5" />@if ($badge)<span class="absolute -right-2 -top-1.5 min-w-4 rounded-full px-1 text-center text-[10px] font-semibold leading-4 {{ $badgeTone($route) }}">{{ $badge }}</span>@endif</span>
                    <span class="w-full truncate text-center">{{ $mobileLabel[$label] ?? $label }}</span>
                </a>
            @endforeach
            <button type="button" class="flex flex-col items-center gap-0.5 px-1 pb-2 pt-2.5 text-[11px] font-medium text-slate-500" data-sidebar-open><x-icon name="menu" class="size-5" /><span>Menu</span></button>
        </div>
    </nav>

@endif
    @include('partials.toast')
</body>
</html>
