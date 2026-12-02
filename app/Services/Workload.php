<?php

namespace App\Services;

use App\Models\Appointment;
use App\Models\AppointmentTransfer;
use App\Models\User;
use Illuminate\Support\Carbon;
use Illuminate\Support\Collection;

/**
 * Clinician workload: patients clerked and seen, plus assignments and transfers.
 * - Clerked = clinical notes taken (or "I have clerked this patient" ticked) – counted for the clinician who clerked.
 * - Seen    = appointment marked Completed – counted for the clinician who saw the patient.
 */
class Workload
{
    /** @return Collection<int, array> one row per clinician */
    public static function report(Carbon $from, Carbon $to, ?int $doctorId = null): Collection
    {
        $range = [$from->copy()->startOfDay(), $to->copy()->endOfDay()];

        $count = fn ($query, string $column) => $query->selectRaw("{$column} as doctor, COUNT(*) as total")
            ->groupBy($column)->pluck('total', 'doctor');

        $clerked = $count(Appointment::whereBetween('clerked_at', $range)->whereNotNull('clerked_by'), 'clerked_by');
        $seen = $count(Appointment::whereBetween('completed_at', $range)->whereNotNull('seen_by'), 'seen_by');
        $seenExpress = $count(Appointment::whereBetween('completed_at', $range)->whereNotNull('seen_by')->where('is_express', true), 'seen_by');
        $assigned = $count(Appointment::submitted()->whereNotNull('doctor_id')
            ->where(fn ($q) => $q->whereBetween('confirmed_for', $range)
                ->orWhere(fn ($w) => $w->whereNull('confirmed_for')->whereBetween('preferred_date', [$range[0]->toDateString(), $range[1]->toDateString()]))), 'doctor_id');
        $cancelled = $count(Appointment::whereNotNull('doctor_id')->where('status', 'cancelled')->whereBetween('cancelled_at', $range), 'doctor_id');
        $transfersIn = $count(AppointmentTransfer::whereBetween('created_at', $range)->whereNotNull('from_doctor_id')->whereNotNull('to_doctor_id'), 'to_doctor_id');
        $transfersOut = $count(AppointmentTransfer::whereBetween('created_at', $range)->whereNotNull('from_doctor_id'), 'from_doctor_id');

        return User::role('doctor')
            ->when($doctorId, fn ($q) => $q->whereKey($doctorId), fn ($q) => $q->where('status', 'active'))
            ->with('doctorProfile')
            ->orderBy('name')
            ->get()
            ->map(fn (User $d) => [
                'doctor' => $d,
                'assigned' => (int) ($assigned[$d->id] ?? 0),
                'clerked' => (int) ($clerked[$d->id] ?? 0),
                'seen' => (int) ($seen[$d->id] ?? 0),
                'seen_express' => (int) ($seenExpress[$d->id] ?? 0),
                'transfers_in' => (int) ($transfersIn[$d->id] ?? 0),
                'transfers_out' => (int) ($transfersOut[$d->id] ?? 0),
                'cancelled' => (int) ($cancelled[$d->id] ?? 0),
            ])
            ->sortByDesc('seen')
            ->values();
    }

    /** Today / this week / this month for one clinician (doctor dashboard). */
    public static function summary(int $doctorId): array
    {
        $periods = [
            'today' => [today(), today()],
            'week' => [now()->startOfWeek(), now()->endOfWeek()],
            'month' => [now()->startOfMonth(), now()->endOfMonth()],
        ];

        return collect($periods)->map(fn ($p) => self::report($p[0], $p[1], $doctorId)->first() ?? ['clerked' => 0, 'seen' => 0, 'assigned' => 0])->all();
    }
}
