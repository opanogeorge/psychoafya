<?php

namespace App\Services;

use App\Models\Appointment;
use App\Models\ClinicalRecord;
use App\Models\Payment;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\DB;

/** Numbers for the clinician portal: stat cards (with 7-point mini charts) and earnings. */
class DoctorStats
{
    public static function earningsEnabled(): bool
    {
        return (bool) config('psychoafia.doctors.earnings_enabled', true);
    }

    /** Share of paid fees that goes to the clinician (percent). */
    public static function share(): int
    {
        return max(0, min(100, (int) config('psychoafia.doctors.earnings_share', 80)));
    }

    /** Paid fees for this clinician's appointments between two dates (before the share). */
    public static function paid(int $doctorId, Carbon $from, Carbon $to): float
    {
        return (float) Payment::where('status', 'paid')->whereBetween('paid_at', [$from, $to])
            ->whereHas('appointment', fn ($q) => $q->where('doctor_id', $doctorId))
            ->sum('amount');
    }

    public static function cards(int $doctorId, int $openNotes): array
    {
        $mine = fn () => Appointment::submitted()->where('doctor_id', $doctorId);

        // Last 7 days: appointments per day.
        $days = collect(range(6, 0))->map(fn ($i) => today()->subDays($i));
        $perDay = $mine()->whereIn('status', ['confirmed', 'completed'])
            ->whereBetween('confirmed_for', [$days->first(), today()->endOfDay()])
            ->selectRaw('DATE(confirmed_for) d, COUNT(*) n')->groupBy('d')->pluck('n', 'd');
        $apptBars = $days->map(fn ($d) => (int) ($perDay[$d->toDateString()] ?? 0))->all();

        // Patients: distinct people (account or phone); bars = new patients per week, last 7 weeks.
        $patientKey = DB::raw('COALESCE(user_id, phone)');
        $patients = $mine()->distinct()->count($patientKey);
        $firstSeen = $mine()->selectRaw('COALESCE(user_id, phone) k, MIN(created_at) first_at')->groupBy('k')->pluck('first_at');
        $weeks = collect(range(6, 0))->map(fn ($i) => now()->startOfWeek()->subWeeks($i));
        $patientBars = $weeks->map(fn ($w) => $firstSeen->filter(fn ($t) => Carbon::parse($t)->between($w, $w->copy()->endOfWeek()))->count())->all();

        // Open notes: drafts started per day (last 7 days).
        $noteBars = $days->map(fn ($d) => ClinicalRecord::whereNull('signed_at')->whereDate('created_at', $d)
            ->whereHas('appointment', fn ($q) => $q->where('doctor_id', $doctorId))->count())->all();

        $cards = [
            'appointments' => ['Appointments', $mine()->whereIn('status', ['confirmed', 'completed'])->whereDate('confirmed_for', today())->count(), 'Today', 'calendar', 'brand', $apptBars, route('doctor.appointments.index', ['when' => 'today'])],
            'patients' => ['My patients', $patients, 'All patients', 'users', 'sky', $patientBars, route('doctor.patients.index')],
            'notes' => ['Open notes', $openNotes, 'Awaiting sign-off', 'clipboard-check', 'violet', $noteBars, route('doctor.notes.index')],
        ];

        if (self::earningsEnabled()) {
            $weekly = $weeks->map(fn ($w) => self::paid($doctorId, $w, $w->copy()->endOfWeek()) * self::share() / 100)->all();
            $cards['earnings'] = ['My earnings', self::paid($doctorId, now()->subDays(30), now()) * self::share() / 100, 'Last 30 days · '.self::share().'%', 'wallet', 'amber', $weekly, route('doctor.earnings')];
        }

        return $cards;
    }
}
