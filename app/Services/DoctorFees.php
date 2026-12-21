<?php

namespace App\Services;

use Illuminate\Support\Facades\DB;

/** Clinicians' own fees per service (doctor_service.fee / visit_format). */
class DoctorFees
{
    public const FORMATS = [
        'both' => 'Online and in person',
        'online' => 'Online only',
        'in_person' => 'In person only',
    ];

    public static function enabled(): bool
    {
        return (bool) config('psychoafia.doctors.own_fees', true);
    }

    public static function min(): ?float
    {
        $v = config('psychoafia.doctors.fee_min');

        return is_numeric($v) && $v > 0 ? (float) $v : null;
    }

    public static function max(): ?float
    {
        $v = config('psychoafia.doctors.fee_max');

        return is_numeric($v) && $v > 0 ? (float) $v : null;
    }

    /** The clinician's own fee for a service, or null to use the clinic's fee. */
    public static function feeFor(int $doctorId, int $serviceId): ?float
    {
        if (! self::enabled()) {
            return null;
        }
        $fee = DB::table('doctor_service')->where('user_id', $doctorId)->where('service_id', $serviceId)->value('fee');

        return $fee !== null ? (float) $fee : null;
    }

    public static function formatFor(int $doctorId, int $serviceId): string
    {
        return (string) (DB::table('doctor_service')->where('user_id', $doctorId)->where('service_id', $serviceId)->value('visit_format') ?: 'both');
    }

    /** Does this clinician see this service in this mode? $mode: in_person | telepsychiatry */
    public static function allowsMode(string $format, ?string $mode): bool
    {
        return match ($format) {
            'online' => $mode === 'telepsychiatry',
            'in_person' => $mode !== 'telepsychiatry',
            default => true,
        };
    }
}
