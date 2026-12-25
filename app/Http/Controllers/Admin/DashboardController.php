<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Http\Controllers\TeamController;
use App\Models\Appointment;
use App\Models\ContactMessage;
use App\Models\PartnerPharmacy;
use App\Models\Payment;
use App\Models\Service;
use App\Models\User;
use Carbon\Carbon;
use Illuminate\Http\Request;
use Illuminate\Support\Collection;

class DashboardController extends Controller
{
    /** Chart periods offered in the "Last … days" pickers. */
    public const RANGES = [7 => 'Last 7 days', 30 => 'Last 30 days', 90 => 'Last 90 days'];

    public function index(Request $request)
    {
        \App\Services\TreatmentPlan::runDailyFallback();
        \App\Services\LicenseTracker::runDailyFallback();
        \App\Services\ReferralOffers::runFallback();
        \App\Services\Donations::runDailyFallback();

        $range = array_key_exists((int) $request->query('range'), self::RANGES) ? (int) $request->query('range') : 7;
        $mixRange = array_key_exists((int) $request->query('mix'), self::RANGES) ? (int) $request->query('mix') : 7;

        $stats = [
            'pending' => Appointment::submitted()->where('status', 'pending')->count(),
            'unread' => ContactMessage::unread()->count(),
            'express' => Appointment::submitted()->where('is_express', true)->where('status', 'pending')->count(),
            'unassigned' => Appointment::submitted()->whereNull('doctor_id')->whereIn('status', ['pending', 'confirmed'])->count(),
            'doctors' => User::role('doctor')->where('status', 'active')->count(),
        ];

        $cards = $this->cards();
        $licences = $this->licences();
        $activity = $this->activity($range);
        $mix = $this->serviceMix($mixRange);

        // Clinicians waiting for either approval: the account, and/or a licence to verify.
        $pendingDoctors = User::role('doctor')
            ->where(fn ($q) => $q->where('status', 'pending')
                ->when(config('psychoafia.licenses.enabled'), fn ($w) => $w->orWhere(fn ($x) => $x->where('status', 'active')->whereHas('latestLicense', fn ($l) => $l->where('status', 'unverified')))))
            ->with(['doctorProfile', 'latestLicense'])->latest()->get();

        $pending = Appointment::submitted()->with('service')
            ->where('status', 'pending')
            ->priorityFirst()
            ->orderBy('preferred_date')
            ->limit(6)
            ->get();

        $today = Appointment::submitted()->with(['service', 'doctor.doctorProfile'])
            ->whereIn('status', ['confirmed', 'completed'])
            ->whereDate('confirmed_for', today())
            ->orderBy('confirmed_for')
            ->limit(12)
            ->get();

        // Getting-started checklist – disappears once everything is done.
        $setup = collect([
            ['Add your clinic contact details', config('psychoafia.contact.phone') !== '+254 700 000 000', route('admin.settings.edit', 'contact')],
            ['Upload your logo', filled(config('psychoafia.branding.logo')) || file_exists(public_path('images/logo.png')), route('admin.settings.edit', 'general')],
            ['Set up email (SMTP)', (bool) config('psychoafia.email.enabled'), route('admin.settings.edit', 'email')],
            ['Set up SMS', (bool) config('psychoafia.sms.enabled'), route('admin.settings.edit', 'sms')],
            ['Add or approve a clinician', $stats['doctors'] > 0, route('admin.doctors.index')],
            ['Review your services and fees', Service::whereNotNull('fee')->exists(), route('admin.services.index')],
        ])->map(fn ($item) => ['label' => $item[0], 'done' => $item[1], 'url' => $item[2]]);

        return view('admin.dashboard', compact('stats', 'cards', 'licences', 'activity', 'mix', 'range', 'mixRange', 'pending', 'today', 'pendingDoctors', 'setup'));
    }

    /** The four headline cards, each with a 14-day sparkline. */
    private function cards(): array
    {
        $days = collect(range(13, 0))->map(fn ($i) => today()->subDays($i));
        $from = $days->first()->copy()->startOfDay();
        $byDay = fn (Collection $dates) => $days->map(fn (Carbon $d) => $dates->filter(fn ($x) => $x && $x->isSameDay($d))->count())->all();

        // Appointments seen or booked for each day.
        $visits = Appointment::submitted()->whereIn('status', ['confirmed', 'completed'])
            ->where('confirmed_for', '>=', $from)->where('confirmed_for', '<', today()->addDay())
            ->pluck('confirmed_for');
        $visitLine = $byDay($visits);
        $todayCount = end($visitLine);
        $yesterday = $visitLine[count($visitLine) - 2];

        // Running totals for patients and clinicians.
        $running = function (string $role, ?string $status = null) use ($days) {
            $q = User::role($role)->when($status, fn ($w) => $w->where('status', $status));
            $before = (clone $q)->where('created_at', '<', $days->first()->copy()->startOfDay())->count();
            $joined = (clone $q)->where('created_at', '>=', $days->first()->copy()->startOfDay())->pluck('created_at');

            return $days->map(function (Carbon $d) use (&$before, $joined) {
                return $before + $joined->filter(fn ($x) => $x->lte($d->copy()->endOfDay()))->count();
            })->all();
        };
        $weekStart = now()->startOfWeek();

        $patients = User::role('patient')->count();
        $doctors = User::role('doctor')->where('status', 'active')->count();

        // Paid revenue per day.
        $paid = Payment::where('status', 'paid')->where('paid_at', '>=', $from)->get(['amount', 'paid_at']);
        $revenueLine = $days->map(fn (Carbon $d) => (float) $paid->filter(fn ($p) => $p->paid_at->isSameDay($d))->sum('amount'))->all();
        $thisWeek = (float) Payment::where('status', 'paid')->where('paid_at', '>=', $weekStart)->sum('amount');
        $lastWeek = (float) Payment::where('status', 'paid')->whereBetween('paid_at', [$weekStart->copy()->subWeek(), $weekStart->copy()->subSecond()])->sum('amount');

        return array_values(array_filter([
            auth()->user()->can('appointments.view') ? [
                'label' => 'Appointments today', 'value' => number_format($todayCount), 'icon' => 'calendar', 'tone' => 'brand',
                'delta' => $this->change($todayCount, $yesterday), 'note' => 'vs yesterday', 'line' => $visitLine,
                'href' => route('admin.appointments.index', ['status' => 'confirmed']),
            ] : null,
            auth()->user()->can('patients.view') ? [
                'label' => 'Total patients', 'value' => number_format($patients), 'icon' => 'users', 'tone' => 'violet',
                'delta' => ['+'.User::role('patient')->where('created_at', '>=', $weekStart)->count(), 'up'], 'note' => 'this week', 'line' => $running('patient'),
                'href' => route('admin.patients.index'),
            ] : null,
            auth()->user()->can('doctors.view') ? [
                'label' => 'Active clinicians', 'value' => number_format($doctors), 'icon' => 'stethoscope', 'tone' => 'sky',
                'delta' => ['+'.User::role('doctor')->where('status', 'active')->where('created_at', '>=', $weekStart)->count(), 'up'], 'note' => 'this week', 'line' => $running('doctor', 'active'),
                'href' => route('admin.doctors.index'),
            ] : null,
            auth()->user()->can('payments.view') ? [
                'label' => 'Revenue this week', 'value' => 'KSh '.number_format($thisWeek), 'icon' => 'wallet', 'tone' => 'amber',
                'delta' => $this->change($thisWeek, $lastWeek), 'note' => 'vs last week', 'line' => $revenueLine,
                'href' => route('admin.payments.index'),
            ] : null,
        ]));
    }

    /** "+25%" / "-100%" / "0%" with a direction for the arrow colour. */
    private function change(float $now, float $before): array
    {
        if ($before == 0) {
            return $now > 0 ? ['New', 'up'] : ['0%', 'flat'];
        }
        $pct = (int) round(($now - $before) / $before * 100);

        return [($pct > 0 ? '+' : '').$pct.'%', $pct > 0 ? 'up' : ($pct < 0 ? 'down' : 'flat')];
    }

    /** Clinician and pharmacy licences that have expired or expire within the warning window. */
    private function licences(): ?array
    {
        $warn = today()->addDays((int) config('psychoafia.licenses.warn_days', 30));
        $expired = $due = 0;
        $link = null;

        if (config('psychoafia.licenses.enabled') && auth()->user()->can('doctors.view')) {
            $active = User::role('doctor')->where('status', 'active');
            $expired += (clone $active)->whereHas('doctorProfile', fn ($p) => $p->whereDate('license_expires_on', '<', today()))->count();
            $due += (clone $active)->whereHas('doctorProfile', fn ($p) => $p->whereDate('license_expires_on', '>=', today())->whereDate('license_expires_on', '<=', $warn))->count();
            $link = route('admin.doctors.index', ['license' => $expired ? 'expired' : 'expiring']);
        }
        if (config('psychoafia.pharmacies.enabled') && auth()->user()->can('pharmacies.view')) {
            $approved = PartnerPharmacy::where('status', 'approved');
            $pExpired = (clone $approved)->whereDate('licence_expires_on', '<', today())->count();
            $pDue = (clone $approved)->whereDate('licence_expires_on', '>=', today())->whereDate('licence_expires_on', '<=', $warn)->count();
            $expired += $pExpired;
            $due += $pDue;
            $link ??= route('admin.pharmacies.index');
        }

        return ($expired || $due) ? ['expired' => $expired, 'due' => $due, 'days' => (int) config('psychoafia.licenses.warn_days', 30), 'link' => $link] : null;
    }

    /** Appointments per day for the chart, split by the kind of clinician. */
    private function activity(int $range): array
    {
        $days = collect(range($range - 1, 0))->map(fn ($i) => today()->subDays($i));
        $from = $days->first()->copy()->startOfDay();

        $rows = Appointment::submitted()->with('doctor.doctorProfile')
            ->where('status', '!=', 'cancelled')
            ->where(fn ($q) => $q->where('confirmed_for', '>=', $from)->orWhere(fn ($w) => $w->whereNull('confirmed_for')->whereDate('preferred_date', '>=', $from)))
            ->get(['id', 'doctor_id', 'confirmed_for', 'preferred_date']);

        $series = [
            'psychiatrists' => ['Psychiatry', '#10a37f'],
            'psychologists' => ['Psychology', '#8b5cf6'],
            'counsellors' => ['Counselling', '#f59e0b'],
            'other' => ['Not assigned yet', '#94a3b8'],
        ];
        $counts = array_fill_keys(array_keys($series), array_fill(0, $days->count(), 0));
        $index = $days->mapWithKeys(fn (Carbon $d, $i) => [$d->toDateString() => $i]);

        foreach ($rows as $a) {
            $date = ($a->confirmed_for ?? $a->preferred_date)?->toDateString();
            if ($date === null || ! $index->has($date)) {
                continue;
            }
            $type = $a->doctor ? (TeamController::typeOf($a->doctor) ?? 'psychiatrists') : 'other';
            $counts[$type][$index[$date]]++;
        }

        // Only show lines that have something on them (but always at least one).
        $lines = collect($series)->map(fn ($s, $k) => ['label' => $s[0], 'color' => $s[1], 'values' => $counts[$k]])
            ->filter(fn ($l) => array_sum($l['values']) > 0);
        if ($lines->isEmpty()) {
            $lines = collect(['psychiatrists' => ['label' => 'Appointments', 'color' => '#10a37f', 'values' => $counts['psychiatrists']]]);
        }

        $step = $range <= 7 ? 1 : ($range <= 30 ? 5 : 15);
        $labels = $days->map(fn (Carbon $d, $i) => ($i % $step === 0 || $i === $days->count() - 1) ? ($range <= 7 ? $d->format('D') : $d->format('j M')) : null)->all();

        return ['lines' => $lines->values()->all(), 'labels' => $labels, 'total' => $rows->count()];
    }

    /** Share of appointments by service for the donut. */
    private function serviceMix(int $range): array
    {
        $from = today()->subDays($range - 1)->startOfDay();
        $rows = Appointment::submitted()->with('service:id,name')
            ->where('status', '!=', 'cancelled')
            ->where('created_at', '>=', $from)
            ->get(['id', 'service_id'])
            ->groupBy(fn ($a) => $a->service?->name ?? 'Not chosen')
            ->map->count()
            ->sortDesc();

        $colors = ['#10a37f', '#8b5cf6', '#f59e0b', '#3b82f6', '#f43f5e', '#94a3b8'];
        $top = $rows->take(5);
        if ($rows->count() > 5) {
            $top->put('Other services', $rows->slice(5)->sum());
        }
        $total = max(1, $rows->sum());

        return [
            'total' => $rows->sum(),
            'items' => $top->values()->map(fn ($n, $i) => [
                'label' => $top->keys()[$i], 'count' => $n, 'pct' => (int) round($n / $total * 100), 'color' => $colors[$i % count($colors)],
            ])->all(),
        ];
    }
}
