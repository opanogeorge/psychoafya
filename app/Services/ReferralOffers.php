<?php

namespace App\Services;

use App\Models\Appointment;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\URL;

/**
 * A patient not seen N hours (default 6) after their booked time is asked whether they would like
 * to be referred to another consultant. If they accept, they move to the best available consultant
 * and are placed first in that consultant's queue.
 */
class ReferralOffers
{
    public static function enabled(): bool
    {
        return (bool) config('psychoafia.queue.enabled') && (bool) config('psychoafia.queue.referral_enabled');
    }

    /** Send offers that are due. Returns how many were sent. */
    public static function sendDue(): int
    {
        if (! self::enabled()) {
            return 0;
        }
        $hours = max(1, (int) config('psychoafia.queue.referral_after_hours', 6));
        $sent = 0;

        Appointment::submitted()
            ->with(['doctor.doctorProfile', 'service'])
            ->where('status', 'confirmed')
            ->whereNull('referral_offer_sent_at')
            ->whereNull('completed_at')
            ->whereNull('called_at')
            ->where(fn ($q) => $q->whereBetween('confirmed_for', [now()->subHours($hours + 24), now()->subHours($hours)])
                ->orWhere(fn ($w) => $w->whereNull('confirmed_for')->whereBetween('preferred_date', [today()->subDay(), today()])))
            ->each(function (Appointment $a) use ($hours, &$sent) {
                $booked = $a->bookedAt();
                if (! $booked || $booked->gt(now()->subHours($hours)) || $booked->lt(now()->subHours($hours + 24))) {
                    return; // not due yet / too old
                }
                if (self::offer($a)) {
                    $sent++;
                }
            });

        return $sent;
    }

    public static function offer(Appointment $a): bool
    {
        $a->forceFill(['referral_offer_sent_at' => now()])->save();

        $expires = now()->addHours(12);
        $ok = Notifier::toPatientTemplate($a, 'referral_offer', [
            'booked_time' => $a->bookedAt()?->format('D j M, g:i a') ?? 'today',
            'yes_link' => URL::temporarySignedRoute('referral.show', $expires, ['appointment' => $a, 'answer' => 'yes']),
            'no_link' => URL::temporarySignedRoute('referral.show', $expires, ['appointment' => $a, 'answer' => 'no']),
        ], URL::temporarySignedRoute('referral.show', $expires, ['appointment' => $a, 'answer' => 'yes']), 'Yes, refer me');

        Notifier::staff(
            "Not seen after ".config('psychoafia.queue.referral_after_hours', 6)." hours: {$a->full_name} ({$a->reference})",
            "{$a->full_name} was booked for ".($a->bookedAt()?->format('D j M, g:i a') ?? '—')." with ".($a->doctor?->display_name ?? 'no clinician')." and has not been seen. They have been asked whether they would like to be referred to another consultant.",
            $a,
            route('admin.appointments.show', $a),
        );

        return $ok;
    }

    /** The patient's answer. Returns a message for the patient. */
    public static function respond(Appointment $a, string $answer): string
    {
        if ($a->referral_offer_response || $a->status !== 'confirmed') {
            return $a->referral_offer_response === 'accepted'
                ? 'You have already been referred – you are '.($a->doctor ? 'in '.$a->doctor->display_name.'’s queue' : 'with the clinic').'.'
                : 'This request has already been answered. Please call '.config('psychoafia.contact.phone').' if you need help.';
        }

        if ($answer !== 'yes') {
            $a->forceFill(['referral_offer_response' => 'declined', 'referral_offer_responded_at' => now()])->save();

            return 'Thank you – you’ll stay in '.($a->doctor?->display_name ?? 'your clinician').'’s queue.';
        }

        $to = AppointmentTransfers::candidates($a, $a->doctor_id)->first(fn ($d) => $d->offers_service && $d->video_ok);

        $a->forceFill(['referral_offer_response' => 'accepted', 'referral_offer_responded_at' => now()])->save();

        if (! $to) {
            Notifier::staff(
                "Referral requested – no consultant available: {$a->full_name} ({$a->reference})",
                "{$a->full_name} accepted a referral to another consultant, but no other consultant is available for this service/session. Please arrange it manually.",
                $a, route('admin.appointments.show', $a), sms: true,
            );

            return 'Thank you – no other consultant is free right now, so the clinic will contact you shortly to arrange it.';
        }

        AppointmentTransfers::transfer($a, $to, null, 'Patient not seen '.config('psychoafia.queue.referral_after_hours', 6).' hours after booked time – accepted referral', notifyPatient: false);

        // First in the new consultant's queue, today.
        $a->refresh()->forceFill([
            'queue_boost' => true,
            'checked_in_at' => $a->checked_in_at ?? now(),
            'called_at' => null,
            'confirmed_for' => $a->confirmed_for && $a->confirmed_for->isToday() ? $a->confirmed_for : now(),
        ])->save();

        Notifier::toPatientTemplate($a, 'referral_done', ['doctor' => $to->display_name, 'room_link' => $a->waitingRoomUrl()], $a->waitingRoomUrl(), 'Open waiting room');

        return 'Done – you have been referred to '.$to->display_name.' and you are first in their queue.';
    }

    /** Fallback for servers without the scheduler: run at most every 10 minutes when staff pages load. */
    public static function runFallback(): void
    {
        if (Cache::add('psychoafia:referral-offers', true, now()->addMinutes(10))) {
            rescue(fn () => self::sendDue(), null, true);
        }
    }
}
