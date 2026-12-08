<?php

namespace App\Services;

use App\Models\Appointment;
use App\Models\NotificationLog;
use App\Models\User;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Facades\Mail;

/**
 * Sends patient and staff notifications by email and SMS,
 * using the templates in Admin → Settings → Notifications.
 * Every attempt is recorded in notification_logs. Failures never break the page.
 */
class Notifier
{
    /** $event: received | confirmed | cancelled */
    public static function appointment(Appointment $appointment, string $event): void
    {
        $cfg = config("psychoafia.notify.{$event}");
        if (! $cfg) {
            return;
        }

        $appointment->loadMissing('service', 'doctor.doctorProfile', 'patient');
        $vars = self::appointmentVars($appointment);

        // Video appointments with a link use the "video consultation confirmed" wording (keeps the on/off switches of "confirmed").
        if ($event === 'confirmed' && $appointment->isRemote() && $appointment->hasMeeting() && config('psychoafia.notify.confirmed_video')) {
            $cfg = array_merge($cfg, config('psychoafia.notify.confirmed_video'));
        }

        if (! empty($cfg['sms']) && Sms::enabled() && $appointment->phone) {
            self::sms($appointment->phone, self::render($cfg['sms_text'], $vars), $event, $appointment);
        }

        $email = $appointment->email ?: $appointment->patient?->email;
        if (! empty($cfg['email']) && $email) {
            self::email(
                $email,
                self::render($cfg['email_subject'], $vars),
                self::render($cfg['email_body'], $vars),
                $event,
                $appointment,
                actionUrl: $event === 'confirmed' && $appointment->isRemote() && $appointment->hasMeeting()
                    ? $appointment->meeting_join_url
                    : ($appointment->user_id ? route('patient.appointments.show', $appointment) : null),
                actionText: $event === 'confirmed' && $appointment->isRemote() && $appointment->hasMeeting() ? 'Join video consultation' : 'View appointment',
            );
        }
    }

    /** Email + optional SMS to clinic staff. */
    public static function staff(string $subject, string $body, ?Appointment $appointment = null, ?string $actionUrl = null, bool $sms = false): void
    {
        if ($to = config('psychoafia.notify_email')) {
            self::email($to, $subject, $body, 'staff_alert', $appointment, $actionUrl, 'Open in admin');
        }

        if ($sms && Sms::enabled() && ($phone = config('psychoafia.notify_sms'))) {
            self::sms($phone, $subject, 'staff_alert', $appointment);
        }
    }

    /* ---------------- Clinician notifications ---------------- */

    /** The assigned clinician: a new (submitted/paid) booking for them. */
    public static function doctorBooking(Appointment $appointment): void
    {
        $appointment->loadMissing('doctor.doctorProfile', 'service');
        if ($appointment->doctor) {
            self::toDoctor($appointment->doctor, 'doctor_booking', $appointment);
        }
    }

    /** No clinician chosen: tell the clinicians on that session's rota there's a request to take. */
    public static function doctorsOpenRequest(Appointment $appointment): void
    {
        $session = \App\Models\ClinicSession::with('doctors.doctorProfile')->where('key', $appointment->preferred_time)->first();

        $doctors = ($session?->doctors ?? collect())
            ->where('status', 'active')
            ->filter(fn ($d) => ! $appointment->service_id || $d->services()->whereKey($appointment->service_id)->exists());

        foreach ($doctors as $doctor) {
            self::toDoctor($doctor, 'doctor_open', $appointment);
        }
    }

    /** A patient transferred to this clinician. */
    public static function doctorTransfer(Appointment $appointment, ?User $from, ?string $reason): void
    {
        $appointment->loadMissing('doctor.doctorProfile', 'service');
        if ($appointment->doctor) {
            self::toDoctor($appointment->doctor, 'doctor_transfer', $appointment, [
                'from_doctor' => $from?->display_name ?? 'The clinic',
                'reason' => $reason ?: '—',
            ]);
        }
    }

    /** Emergency / Urgent triage: alert the assigned clinician and the clinic alert contacts. */
    public static function triageAlert(Appointment $appointment, \App\Models\Triage $triage): void
    {
        $appointment->loadMissing('doctor.doctorProfile', 'service');
        $flags = collect($triage->flags ?? [])->map(fn ($f) => \App\Support\Clinical::TRIAGE_FLAGS[$f] ?? $f)->implode(', ') ?: 'none';
        $vitals = collect([
            $triage->bp ? 'BP '.$triage->bp : null,
            $triage->pulse ? 'P '.$triage->pulse : null,
            $triage->temperature ? 'T '.$triage->temperature.'°C' : null,
            $triage->resp_rate ? 'RR '.$triage->resp_rate : null,
            $triage->spo2 ? 'SpO2 '.$triage->spo2.'%' : null,
        ])->filter()->implode(', ') ?: 'not recorded';
        $extra = [
            'triage' => mb_strtoupper($triage->level_name),
            'when' => $triage->level === 1 ? 'IMMEDIATELY' : 'within 30 minutes',
            'flags' => $flags,
            'complaint' => $triage->chief_complaint ?: '—',
            'vitals' => $vitals,
            'nurse' => $triage->nurse?->name ?? 'the clinic',
        ];

        if ($appointment->doctor) {
            self::toDoctor($appointment->doctor, 'doctor_triage', $appointment, $extra);
        }

        self::staff(
            "{$extra['triage']} triage: {$appointment->full_name} ({$appointment->reference}) – see {$extra['when']}",
            "{$appointment->full_name} was triaged {$triage->level_name} by {$extra['nurse']}.\n\nComplaint: {$extra['complaint']}\nFlags: {$flags}\nVitals: {$vitals}\nClinician: ".($appointment->doctor?->display_name ?? 'not assigned yet'),
            $appointment,
            route('admin.appointments.show', $appointment),
            sms: true,
        );
    }

    /** Tell the patient their clinician changed. */
    public static function patientTransfer(Appointment $appointment): void
    {
        $cfg = config('psychoafia.notify.patient_transfer');
        $appointment->loadMissing('doctor.doctorProfile', 'service', 'patient');
        $vars = self::appointmentVars($appointment);

        if (! empty($cfg['sms']) && Sms::enabled() && $appointment->phone) {
            self::sms($appointment->phone, self::render($cfg['sms_text'], $vars), 'patient_transfer', $appointment);
        }

        $email = $appointment->email ?: $appointment->patient?->email;
        if (! empty($cfg['email']) && $email) {
            self::email($email, self::render($cfg['email_subject'], $vars), self::render($cfg['email_body'], $vars), 'patient_transfer', $appointment);
        }
    }

    private static function toDoctor(User $doctor, string $template, Appointment $appointment, array $extra = []): void
    {
        $cfg = config("psychoafia.notify.{$template}");
        if (! $cfg) {
            return;
        }

        $base = self::appointmentVars($appointment);
        $vars = array_merge($base, [
            'doctor' => $doctor->display_name,
            'patient' => $appointment->full_name,
            'link' => route('doctor.appointments.show', $appointment),
            'express' => $appointment->is_express ? '⚡ '.mb_strtoupper(config('psychoafia.express.name', 'Express')).': ' : '',
        ], $extra);

        if (! empty($cfg['sms']) && ! empty($cfg['sms_text']) && Sms::enabled() && $doctor->phone) {
            self::sms($doctor->phone, self::render($cfg['sms_text'], $vars), $template, $appointment);
        }

        if (! empty($cfg['email']) && $doctor->email) {
            self::email($doctor->email, self::render($cfg['email_subject'], $vars), self::render($cfg['email_body'], $vars), $template, $appointment,
                actionUrl: $vars['link'], actionText: 'Open in doctor panel');
        }
    }

    /** Send a patient template (email + SMS) with extra placeholders. */
    public static function toPatientTemplate(Appointment $a, string $key, array $extra = [], ?string $actionUrl = null, ?string $actionText = null): bool
    {
        $cfg = config('psychoafia.notify.'.$key, []);
        $vars = array_merge(self::appointmentVars($a), $extra);
        $ok = false;
        if (! empty($cfg['email']) && $a->email) {
            $ok = self::email($a->email, self::render($cfg['email_subject'], $vars), self::render($cfg['email_body'], $vars), $key, $a, $actionUrl, $actionText) || $ok;
        }
        if (! empty($cfg['sms']) && Sms::enabled() && $a->phone) {
            $ok = self::sms($a->phone, trim(self::render($cfg['sms_text'], $vars)), $key, $a) || $ok;
        }

        return $ok;
    }

    /** The doctor has called the patient from the queue. */
    public static function queueCall(Appointment $a, User $doctor): bool
    {
        $cfg = config('psychoafia.notify.queue_call');
        $join = $a->isRemote() && $a->meeting_join_url
            ? self::render($cfg['join_remote'], ['join_url' => $a->meeting_join_url, 'password_line' => $a->meeting_password ? ' (passcode '.$a->meeting_password.')' : ''])
            : ($a->isRemote() ? 'Open your waiting room: '.$a->waitingRoomUrl() : $cfg['join_in_person']);

        return self::toPatientTemplate($a, 'queue_call', ['doctor' => $doctor->display_name, 'join_line' => $join],
            $a->isRemote() && $a->meeting_join_url ? $a->meeting_join_url : $a->waitingRoomUrl(),
            $a->isRemote() ? 'Join now' : 'Open waiting room');
    }

    public static function doctorApproved(User $doctor): void
    {
        if (! config('psychoafia.notify.doctor_approved.email')) {
            return;
        }

        $clinic = config('psychoafia.name');
        self::email(
            $doctor->email,
            "Your {$clinic} clinician account is active",
            "Hello {$doctor->display_name},\n\nYour clinician account at {$clinic} has been approved.".(LicenseTracker::blocks($doctor->loadMissing('doctorProfile'))
                ? (LicenseTracker::state($doctor) === 'pending'
                    ? "\n\nYour practising licence is still being verified. You can log in, but the clinical panel opens once the licence is verified – we’ll email you."
                    : "\n\nBefore you can start, please log in and upload a copy of your current practising licence. The clinic will verify it, then your clinical panel opens.")
                : ' You can now log in to see your appointments and complete your profile.'),
            'doctor_approved',
            actionUrl: route('login'),
            actionText: 'Log in',
        );
    }

    /* ------------------------------------------------------------------ */

    public static function email(string $to, string $subject, string $body, string $event, ?Appointment $appointment = null, ?string $actionUrl = null, ?string $actionText = null, ?array $table = null): bool
    {
        try {
            Mail::send('emails.message', [
                'subject' => $subject,
                'body' => $body,
                'actionUrl' => $actionUrl,
                'actionText' => $actionText,
                'table' => $table,
            ], fn ($m) => $m->to($to)->subject($subject));

            self::log('email', $event, $to, $subject, $body, MailSettings::isLive() ? 'sent' : 'logged', null, $appointment);

            return true;
        } catch (\Throwable $e) {
            Log::warning("Email to {$to} failed: ".$e->getMessage());
            self::log('email', $event, $to, $subject, $body, 'failed', $e->getMessage(), $appointment);

            return false;
        }
    }

    /** SMS containing a one-time code: the log keeps $logText (code masked), never the code itself. */
    public static function smsSecret(string $to, string $message, string $logText, string $event): bool
    {
        $result = Sms::send($to, $message);
        self::log('sms', $event, Sms::normalize($to) ?? $to, null, $logText, $result['status'], $result['error'], null);

        return $result['ok'];
    }

    /** Email containing a one-time code: the log keeps $logText (code masked). */
    public static function emailSecret(string $to, string $subject, string $body, string $logText, string $event): bool
    {
        try {
            Mail::send('emails.message', ['subject' => $subject, 'body' => $body, 'actionUrl' => null, 'actionText' => null, 'table' => null],
                fn ($m) => $m->to($to)->subject($subject));
            self::log('email', $event, $to, $subject, $logText, MailSettings::isLive() ? 'sent' : 'logged', null, null);

            return true;
        } catch (\Throwable $e) {
            Log::warning("Email to {$to} failed: ".$e->getMessage());
            self::log('email', $event, $to, $subject, $logText, 'failed', $e->getMessage(), null);

            return false;
        }
    }

    public static function sms(string $to, string $message, string $event, ?Appointment $appointment = null): bool
    {
        $result = Sms::send($to, $message);
        self::log('sms', $event, Sms::normalize($to) ?? $to, null, $message, $result['status'], $result['error'], $appointment);

        return $result['ok'];
    }

    public static function render(string $template, array $vars): string
    {
        return strtr($template, collect($vars)->mapWithKeys(fn ($v, $k) => ['{'.$k.'}' => (string) $v])->all());
    }

    public static function appointmentVars(Appointment $a): array
    {
        $when = $a->confirmed_for;

        return [
            'name' => \Illuminate\Support\Str::before(trim($a->full_name), ' ') ?: $a->full_name,
            'reference' => $a->reference,
            'service' => $a->service?->name ?? 'a consultation',
            'doctor' => $a->doctor?->display_name ?? 'our clinician',
            'date' => ($when ?? $a->preferred_date)->format('D j M Y'),
            'time' => $when ? $when->format('g:i a') : \Illuminate\Support\Str::before($a->time_label, ' ('),
            'mode' => $a->mode === 'telepsychiatry' ? 'video consultation' : 'in person',
            'clinic' => config('psychoafia.name'),
            'phone' => config('psychoafia.contact.phone'),
            'link' => $a->user_id ? route('patient.appointments.show', $a) : route('home'),
            'join_link' => $a->meeting_join_url ?: 'we will send the link before your session',
            'meeting_password_line' => $a->meeting_password ? "Passcode: {$a->meeting_password}\n" : '',
            'room_link' => config('psychoafia.queue.enabled') && $a->finalized_at ? $a->waitingRoomUrl() : ($a->user_id ? route('patient.appointments.show', $a) : route('home')),
        ];
    }

    private static function log(string $channel, string $event, string $to, ?string $subject, string $message, string $status, ?string $error, ?Appointment $appointment): void
    {
        try {
            NotificationLog::create([
                'channel' => $channel,
                'event' => $event,
                'recipient' => $to,
                'subject' => $subject,
                'message' => $message,
                'status' => $status,
                'error' => $error ? mb_substr($error, 0, 1000) : null,
                'appointment_id' => $appointment?->id,
            ]);
        } catch (\Throwable) {
            // table not migrated yet
        }
    }
}
