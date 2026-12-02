<?php

namespace App\Services;

use App\Models\ClinicalRecord;
use App\Models\Prescription;
use App\Models\User;
use App\Support\Clinical;
use Illuminate\Support\Facades\URL;
use Illuminate\Support\Str;

/** One-time prescriptions: issued at sign-off, verified and cancelled by the dispensing pharmacist. */
class Prescriptions
{
    public static function enabled(): bool
    {
        return (bool) config('psychoafia.prescriptions.enabled', true);
    }

    /** Issue (or re-issue) the one-time prescription for a signed record. */
    public static function issue(ClinicalRecord $record, ?User $by): ?Prescription
    {
        if (! self::enabled() || empty($record->prescriptions)) {
            return null;
        }

        $items = collect($record->prescriptions)->map(fn ($p) => [
            'drug' => $p['drug'] ?? '',
            'dose' => $p['dose'] ?? '',
            'frequency' => Clinical::FREQUENCIES[$p['frequency'] ?? ''][1] ?? '',
            'frequency_code' => Clinical::FREQUENCIES[$p['frequency'] ?? ''][0] ?? '',
            'route' => Clinical::ROUTES[$p['route'] ?? ''] ?? '',
            'duration' => $p['duration'] ?? '',
            'quantity' => $p['quantity'] ?? null,
            'unit' => $p['unit'] ?? null,
            'instructions' => $p['instructions'] ?? '',
            'supplied' => (int) ($p['dispensed'] ?? 0) > 0 ? (int) $p['dispensed'] : null, // already given at the clinic
        ])->filter(fn ($i) => $i['drug'] !== '')->values()->all();

        if (! $items) {
            return null;
        }

        // A re-issue cancels the previous valid one.
        Prescription::where('clinical_record_id', $record->id)->where('status', 'valid')
            ->update(['status' => 'cancelled', 'cancel_reason' => 'Replaced by a new prescription', 'cancelled_by' => $by?->id]);

        return Prescription::create([
            'code' => self::newCode(),
            'clinical_record_id' => $record->id,
            'appointment_id' => $record->appointment_id,
            'prescriber_id' => $record->signed_by ?? $by?->id,
            'items' => $items,
            'issued_at' => now(),
            'expires_at' => now()->addDays(max(1, (int) config('psychoafia.prescriptions.valid_days', 30)))->endOfDay(),
        ]);
    }

    /** e.g. RX-7K3M-Q9TD (no 0/O/1/I to avoid misreading). */
    public static function newCode(): string
    {
        $alphabet = '23456789ABCDEFGHJKLMNPQRSTUVWXYZ';
        do {
            $raw = '';
            for ($i = 0; $i < 8; $i++) {
                $raw .= $alphabet[random_int(0, strlen($alphabet) - 1)];
            }
            $code = 'RX-'.substr($raw, 0, 4).'-'.substr($raw, 4);
        } while (Prescription::where('code', $code)->exists());

        return $code;
    }

    public static function normalise(string $code): string
    {
        $c = strtoupper(preg_replace('/[^A-Za-z0-9]/', '', $code));
        if (str_starts_with($c, 'RX')) {
            $c = substr($c, 2);
        }

        return strlen($c) === 8 ? 'RX-'.substr($c, 0, 4).'-'.substr($c, 4) : 'RX-'.$c;
    }

    /** The pharmacist confirms dispensing – the prescription can never be used again. */
    public static function dispense(Prescription $rx, array $data, ?string $ip): bool
    {
        $updated = Prescription::whereKey($rx->id)->where('status', 'valid')->where('expires_at', '>', now())->update([
            'status' => 'dispensed',
            'dispensed_at' => now(),
            'pharmacist_name' => $data['pharmacist_name'],
            'pharmacy_name' => $data['pharmacy_name'],
            'pharmacy_contact' => $data['pharmacy_contact'] ?? null,
            'pharmacist_reg_no' => $data['pharmacist_reg_no'] ?? null,
            'dispense_note' => $data['dispense_note'] ?? null,
            'dispense_ip' => $ip,
            'updated_at' => now(),
        ]);

        return $updated === 1;
    }

    public static function cancel(Prescription $rx, User $by, string $reason): void
    {
        if ($rx->status === 'valid') {
            $rx->update(['status' => 'cancelled', 'cancelled_by' => $by->id, 'cancel_reason' => $reason]);
        }
    }

    /** Printable copy link that works without logging in (for the patient's email/SMS). */
    public static function printUrl(Prescription $rx): string
    {
        return URL::signedRoute('rx.print', ['code' => $rx->code], now()->addDays((int) config('psychoafia.prescriptions.valid_days', 30) + 30));
    }

    public static function verifyUrl(): string
    {
        return route('rx.verify');
    }

    /** Partly hidden name for the public verification page, e.g. "Jane W. O." */
    public static function maskedName(string $name): string
    {
        $parts = preg_split('/\s+/', trim($name)) ?: [];

        return trim(($parts[0] ?? '').' '.collect(array_slice($parts, 1))->map(fn ($p) => Str::upper(mb_substr($p, 0, 1)).'.')->implode(' '));
    }
}
