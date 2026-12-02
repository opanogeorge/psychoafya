<?php

namespace App\Services;

use App\Models\Appointment;
use Illuminate\Support\Carbon;

/**
 * Keeps the video link of an appointment in step with its status, time and type.
 * Called after staff or a clinician saves an appointment.
 */
class VideoSession
{
    /**
     * @return string|null a short note for the "saved" message (e.g. "Zoom meeting created")
     */
    public static function afterChange(Appointment $appointment, ?string $oldStatus, ?Carbon $oldTime, ?string $oldMode): ?string
    {
        $appointment->refresh();

        // Cancelled, or switched to in person: remove the video meeting.
        if ($appointment->status === 'cancelled' || ! $appointment->isRemote()) {
            if ($appointment->meeting_provider === 'zoom') {
                Zoom::deleteMeeting($appointment);

                return 'The Zoom meeting was removed.';
            }

            if (! $appointment->isRemote() && $appointment->hasMeeting()) {
                $appointment->forceFill(['meeting_provider' => null, 'meeting_join_url' => null, 'meeting_password' => null])->save();
            }

            return null;
        }

        if ($appointment->status !== 'confirmed') {
            return null;
        }

        // A link pasted by hand always wins.
        if ($appointment->meeting_provider === 'manual' && $appointment->hasMeeting()) {
            return null;
        }

        if (! Zoom::enabled()) {
            return $appointment->hasMeeting()
                ? null
                : 'Remember to add a video link – automatic Zoom meetings are not set up.';
        }

        $timeChanged = $oldTime === null || ! $appointment->confirmed_for?->equalTo($oldTime);
        $needsSync = ! $appointment->hasMeeting() || $timeChanged || $oldMode !== $appointment->mode || $oldStatus !== 'confirmed';

        if (! $needsSync) {
            return null;
        }

        $existed = $appointment->meeting_provider === 'zoom' && $appointment->meeting_id;

        return Zoom::syncMeeting($appointment)
            ? ($existed ? 'Zoom meeting updated.' : 'Zoom meeting created.')
            : 'The Zoom meeting could not be created: '.$appointment->fresh()->meeting_error;
    }

    /** Save a link typed in by staff (Google Meet, Teams, a Zoom personal room…). */
    public static function applyManualLink(Appointment $appointment, ?string $url, ?string $password): void
    {
        $url = trim((string) $url);

        if ($url === '' || $url === $appointment->meeting_join_url) {
            if ($url !== '' && $password !== $appointment->meeting_password) {
                $appointment->forceFill(['meeting_password' => $password ?: null])->save();
            }

            return;
        }

        if ($appointment->meeting_provider === 'zoom') {
            Zoom::deleteMeeting($appointment);
        }

        $appointment->forceFill([
            'meeting_provider' => 'manual',
            'meeting_id' => null,
            'meeting_join_url' => $url,
            'meeting_start_url' => null,
            'meeting_password' => $password ?: null,
            'meeting_error' => null,
        ])->save();
    }

    /** "Create Zoom meeting now" / "Recreate" button. */
    public static function recreate(Appointment $appointment): string
    {
        if (! Zoom::enabled()) {
            return 'Zoom is not set up. Add your Zoom details in Settings → Telepsychiatry & Zoom, or paste a link instead.';
        }
        if (! $appointment->isRemote() || $appointment->status !== 'confirmed' || ! $appointment->confirmed_for) {
            return 'Confirm the appointment as a video consultation with a date and time first.';
        }

        if ($appointment->meeting_provider === 'manual') {
            $appointment->forceFill(['meeting_provider' => null, 'meeting_join_url' => null, 'meeting_password' => null])->save();
        }

        return Zoom::syncMeeting($appointment)
            ? 'Zoom meeting ready. Remember to send the patient the link (tick “Notify the patient” and save, or copy it).'
            : 'Zoom error: '.$appointment->fresh()->meeting_error;
    }
}
