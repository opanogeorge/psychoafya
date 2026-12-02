<?php

namespace App\Services;

use App\Models\ClinicalRecord;
use App\Support\Clinical;

/** Sends the patient their medication plan and follow-up date, and follow-up reminders. */
class TreatmentPlan
{
    /** Medication table rows for emails and print. */
    public static function rows(ClinicalRecord $record): array
    {
        return collect($record->prescriptions ?? [])->map(fn ($p) => [
            trim(($p['drug'] ?? '').' '.($p['dose'] ?? '')),
            trim(collect([
                Clinical::FREQUENCIES[$p['frequency'] ?? '']['1'] ?? null,
                ($p['route'] ?? '') && ($p['route'] ?? '') !== 'oral' ? (Clinical::ROUTES[$p['route']] ?? null) : null,
            ])->filter()->implode(' · ')),
            $p['duration'] ?? '',
            trim(($p['instructions'] ?? '').' '.self::supply($p)),
        ])->all();
    }

    /** "Given at the clinic: 30 tablets" or "Get from a pharmacy". */
    public static function supply(array $p): string
    {
        $given = (int) ($p['dispensed'] ?? 0);

        return $given > 0
            ? '(Given at the clinic: '.$given.' '.($p['unit'] ?? '').')'
            : '(Get from a pharmacy)';
    }

    public static function vars(ClinicalRecord $record): array
    {
        $a = $record->appointment;
        $base = Notifier::appointmentVars($a);
        $fu = $record->follow_up_on;

        return array_merge($base, [
            'doctor' => $record->doctor?->display_name ?? $base['doctor'],
            'visit_date' => ($a->confirmed_for ?? $a->preferred_date)->format('D j M Y'),
            'follow_up_date' => $fu ? $fu->format('l j F Y') : '',
            'follow_up_line' => $fu
                ? 'Your next review (follow-up) is on '.$fu->format('l j F Y').'.'.($record->follow_up_note ? ' '.$record->follow_up_note : '').' Please call '.config('psychoafia.contact.phone').' if you need to change it.'
                : '',
            'advice' => $record->patient_advice ?: '',
        ]);
    }

    /** Email (and SMS) the plan to the patient. Returns [ok, message]. */
    public static function send(ClinicalRecord $record): array
    {
        $record->loadMissing('appointment.patient', 'appointment.service', 'doctor.doctorProfile');
        $a = $record->appointment;
        $cfg = config('psychoafia.notify.plan');
        $vars = self::vars($record);
        $email = $record->patientEmail();
        $sent = false;

        if (! empty($cfg['email']) && $email) {
            $body = Notifier::render($cfg['email_body'], $vars);
            if ($vars['advice']) {
                $body .= "\n\nAdvice from your clinician:\n".$vars['advice'];
            }
            if ($rx = $a->prescription()->where('status', 'valid')->first()) {
                $body .= "\n\nYour one-time prescription: {$rx->code} (valid until {$rx->expires_at->format('j M Y')}). Download and print it here, then take it to any pharmacy – it can only be dispensed once:\n".Prescriptions::printUrl($rx);
            }
            $sent = Notifier::email(
                $email,
                Notifier::render($cfg['email_subject'], $vars),
                $body,
                'plan',
                $a,
                actionUrl: $a->user_id ? route('patient.appointments.plan', $a) : null,
                actionText: 'View & print your plan',
                table: self::rows($record) ? ['head' => ['Medicine', 'How to take it', 'For how long', 'Notes'], 'rows' => self::rows($record)] : null,
            );
        }

        $texted = false;
        if (! empty($cfg['sms']) && Sms::enabled() && $a->phone) {
            $texted = Notifier::sms($a->phone, trim(Notifier::render($cfg['sms_text'], $vars)), 'plan', $a);
        }

        if (! $sent && ! $texted) {
            return [false, $email ? 'The plan could not be sent – check Settings → Email, then try again.' : 'This patient has no email address (and SMS is off), so the plan wasn’t sent. Print it instead.'];
        }

        $record->forceFill([
            'plan_sent_at' => now(),
            'follow_up_notified_at' => $record->follow_up_on ? now() : $record->follow_up_notified_at,
            'follow_up_reminded_at' => null,
        ])->save();

        return [true, $sent ? "Plan emailed to {$email}".($texted ? ' and an SMS sent' : '').'.' : 'Patient has no email – an SMS with the follow-up date was sent.'];
    }

    /** Reminder a day (or more) before the follow-up date. */
    public static function remind(ClinicalRecord $record): bool
    {
        $record->loadMissing('appointment.patient', 'appointment.service', 'doctor.doctorProfile');
        $a = $record->appointment;
        $cfg = config('psychoafia.notify.follow_up_reminder');
        $vars = self::vars($record);
        $ok = false;

        if (! empty($cfg['email']) && ($email = $record->patientEmail())) {
            $ok = Notifier::email($email, Notifier::render($cfg['email_subject'], $vars), Notifier::render($cfg['email_body'], $vars), 'follow_up_reminder', $a,
                actionUrl: $a->user_id ? route('patient.appointments.plan', $a) : null, actionText: 'View your plan') || $ok;
        }
        if (! empty($cfg['sms']) && Sms::enabled() && $a->phone) {
            $ok = Notifier::sms($a->phone, Notifier::render($cfg['sms_text'], $vars), 'follow_up_reminder', $a) || $ok;
        }

        $record->forceFill(['follow_up_reminded_at' => now()])->save();

        return $ok;
    }

    /** Send all reminders that are due today. Returns how many were sent. */
    public static function sendDueReminders(): int
    {
        $days = max(0, (int) config('psychoafia.notify.follow_up_reminder.days_before', 1));
        if (empty(config('psychoafia.notify.follow_up_reminder.email')) && empty(config('psychoafia.notify.follow_up_reminder.sms'))) {
            return 0;
        }

        $count = 0;
        ClinicalRecord::whereNotNull('signed_at')
            ->whereNull('follow_up_reminded_at')
            ->whereDate('follow_up_on', today()->addDays($days))
            ->with('appointment')
            ->each(function (ClinicalRecord $r) use (&$count) {
                if ($r->appointment && $r->appointment->status !== 'cancelled' && self::remind($r)) {
                    $count++;
                }
            });

        return $count;
    }

    /**
     * Fallback for PCs without the scheduler: the first admin/doctor dashboard visit after 8 a.m.
     * each day sends the day's reminders (each patient is only ever reminded once).
     */
    public static function runDailyFallback(): void
    {
        if (now()->hour < 8) {
            return;
        }
        if (\Illuminate\Support\Facades\Cache::add('psychoafia:follow-up-reminders:'.today()->toDateString(), true, now()->endOfDay())) {
            rescue(fn () => self::sendDueReminders(), null, true);
        }
    }
}
