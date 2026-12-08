<?php

namespace App\Services;

use App\Models\Appointment;
use App\Models\ClinicalRecord;
use App\Models\Prescription;
use App\Models\RecordAccessLog;
use App\Models\Triage;
use App\Models\User;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Str;

/**
 * Records who opened, changed, printed or sent a patient's record (audit trail).
 * Called by the AuditRecordAccess middleware for the routes listed in AREAS.
 */
class AccessAudit
{
    /** Route name prefix => area label. Only requests that resolve to a patient are logged. */
    public const AREAS = [
        'doctor.clerking.' => 'Clerking record',
        'doctor.records.' => 'Clinical record',
        'doctor.triage.' => 'Triage',
        'doctor.appointments.' => 'Appointment',
        'admin.appointments.clerking' => 'Clerking record',
        'admin.appointments.plan' => 'Care plan',
        'admin.appointments.' => 'Appointment',
        'admin.triage.' => 'Triage',
        'admin.patients.' => 'Patient profile',
        'admin.prescriptions.' => 'Prescription',
        'rx.send' => 'Prescription – send to pharmacy',
        'rx.withdraw' => 'Prescription – send to pharmacy',
        'rx.print' => 'Prescription',
        'pharmacy.prescriptions.' => 'Prescription (partner pharmacy)',
        'patient.appointments.plan' => 'Care plan (patient portal)',
        'patient.appointments.' => 'Appointment (patient portal)',
    ];

    /** Seconds within which repeat views of the same page by the same person count once. */
    public const REPEAT_WINDOW = 120;

    public static function enabled(): bool
    {
        return (bool) config('psychoafia.audit.enabled', true);
    }

    public static function areaFor(?string $route): ?string
    {
        if (! $route) {
            return null;
        }
        foreach (self::AREAS as $prefix => $label) {
            if ($route === rtrim($prefix, '.') || str_starts_with($route, $prefix)) {
                return $label;
            }
        }

        return null;
    }

    public static function capture(Request $request, int $status): void
    {
        if (! self::enabled() || $status >= 400 || ! ($user = $request->user())) {
            return;
        }
        $route = $request->route();
        $name = $route?->getName();
        if (! ($area = self::areaFor($name))) {
            return;
        }

        try {
            $who = self::resolve($route->parameters());
            if (! $who) {
                return;
            }

            $action = self::actionFor($request, $name);

            // Reloading the same page doesn't add a new line every time.
            if ($action === 'view') {
                $key = 'audit:'.$user->id.':'.$name.':'.($who['appointment_id'] ?? '').':'.($who['patient_id'] ?? $who['patient_phone'] ?? '');
                if (! Cache::add($key, 1, self::REPEAT_WINDOW)) {
                    return;
                }
            }

            RecordAccessLog::create($who + [
                'user_id' => $user->id,
                'user_name' => $user->name,
                'user_role' => $user->role,
                'action' => $action,
                'area' => $area,
                'route' => $name,
                'ip_address' => $request->ip(),
                'user_agent' => Str::limit((string) $request->userAgent(), 250, ''),
            ]);
        } catch (\Throwable $e) {
            Log::warning('Audit trail entry failed: '.$e->getMessage()); // never break the page
        }
    }

    /** Log something that isn't a page request (e.g. a CSV export of records). */
    public static function record(User $user, string $action, string $area, array $who, ?Request $request = null): void
    {
        try {
            RecordAccessLog::create($who + [
                'user_id' => $user->id, 'user_name' => $user->name, 'user_role' => $user->role,
                'action' => $action, 'area' => $area, 'route' => $request?->route()?->getName(),
                'ip_address' => $request?->ip(), 'user_agent' => Str::limit((string) $request?->userAgent(), 250, ''),
            ]);
        } catch (\Throwable $e) {
            Log::warning('Audit trail entry failed: '.$e->getMessage());
        }
    }

    private static function actionFor(Request $request, string $name): string
    {
        if (str_contains($name, 'print')) {
            return 'print';
        }
        if ($request->isMethodSafe()) {
            return 'view';
        }
        if ($request->input('action') === 'sign' || str_contains($name, 'sign')) {
            return 'sign';
        }
        if (str_contains($name, 'send') || str_contains($name, 'dispense')) {
            return 'send';
        }

        return 'update';
    }

    /** Work out whose record this is from the route's parameters. */
    public static function resolve(array $params): ?array
    {
        $appointment = null;
        $record = null;
        $patient = null;
        $reference = null;

        foreach ($params as $key => $value) {
            if ($value instanceof ClinicalRecord) {
                $record = $value;
                $appointment ??= $value->appointment;
            } elseif ($value instanceof Appointment) {
                $appointment = $value;
            } elseif ($value instanceof Prescription) {
                $appointment ??= $value->appointment;
                $reference = $value->code;
            } elseif ($value instanceof Triage) {
                $appointment ??= $value->appointment;
            } elseif ($value instanceof User && $value->isPatient()) {
                $patient = $value;
            } elseif ($key === 'code' && is_string($value) && ($rx = Prescription::where('code', Prescriptions::normalise($value))->first())) {
                $appointment ??= $rx->appointment;
                $reference = $rx->code;
            }
        }

        if (! $appointment && ! $patient) {
            return null;
        }

        return [
            'appointment_id' => $appointment?->id,
            'clinical_record_id' => $record?->id ?? $appointment?->clinicalRecord?->id,
            'patient_id' => $patient?->id ?? $appointment?->user_id,
            'patient_name' => Str::limit((string) ($patient?->name ?? $appointment?->full_name), 150, ''),
            'patient_phone' => Sms::normalize($patient?->phone ?? $appointment?->phone) ?? ($patient?->phone ?? $appointment?->phone),
            'reference' => $reference ?? $appointment?->reference,
        ];
    }
}
