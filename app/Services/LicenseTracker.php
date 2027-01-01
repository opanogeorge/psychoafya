<?php

namespace App\Services;

use App\Models\DoctorLicense;
use App\Models\User;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Storage;

/** Clinicians' practising licences: state, uploads/renewals, verification and expiry reminders. */
class LicenseTracker
{
    public const DISK = 'local'; // private – files are only served through an authorised controller

    public static function enabled(): bool
    {
        return (bool) config('psychoafia.licenses.enabled');
    }

    /** Upload validation rules. */
    public static function fileRules(bool $required = true): array
    {
        return [$required ? 'required' : 'nullable', 'file', 'mimes:pdf,jpg,jpeg,png,webp', 'max:'.(int) config('psychoafia.licenses.max_upload_kb', 5120)];
    }

    public static function dateRules(): array
    {
        return [
            'license_issued_on' => ['required', 'date', 'before_or_equal:today'],
            'license_expires_on' => ['required', 'date', 'after:license_issued_on', 'after_or_equal:today'],
        ];
    }

    public static function messages(): array
    {
        return [
            'license_file.required' => 'Upload a copy of your current practising licence.',
            'license_file.mimes' => 'The licence copy must be a PDF or a photo (JPG, PNG).',
            'license_file.max' => 'The licence copy is too large (max '.round(config('psychoafia.licenses.max_upload_kb', 5120) / 1024).' MB).',
            'license_issued_on.required' => 'Enter the licence activation (issue) date.',
            'license_issued_on.before_or_equal' => 'The activation date can’t be in the future.',
            'license_expires_on.required' => 'Enter the licence expiry date.',
            'license_expires_on.after' => 'The expiry date must be after the activation date.',
            'license_expires_on.after_or_equal' => 'This licence has already expired – upload your renewed licence.',
        ];
    }

    /**
     * The profile only ever holds the clinician's current VERIFIED licence. Uploads wait as
     * DoctorLicense rows ("unverified") until an admin verifies them.
     *
     * valid | expiring  – verified licence in date (renewalPending() tells if a newer upload waits)
     * pending           – no valid verified licence, an upload is awaiting verification
     * rejected          – no valid verified licence, the latest upload was rejected
     * expired           – the verified licence has expired and nothing new was uploaded
     * missing           – nothing uploaded
     */
    public static function state(User $doctor): string
    {
        $p = $doctor->doctorProfile;
        $verifiedOk = $p && $p->license_expires_on && $p->license_status === 'verified' && $p->license_expires_on->gte(today());

        if ($verifiedOk) {
            return $p->license_expires_on->lte(today()->addDays((int) config('psychoafia.licenses.warn_days', 30))) ? 'expiring' : 'valid';
        }

        $latest = self::latestUpload($doctor);
        if ($latest && $latest->status === 'unverified') return 'pending';
        if ($latest && $latest->status === 'rejected') return 'rejected';
        if ($p && $p->license_expires_on) return 'expired';

        return 'missing';
    }

    /** Newest upload (any status). Eager-load `latestLicense` on lists to avoid extra queries. */
    public static function latestUpload(User $doctor): ?DoctorLicense
    {
        return $doctor->relationLoaded('latestLicense') ? $doctor->latestLicense : $doctor->latestLicense()->first();
    }

    /** A newer licence is uploaded and waiting for verification (while the current one is still valid). */
    public static function renewalPending(User $doctor): ?DoctorLicense
    {
        $latest = self::latestUpload($doctor);

        return $latest && $latest->status === 'unverified' && (int) $latest->id !== (int) $doctor->doctorProfile?->current_license_id ? $latest : null;
    }

    /** Must this clinician upload / wait for verification before using the clinical panel? */
    public static function blocks(User $doctor): bool
    {
        return self::enabled() && $doctor->isDoctor()
            && in_array(self::state($doctor), ['missing', 'rejected', 'expired', 'pending'], true)
            && ! self::graceUntil($doctor);
    }

    /* ---------------- Renewal allowance ---------------- */

    /** Longest allowance an admin may give (days). */
    public static function maxGraceDays(): int
    {
        return max(1, (int) config('psychoafia.licenses.max_grace_days', 60));
    }

    /** The date a renewal allowance runs to, if one is active today (it ends automatically after this date). */
    public static function graceUntil(User $doctor): ?\Illuminate\Support\Carbon
    {
        $until = $doctor->doctorProfile?->license_grace_until;

        return $until && $until->gte(today()) ? $until : null;
    }

    /** Let a clinician keep working until $until while they renew. */
    public static function grantGrace(User $doctor, \Carbon\CarbonInterface $until, string $reason, User $by): void
    {
        $doctor->doctorProfile->forceFill([
            'license_grace_until' => $until->toDateString(),
            'license_grace_reason' => $reason,
            'license_grace_by' => $by->id,
            'license_grace_at' => now(),
        ])->save();

        $clinic = config('psychoafia.name');
        $date = $until->format('l j F Y');
        rescue(function () use ($doctor, $clinic, $date) {
            if ($doctor->email) {
                Notifier::email($doctor->email, 'You can keep working while you renew your licence',
                    "Hello {$doctor->display_name},\n\n{$clinic} has allowed you to keep working until {$date} while your practising licence is being renewed.\n\nPlease upload your renewed licence before then. After {$date} your clinical panel will close automatically until a valid licence is verified.",
                    'license_grace', null, route('doctor.license.edit'), 'Upload renewed licence');
            }
            if ($doctor->phone && Sms::enabled()) {
                Notifier::sms($doctor->phone, "{$clinic}: you may keep working until {$date} while your licence is renewed. Upload the renewed licence before then to avoid being blocked.", 'license_grace');
            }
        }, null, true);
    }

    public static function endGrace(User $doctor): void
    {
        $doctor->doctorProfile->forceFill([
            'license_grace_until' => null,
            'license_grace_reason' => null,
            'license_grace_by' => null,
            'license_grace_at' => null,
        ])->save();
    }

    public static function daysLeft(User $doctor): ?int
    {
        $exp = $doctor->doctorProfile?->license_expires_on;

        return $exp ? (int) today()->diffInDays($exp, false) : null;
    }

    /** [label, pill classes] for lists. */
    public static function pill(string $state): array
    {
        return match ($state) {
            'valid' => ['Licence valid', 'bg-emerald-50 text-emerald-700 ring-emerald-600/20'],
            'expiring' => ['Licence expiring', 'bg-amber-50 text-amber-800 ring-amber-600/20'],
            'pending' => ['Licence awaiting verification', 'bg-sky-50 text-sky-700 ring-sky-600/20'],
            'expired' => ['Licence expired', 'bg-rose-50 text-rose-700 ring-rose-600/20'],
            'rejected' => ['Licence rejected', 'bg-rose-50 text-rose-700 ring-rose-600/20'],
            default => ['No licence', 'bg-slate-100 text-slate-600 ring-slate-500/20'],
        };
    }

    /**
     * Store a licence copy. A clinician's own upload waits for an admin to verify it;
     * a copy uploaded by an admin (with Add & edit doctors) is verified straight away.
     */
    public static function submit(User $doctor, UploadedFile $file, array $data, ?User $by = null, ?array $aiReading = null): DoctorLicense
    {
        $path = $file->store('licenses/'.$doctor->id, self::DISK);
        $byAdmin = $by && ! $by->isDoctor() && $by->can('doctors.manage');

        return DB::transaction(function () use ($doctor, $file, $data, $by, $byAdmin, $path, $aiReading) {
            // Any older upload still waiting is replaced by this one.
            DoctorLicense::where('user_id', $doctor->id)->where('status', 'unverified')
                ->update(['status' => 'rejected', 'review_note' => 'Replaced by a newer upload', 'reviewed_at' => now()]);

            $license = DoctorLicense::create([
                'user_id' => $doctor->id,
                'license_number' => $data['registration_number'] ?? $doctor->doctorProfile?->registration_number,
                'file_path' => $path,
                'original_name' => mb_substr($file->getClientOriginalName(), 0, 255),
                'issued_on' => $data['license_issued_on'],
                'expires_on' => $data['license_expires_on'],
                'status' => 'unverified',
                'submitted_by' => $by?->id,
                'ai_reading' => $aiReading,
            ]);

            if ($byAdmin) {
                self::makeCurrent($license, $by);
            }

            return $license;
        });
    }

    /** Verified licence becomes the clinician's current licence. */
    private static function makeCurrent(DoctorLicense $license, User $by, ?string $note = null): void
    {
        $license->update(['status' => 'verified', 'reviewed_by' => $by->id, 'reviewed_at' => now(), 'review_note' => $note]);

        $license->user->doctorProfile()->updateOrCreate(['user_id' => $license->user_id], array_filter([
            'registration_number' => $license->license_number,
        ]) + [
            'current_license_id' => $license->id,
            'license_issued_on' => $license->issued_on,
            'license_expires_on' => $license->expires_on,
            'license_status' => 'verified',
            'license_reminded_days' => null,
        ]);
    }

    public static function review(DoctorLicense $license, string $status, ?string $note, User $by): void
    {
        $doctor = $license->user;

        DB::transaction(function () use ($license, $status, $note, $by, $doctor) {
            if ($status === 'verified') {
                self::makeCurrent($license, $by, $note);

                return;
            }

            $license->update(['status' => 'rejected', 'review_note' => $note, 'reviewed_by' => $by->id, 'reviewed_at' => now()]);

            // Revoking the licence they currently work on: they are locked out until a new one is verified.
            $profile = $doctor?->doctorProfile;
            if ($profile && (int) $profile->current_license_id === $license->id) {
                $profile->update(['license_status' => 'rejected']);
            }
        });

        if (! $doctor) {
            return;
        }

        if ($status === 'verified') {
            $ready = $doctor->status === 'active';
            rescue(fn () => Notifier::email(
                $doctor->email,
                'Your practising licence has been verified – '.config('psychoafia.name'),
                "Dear {$doctor->display_name},\n\nThe clinic has verified your practising licence (valid until {$license->expires_on->format('j F Y')}).".($ready
                    ? "\n\nYou can now sign in and continue using the clinical panel."
                    : "\n\nYour account itself is still awaiting approval – you’ll get another email when it is approved."),
                'license_verified',
                actionUrl: $ready ? route('login') : null,
                actionText: $ready ? 'Sign in' : null,
            ), null, true);
        } else {
            rescue(fn () => Notifier::email(
                $doctor->email,
                'Your licence copy needs attention – '.config('psychoafia.name'),
                "Dear {$doctor->display_name},\n\nThe practising licence you uploaded could not be verified.".($note ? "\n\nReason: {$note}" : '')."\n\nPlease sign in and upload a clear copy of your current licence. Until a licence is verified you can’t access your clinical panel.",
                'license_rejected',
                actionUrl: route('doctor.license.edit'),
                actionText: 'Upload licence',
            ), null, true);
        }
    }

    /** Streams the file (caller must authorise). */
    public static function download(DoctorLicense $license)
    {
        abort_unless(Storage::disk(self::DISK)->exists($license->file_path), 404);

        return Storage::disk(self::DISK)->response($license->file_path, $license->original_name ?: basename($license->file_path), [
            'Cache-Control' => 'private, no-store',
            'X-Content-Type-Options' => 'nosniff',
        ]);
    }

    /** Daily: remind clinicians before expiry and on expiry; tell the clinic about expiries. */
    public static function sendReminders(): int
    {
        if (! self::enabled()) {
            return 0;
        }

        $thresholds = collect(explode(',', (string) config('psychoafia.licenses.reminder_days', '30,14,7,1')))
            ->map(fn ($d) => (int) trim($d))->filter(fn ($d) => $d > 0)->unique()->sortDesc()->values();
        $max = max($thresholds->first() ?? 30, 0);
        $sent = 0;
        $expiredNames = [];

        User::role('doctor')->where('status', 'active')
            ->whereHas('doctorProfile', fn ($q) => $q->where('license_status', 'verified')->whereNotNull('license_expires_on')->whereDate('license_expires_on', '<=', today()->addDays($max)))
            ->with('doctorProfile')
            ->each(function (User $doctor) use ($thresholds, &$sent, &$expiredNames) {
                $p = $doctor->doctorProfile;
                $days = (int) today()->diffInDays($p->license_expires_on, false);
                $last = $p->license_reminded_days;

                if ($days < 0) {
                    if ($last === -1) return; // expired notice already sent
                    $due = -1;
                    $expiredNames[] = $doctor->display_name.' (expired '.$p->license_expires_on->format('j M Y').')';
                } else {
                    $due = $thresholds->filter(fn ($t) => $days <= $t)->min();
                    if ($due === null || ($last !== null && $last <= $due)) return; // nothing due, or this one already sent
                }

                if (self::notify($doctor, $days)) $sent++;
                $p->forceFill(['license_reminded_days' => $due])->save();
            });

        if ($expiredNames) {
            rescue(fn () => Notifier::staff(
                'Clinician licence expired: '.count($expiredNames),
                "These clinicians’ practising licences have expired. They can’t use the clinical panel or receive bookings until they upload a renewed licence:\n\n- ".implode("\n- ", $expiredNames),
                actionUrl: route('admin.doctors.index', ['license' => 'expired']),
            ), null, true);
        }

        return $sent;
    }

    public static function notify(User $doctor, int $days): bool
    {
        $cfg = config('psychoafia.notify.license_expiry');
        $p = $doctor->doctorProfile;
        $vars = [
            'doctor' => $doctor->display_name,
            'clinic' => config('psychoafia.name'),
            'expiry_date' => $p->license_expires_on->format('j M Y'),
            'days_left' => max(0, $days),
            'license_number' => $p->registration_number ?: '—',
            'status_text' => $days < 0 ? 'has expired' : ($days === 0 ? 'expires today' : "expires in {$days} ".($days === 1 ? 'day' : 'days')),
            'link' => route('doctor.license.edit'),
        ];
        $ok = false;
        if (! empty($cfg['email']) && $doctor->email) {
            $ok = Notifier::email($doctor->email, Notifier::render($cfg['email_subject'], $vars), Notifier::render($cfg['email_body'], $vars), 'license_expiry',
                actionUrl: $vars['link'], actionText: 'Upload renewed licence') || $ok;
        }
        if (! empty($cfg['sms']) && Sms::enabled() && $doctor->phone) {
            $ok = Notifier::sms($doctor->phone, Notifier::render($cfg['sms_text'], $vars), 'license_expiry') || $ok;
        }

        return $ok;
    }

    /** Fallback for PCs without the scheduler (first dashboard visit each day). */
    public static function runDailyFallback(): void
    {
        if (\Illuminate\Support\Facades\Cache::add('psychoafia:license-reminders:'.today()->toDateString(), true, now()->endOfDay())) {
            rescue(fn () => self::sendReminders(), null, true);
        }
    }
}
