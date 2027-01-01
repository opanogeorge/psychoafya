<?php

namespace App\Services;

use App\Models\Appointment;
use App\Models\ClinicClosure;
use App\Models\ClinicSession;
use Illuminate\Support\Carbon;
use Illuminate\Support\Collection;

/**
 * Clinic days, sessions and booking limits (Admin → Clinic schedule).
 */
class ClinicSchedule
{
    private static ?Collection $sessions = null;

    /** Active sessions, cached for the request. */
    public static function sessions(): Collection
    {
        return self::$sessions ??= rescue(fn () => ClinicSession::active()->ordered()->with(['services:id,name', 'doctors:id,name', 'doctors.doctorProfile:id,user_id,title'])->get(), collect(), false);
    }

    public static function flush(): void
    {
        self::$sessions = null;
    }

    /** All session keys that can be stored on a booking. */
    public static function keys(): array
    {
        return self::sessions()->pluck('key')->all();
    }

    public static function find(?string $key): ?ClinicSession
    {
        return self::sessions()->firstWhere('key', $key)
            ?? ($key ? rescue(fn () => ClinicSession::where('key', $key)->first(), null, false) : null);
    }

    /** Label for a stored preferred_time (works for old bookings too). */
    public static function label(?string $key): string
    {
        return self::find($key)?->label
            ?? (config('psychoafia.preferred_times')[$key] ?? ucfirst((string) $key));
    }

    public static function shortLabel(?string $key): string
    {
        return self::find($key)?->name ?? \Illuminate\Support\Str::before(self::label($key), ' (');
    }

    public static function openDays(): array
    {
        return array_map('intval', (array) config('psychoafia.schedule.days', [1, 2, 3, 4, 5]));
    }

    public static function dailyCapacity(): ?int
    {
        $cap = config('psychoafia.schedule.daily_capacity');

        return $cap === null || $cap === '' || (int) $cap <= 0 ? null : (int) $cap;
    }

    public static function allowsOverbooking(): bool
    {
        return (bool) config('psychoafia.schedule.allow_overbooking');
    }

    /** If exactly one clinician works in this session (and offers the service), return them for auto-assignment. */
    public static function soleDoctor(string $date, string $sessionKey, ?int $serviceId): ?int
    {
        $session = self::sessions()->firstWhere('key', $sessionKey);
        $doctors = $session?->doctors ?? collect();

        if ($serviceId && $doctors->count() > 1) {
            $offering = \App\Models\User::whereIn('id', $doctors->pluck('id'))
                ->whereHas('services', fn ($q) => $q->whereKey($serviceId))->pluck('id');
            $doctors = $doctors->whereIn('id', $offering);
        }

        if ($doctors->count() === 1 && config('psychoafia.licenses.enabled')) {
            // Never auto-assign a clinician whose licence has lapsed.
            $doctors = $doctors->whereIn('id', \App\Models\User::whereIn('id', $doctors->pluck('id'))->licensed()->pluck('id'));
        }

        return $doctors->count() === 1 ? (int) $doctors->first()->id : null;
    }

    /** Sessions running on a date for a visit type. */
    public static function sessionsFor(Carbon $date, ?string $mode = null, ?int $serviceId = null, ?int $doctorId = null): Collection
    {
        if (! in_array($date->dayOfWeekIso, self::openDays(), true)) {
            return collect();
        }

        return self::sessions()
            ->filter(fn (ClinicSession $s) => $s->runsOn($date->dayOfWeekIso) && $s->allowsMode($mode)
                && $s->offersService($serviceId) && $s->hasDoctor($doctorId))
            ->values();
    }

    /**
     * Bookings that use up places: requests sent to the clinic, plus unpaid ones still within the hold time.
     * @return array<string, array<string,int>> date => [session key => count, '_total' => count]
     */
    public static function counts(Carbon $from, Carbon $to, ?int $ignoreId = null): array
    {
        $hold = (int) config('psychoafia.schedule.hold_minutes', 30);

        $rows = Appointment::query()
            ->selectRaw('preferred_date, preferred_time, COUNT(*) as total')
            ->whereBetween('preferred_date', [$from->toDateString(), $to->toDateString()])
            ->whereIn('status', ['pending', 'confirmed'])
            ->where(fn ($q) => $q->whereNotNull('finalized_at')->orWhere('created_at', '>=', now()->subMinutes($hold)))
            ->when($ignoreId, fn ($q) => $q->whereKeyNot($ignoreId))
            ->groupBy('preferred_date', 'preferred_time')
            ->get();

        $counts = [];
        foreach ($rows as $row) {
            $date = Carbon::parse($row->preferred_date)->toDateString();
            $counts[$date][$row->preferred_time] = (int) $row->total;
            $counts[$date]['_total'] = ($counts[$date]['_total'] ?? 0) + (int) $row->total;
        }

        return $counts;
    }

    /**
     * Availability for every day in a range, for the booking calendar.
     * Sessions carry their mode so the calendar can filter for in person / video.
     */
    public static function availability(Carbon $from, Carbon $to): array
    {
        $closures = ClinicClosure::whereBetween('date', [$from->toDateString(), $to->toDateString()])
            ->get()->keyBy(fn ($c) => $c->date->toDateString());
        $counts = self::counts($from, $to);
        $dailyCap = self::dailyCapacity();
        $overbook = self::allowsOverbooking();
        $earliest = now()->addHours((int) config('psychoafia.schedule.min_notice_hours', 0));
        $earliestExpress = now()->addHours((int) config('psychoafia.express.min_notice_hours', 0));

        $days = [];
        for ($date = $from->copy()->startOfDay(); $date->lte($to); $date->addDay()) {
            $key = $date->toDateString();
            $dayCounts = $counts[$key] ?? [];
            $dayTotal = $dayCounts['_total'] ?? 0;
            $dayFull = $dailyCap !== null && $dayTotal >= $dailyCap;

            if ($closure = $closures->get($key)) {
                $days[$key] = ['open' => false, 'reason' => $closure->reason ?: 'Closed', 'sessions' => []];
                continue;
            }

            $sessions = self::sessionsFor($date);
            if ($sessions->isEmpty()) {
                $days[$key] = ['open' => false, 'reason' => 'Closed', 'sessions' => []];
                continue;
            }

            $days[$key] = [
                'open' => true,
                'dayFull' => $dayFull,
                'dayLeft' => $dailyCap === null ? null : max(0, $dailyCap - $dayTotal),
                'sessions' => $sessions->map(function (ClinicSession $s) use ($date, $dayCounts, $dayFull, $earliest, $earliestExpress) {
                    $booked = $dayCounts[$s->key] ?? 0;
                    $left = $s->capacity === null ? null : max(0, $s->capacity - $booked);
                    $latest = self::latestStart($date, $s);

                    return [
                        'key' => $s->key,
                        'name' => $s->name,
                        'hours' => $s->hours,
                        'start' => substr((string) $s->start_time, 0, 5),
                        'end' => substr((string) $s->end_time, 0, 5),
                        'mode' => $s->mode,
                        'services' => $s->services->pluck('id')->all(),   // empty = all services
                        'doctors' => $s->doctors->pluck('id')->all(),     // empty = any clinician
                        'doctorNames' => $s->doctors->map(fn ($d) => $d->display_name)->all(),
                        'left' => $left,
                        'full' => $dayFull || ($left !== null && $left <= 0),
                        // Bookable while there's still time left in the session after the notice period.
                        'past' => $latest->lt($earliest),
                        'pastExpress' => $latest->lt($earliestExpress),
                    ];
                })->values()->all(),
            ];
        }

        $expressBypass = config('psychoafia.express.enabled') && config('psychoafia.express.bypass_capacity');
        foreach ($days as &$day) {
            $day['overbooking'] = $overbook;
            $day['expressBypass'] = (bool) $expressBypass;
        }

        return $days;
    }

    /**
     * The last moment a visit can still start in this session: the end time minus one slot
     * (so a 6pm–11pm session can be booked until about 10:30pm, not only before 6pm).
     */
    public static function latestStart(\Carbon\CarbonInterface $date, $session): Carbon
    {
        $start = Carbon::parse($date->toDateString().' '.$session->start_time);
        if (blank($session->end_time)) {
            return $start;
        }
        $end = Carbon::parse($date->toDateString().' '.$session->end_time);
        if ($end->lte($start)) {
            return $start; // unusual (overnight) sessions: keep the old rule
        }
        $slot = max(15, (int) config('psychoafia.schedule.slot_minutes', 30));
        $latest = $end->copy()->subMinutes($slot);

        return $latest->lt($start) ? $start : $latest;
    }

    /**
     * Server-side check before saving a booking.
     * @return array{ok: bool, message: ?string, overbooked: bool}
     */
    public static function check(string $date, ?string $sessionKey, ?string $mode, ?int $ignoreId = null, ?int $serviceId = null, ?int $doctorId = null, bool $express = false): array
    {
        $day = Carbon::parse($date)->startOfDay();
        $fail = fn (string $m) => ['ok' => false, 'message' => $m, 'overbooked' => false];

        if ($closure = ClinicClosure::whereDate('date', $day)->first()) {
            return $fail('The clinic is closed on '.$day->format('l j F').($closure->reason ? " ({$closure->reason})" : '').'. Please choose another day.');
        }

        $sessions = self::sessionsFor($day, $mode);
        if ($sessions->isEmpty()) {
            return $fail('We don’t have '.($mode === 'telepsychiatry' ? 'video ' : '').'appointments on '.$day->format('l').'s. Please choose another day.');
        }

        $session = $sessions->firstWhere('key', $sessionKey);
        if (! $session) {
            return $fail('That session isn’t available on '.$day->format('l j F').'. Please choose one of the times shown.');
        }

        if (! $session->hasDoctor($doctorId)) {
            $doctor = \App\Models\User::with('doctorProfile')->find($doctorId);

            return $fail(($doctor?->display_name ?? 'That clinician').' doesn’t work in the '.$session->name.' session on '.$day->format('l').'s. Choose another session, or “Any available clinician”.');
        }

        // The clinician's own weekly hours and dates off.
        if ($doctorId && ($problem = DoctorAvailability::problem($doctorId, $day, $session))) {
            return $fail($problem);
        }

        if (! $session->offersService($serviceId)) {
            $service = \App\Models\Service::find($serviceId);

            return $fail(($service?->name ?? 'This service').' isn’t offered in the '.$session->name.' session. Please choose one of the sessions shown for it.');
        }

        $express = $express && config('psychoafia.express.enabled');
        $noticeHours = $express ? config('psychoafia.express.min_notice_hours', 0) : config('psychoafia.schedule.min_notice_hours', 0);
        $earliest = now()->addHours((int) $noticeHours);
        if (self::latestStart($day, $session)->lt($earliest)) {
            return $fail('That session is too soon to book online. Please choose a later time, or call us.');
        }

        $counts = self::counts($day, $day->copy(), $ignoreId)[$day->toDateString()] ?? [];
        $sessionFull = $session->capacity !== null && ($counts[$session->key] ?? 0) >= $session->capacity;
        $dailyCap = self::dailyCapacity();
        $dayFull = $dailyCap !== null && ($counts['_total'] ?? 0) >= $dailyCap;

        if ($sessionFull || $dayFull) {
            // Express (VIP) bookings get a priority place.
            if ($express && config('psychoafia.express.bypass_capacity')) {
                return ['ok' => true, 'message' => null, 'overbooked' => true];
            }

            if (self::allowsOverbooking()) {
                return ['ok' => true, 'message' => null, 'overbooked' => true];
            }

            return $fail($dayFull
                ? 'Sorry, '.$day->format('l j F').' is fully booked. Please choose another day.'
                : "Sorry, the {$session->name} session on ".$day->format('l j F').' is full. Please choose another time.');
        }

        return ['ok' => true, 'message' => null, 'overbooked' => false];
    }

    /** Minutes between the times offered when confirming an appointment. */
    public static function slotMinutes(): int
    {
        return max(5, (int) config('psychoafia.schedule.slot_minutes', 30));
    }

    /**
     * Times offered when confirming, for every weekday:
     * [isoWeekday => [['key'=>…, 'label'=>…, 'times'=>[['09:00','9:00 am'], …]], …]]
     * Each session running that day is a group; "Other times" covers the rest of the day.
     */
    public static function confirmSlots(): array
    {
        $step = self::slotMinutes();
        $fmt = fn (Carbon $t) => [$t->format('H:i'), $t->format('g:i a')];
        $map = [];

        foreach (range(1, 7) as $wd) {
            $groups = [];
            $used = [];
            foreach (self::sessions()->filter(fn (ClinicSession $s) => $s->runsOn($wd)) as $s) {
                $start = Carbon::parse('2000-01-01 '.$s->start_time);
                $end = Carbon::parse('2000-01-01 '.($s->end_time ?: $s->start_time));
                $times = [];
                for ($t = $start->copy(); $t->lte($end) && count($times) < 96; $t->addMinutes($step)) {
                    if ($t->eq($end) && $end->gt($start)) {
                        break; // don't offer the closing minute
                    }
                    $times[] = $fmt($t);
                    $used[$t->format('H:i')] = true;
                }
                $groups[] = ['key' => $s->key, 'label' => $s->label ?? $s->name, 'times' => $times];
            }

            $other = [];
            for ($t = Carbon::parse('2000-01-01 06:00'); $t->lte(Carbon::parse('2000-01-01 21:00')); $t->addMinutes($step)) {
                if (! isset($used[$t->format('H:i')])) {
                    $other[] = $fmt($t);
                }
            }
            $groups[] = ['key' => '_other', 'label' => 'Other times', 'times' => $other];
            $map[$wd] = $groups;
        }

        return $map;
    }

    /** Suggested confirm date & time for a booking: what the patient chose (session start). */
    public static function suggestedConfirm(\App\Models\Appointment $a): array
    {
        if ($a->confirmed_for) {
            return [$a->confirmed_for->toDateString(), $a->confirmed_for->format('H:i')];
        }

        $session = self::find($a->preferred_time);
        $time = $session?->start_time ? Carbon::parse($session->start_time)->format('H:i') : null;

        return [$a->preferred_date?->toDateString(), $time];
    }

    /** Times the clinician already has confirmed: [date => [HH:MM, …]]. */
    public static function busyTimes(?int $doctorId, ?int $ignoreId = null): array
    {
        if (! $doctorId) {
            return [];
        }

        return \App\Models\Appointment::query()
            ->where('doctor_id', $doctorId)
            ->whereIn('status', ['confirmed', 'completed'])
            ->when($ignoreId, fn ($q) => $q->whereKeyNot($ignoreId))
            ->whereBetween('confirmed_for', [now()->startOfDay(), now()->addDays(180)])
            ->get(['confirmed_for'])
            ->pluck('confirmed_for')
            ->groupBy(fn ($dt) => $dt->toDateString())
            ->map(fn ($g) => $g->map(fn ($dt) => $dt->format('H:i'))->values())
            ->all();
    }
}
