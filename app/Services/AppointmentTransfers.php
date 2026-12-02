<?php

namespace App\Services;

use App\Models\Appointment;
use App\Models\AppointmentTransfer;
use App\Models\User;

/**
 * Moving a patient from one clinician to another (or assigning for the first time).
 */
class AppointmentTransfers
{
    public static function transfer(Appointment $appointment, ?User $to, ?User $by, ?string $reason = null, bool $notifyPatient = true): void
    {
        $from = $appointment->doctor_id ? User::with('doctorProfile')->find($appointment->doctor_id) : null;

        if ((int) $from?->id === (int) $to?->id) {
            return;
        }

        AppointmentTransfer::create([
            'appointment_id' => $appointment->id,
            'from_doctor_id' => $from?->id,
            'to_doctor_id' => $to?->id,
            'transferred_by' => $by?->id,
            'reason' => $reason,
        ]);

        $appointment->forceFill(['doctor_id' => $to?->id])->save();
        $appointment->unsetRelation('doctor');

        // A Zoom meeting hosted by the previous clinician is moved to the new one.
        if ($appointment->meeting_provider === 'zoom' && $appointment->isRemote() && $appointment->status === 'confirmed') {
            Zoom::deleteMeeting($appointment);
            Zoom::syncMeeting($appointment->fresh());
        }

        // Only tell people about requests the clinic has actually received.
        if (! $appointment->finalized_at || ! $to) {
            return;
        }

        $from
            ? Notifier::doctorTransfer($appointment->fresh(), $from, $reason)
            : Notifier::doctorBooking($appointment->fresh());

        if ($from && $notifyPatient && in_array($appointment->status, ['pending', 'confirmed'], true)) {
            Notifier::patientTransfer($appointment->fresh());
        }

        // Keep the office in the loop when a clinician hands over a patient.
        if ($from && $by?->isDoctor()) {
            Notifier::staff(
                "Transfer: {$appointment->reference} {$from->display_name} → {$to->display_name}",
                "{$from->display_name} transferred {$appointment->full_name} ({$appointment->reference}) to {$to->display_name}.\nReason: ".($reason ?: '—'),
                $appointment,
                route('admin.appointments.show', $appointment),
            );
        }
    }

    /**
     * Clinicians a patient can be transferred to, best matches first:
     * offers the service, works in that session, offers video if needed, lightest load that day.
     */
    public static function candidates(Appointment $appointment, ?int $excludeId = null)
    {
        $day = ($appointment->confirmed_for ?? $appointment->preferred_date)->toDateString();
        $sessionDoctorIds = \App\Models\ClinicSession::where('key', $appointment->preferred_time)->first()?->doctors()->pluck('users.id') ?? collect();

        return User::role('doctor')->where('status', 'active')->licensed()
            ->when($excludeId, fn ($q) => $q->whereKeyNot($excludeId))
            ->with(['doctorProfile', 'services:id'])
            ->withCount(['doctorAppointments as load_that_day' => fn ($q) => $q
                ->whereIn('status', ['pending', 'confirmed'])
                ->where(fn ($w) => $w->whereDate('confirmed_for', $day)->orWhere(fn ($x) => $x->whereNull('confirmed_for')->whereDate('preferred_date', $day)))])
            ->orderBy('name')
            ->get()
            ->map(function (User $d) use ($appointment, $sessionDoctorIds) {
                $d->offers_service = ! $appointment->service_id || $d->services->contains('id', $appointment->service_id);
                $d->in_session = $sessionDoctorIds->contains($d->id);
                $d->video_ok = ! $appointment->isRemote() || $d->doctorProfile?->offers_telehealth;

                return $d;
            })
            ->sortBy(fn ($d) => [! $d->offers_service, ! $d->video_ok, ! $d->in_session, $d->load_that_day])
            ->values();
    }
}
