<?php

namespace App\Services;

use App\Models\Appointment;
use App\Models\User;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Support\Carbon;
use Illuminate\Support\Collection;

/**
 * Outpatient queue (virtual and physical) for each clinician, like the queue in a physical clinic:
 * patients check in, the doctor calls the next one, and a called telepsychiatry patient joins Zoom.
 *
 * Order: referred-in patients first (queue_boost), then triage category, then Express, then check-in time, then booked time.
 */
class ClinicQueue
{
    /** Today's (or a day's) appointments for a clinician that are still to be seen. */
    public static function query(int $doctorId, ?Carbon $day = null): Builder
    {
        $day ??= today();

        return Appointment::submitted()
            ->with(['service', 'latestTriage', 'patient.patientProfile'])
            ->where('doctor_id', $doctorId)
            ->where('status', 'confirmed')
            ->where(fn ($q) => $q->whereDate('confirmed_for', $day)
                ->orWhere(fn ($w) => $w->whereNull('confirmed_for')->whereDate('preferred_date', $day)));
    }

    public static function order(Builder $q): Builder
    {
        return $q->orderByDesc('queue_boost')
            ->orderByRaw('COALESCE(triage_level, 4) ASC')
            ->orderByDesc('is_express')
            ->orderByRaw('checked_in_at IS NULL, checked_in_at ASC')
            ->orderByRaw('confirmed_for IS NULL, confirmed_for ASC')
            ->orderBy('id');
    }

    /** ['current' => ?Appointment (called, not finished), 'waiting' => Collection (ordered), 'done' => Collection] */
    public static function board(int $doctorId, ?Carbon $day = null): array
    {
        $all = self::order(self::query($doctorId, $day))->get();
        $current = $all->whereNotNull('called_at')->sortByDesc('called_at')->first();

        $done = Appointment::submitted()->with('service')
            ->where('doctor_id', $doctorId)->where('status', 'completed')
            ->whereDate('completed_at', $day ?? today())->latest('completed_at')->get();

        return [
            'current' => $current,
            'called' => $all->whereNotNull('called_at')->reject(fn ($a) => $a->is($current))->values(),
            'waiting' => $all->whereNull('called_at')->values(),
            'done' => $done,
        ];
    }

    /** Position among patients waiting for the same clinician (1 = next). Null if called / not in a queue. */
    public static function position(Appointment $a): ?int
    {
        if (! $a->doctor_id || $a->status !== 'confirmed' || $a->called_at) {
            return null;
        }
        $day = ($a->confirmed_for ?? $a->preferred_date)?->copy();
        if (! $day || ! $day->isSameDay(today())) {
            return null;
        }
        $ids = self::order(self::query($a->doctor_id))->whereNull('called_at')->pluck('id');
        $pos = $ids->search($a->id);

        return $pos === false ? null : $pos + 1;
    }

    /** Patients ahead (incl. the one being seen) × average consultation. */
    public static function estimatedWait(Appointment $a): ?int
    {
        $pos = self::position($a);
        if ($pos === null) {
            return null;
        }
        $inSession = Appointment::where('doctor_id', $a->doctor_id)->where('status', 'confirmed')
            ->whereNotNull('called_at')->whereDate('called_at', today())->exists() ? 1 : 0;

        return ($pos - 1 + $inSession) * max(5, (int) config('psychoafia.queue.avg_consult_minutes', 20));
    }

    /** Can the patient check in now? (on the day, from N minutes before the booked time) */
    public static function canCheckIn(Appointment $a): bool
    {
        if ($a->status !== 'confirmed' || $a->checked_in_at) {
            return false;
        }
        $at = $a->bookedAt();

        return $at && $at->isSameDay(today()) && now()->gte($at->copy()->subMinutes((int) config('psychoafia.queue.checkin_opens_minutes', 60)));
    }

    public static function checkIn(Appointment $a): void
    {
        if (! $a->checked_in_at) {
            $a->forceFill(['checked_in_at' => now()])->save();
        }
    }

    /** Call a patient: they are told to join (Zoom link) or come to the consultation room. */
    public static function call(Appointment $a, User $by): string
    {
        // A telepsychiatry patient without a meeting link yet: try to create one now.
        if ($a->isRemote() && ! $a->hasMeeting()) {
            rescue(fn () => VideoSession::recreate($a), null, true);
            $a->refresh();
        }

        $a->forceFill([
            'called_at' => now(),
            'call_count' => $a->call_count + 1,
            'checked_in_at' => $a->checked_in_at ?? now(),
            'queue_boost' => false,
        ])->save();

        $sent = Notifier::queueCall($a, $by);

        return $a->full_name.' has been called'.($sent ? ' and notified' : '').'.'
            .($a->isRemote() && ! $a->hasMeeting() ? ' No video link yet – add one on the appointment.' : '');
    }

    /** Mark the current patient seen (completed) – counts as "seen" in the workload. */
    public static function finish(Appointment $a, User $by): void
    {
        if ($a->status === 'completed') {
            return;
        }
        $a->forceFill([
            'status' => 'completed',
            'completed_at' => now(),
            'seen_by' => $by->id,
        ])->save();
    }

    /** Back of the queue (patient didn't join / stepped away). */
    public static function requeue(Appointment $a): void
    {
        $a->forceFill(['called_at' => null, 'checked_in_at' => now(), 'queue_boost' => false])->save();
    }

    public static function next(int $doctorId): ?Appointment
    {
        return self::order(self::query($doctorId))->whereNull('called_at')->first();
    }

    /** Compact status for the waiting room (polled by the browser). */
    public static function status(Appointment $a): array
    {
        $a->refresh();
        $called = $a->status === 'confirmed' && $a->called_at && $a->called_at->isToday();

        return [
            'state' => match (true) {
                $a->status === 'completed' => 'done',
                $a->status !== 'confirmed' => $a->status,
                $called => 'called',
                (bool) $a->checked_in_at => 'waiting',
                default => 'not_checked_in',
            },
            'position' => self::position($a),
            'wait_minutes' => self::estimatedWait($a),
            'doctor' => $a->doctor?->display_name,
            'join_url' => $called && $a->isRemote() ? $a->meeting_join_url : null,
            'password' => $called && $a->isRemote() ? $a->meeting_password : null,
            'called_at' => $a->called_at?->format('g:i a'),
            'can_check_in' => self::canCheckIn($a),
            'remote' => $a->isRemote(),
        ];
    }
}
