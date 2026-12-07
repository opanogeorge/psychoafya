<?php

namespace App\Services;

use App\Models\PartnerPharmacy;
use App\Models\Prescription;
use App\Models\User;
use App\Support\Counties;
use Illuminate\Support\Collection;
use Illuminate\Support\Str;

/**
 * Partner pharmacies: finding ones near the patient, sending a prescription,
 * and the pharmacy's progress (accepted → ready → dispensed, or unavailable).
 */
class PartnerPharmacies
{
    /** Email AND SMS to a pharmacy (falls back to its sign-in email). */
    public static function toPharmacy(PartnerPharmacy $p, string $subject, string $body, string $sms, string $event, $appointment = null, ?string $url = null, ?string $urlText = null): void
    {
        if ($email = $p->email ?: $p->user?->email) {
            Notifier::email($email, $subject, $body, $event, $appointment, $url, $urlText);
        }
        if (Sms::enabled() && $p->phone) {
            Notifier::sms($p->phone, $sms, $event, $appointment);
        }
    }

    /** Email AND SMS to the patient of an appointment. */
    public static function toPatient($a, string $subject, string $body, string $sms, string $event): void
    {
        if (! $a) {
            return;
        }
        if ($email = $a->email ?: $a->patient?->email) {
            Notifier::email($email, $subject, "Hello {$a->full_name},\n\n".$body, $event, $a, $a->user_id ? route('patient.appointments.show', $a) : null, 'View appointment');
        }
        if (Sms::enabled() && $a->phone) {
            Notifier::sms($a->phone, $sms, $event, $a);
        }
    }

    public static function enabled(): bool
    {
        return (bool) config('psychoafia.pharmacies.enabled', true) && Prescriptions::enabled();
    }

    /**
     * Approved pharmacies, nearest first:
     * same town → same county → neighbouring counties → everywhere else.
     *
     * @return Collection<int, PartnerPharmacy> each with ->distance_rank (0–3) and ->distance_label
     */
    public static function nearby(?string $county, ?string $town, ?string $search = null): Collection
    {
        $neighbours = Counties::near($county);
        $town = Str::lower(trim((string) $town));

        return PartnerPharmacy::approved()
            ->where(fn ($q) => $q->whereNull('licence_expires_on')->orWhere('licence_expires_on', '>=', today()))
            ->when($search, function ($q) use ($search) {
                $t = '%'.$search.'%';
                $q->where(fn ($w) => $w->where('name', 'like', $t)->orWhere('town', 'like', $t)->orWhere('county', 'like', $t)->orWhere('address', 'like', $t));
            })
            ->withCount(['prescriptions as served_count' => fn ($q) => $q->where('status', 'dispensed')])
            ->get()
            ->each(function (PartnerPharmacy $p) use ($county, $town, $neighbours) {
                $sameTown = $town !== '' && ($p->county === $county || ! $county)
                    && (Str::contains(Str::lower($p->town), $town) || Str::contains($town, Str::lower($p->town)));
                [$p->distance_rank, $p->distance_label] = match (true) {
                    $sameTown => [0, 'Same town'],
                    $county && $p->county === $county => [1, 'Same county'],
                    in_array($p->county, $neighbours, true) => [2, 'Neighbouring county'],
                    default => [3, 'Further away'],
                };
            })
            ->sortBy([['distance_rank', 'asc'], ['served_count', 'desc'], ['name', 'asc']])
            ->values();
    }

    /** Where the patient is: what was used last time, else the patient's profile. */
    public static function patientLocation(Prescription $rx): array
    {
        if ($rx->patient_county) {
            return [$rx->patient_county, $rx->patient_town];
        }
        $pp = $rx->appointment?->patient?->patientProfile;

        $last = Prescription::whereNotNull('patient_county')
            ->whereHas('appointment', fn ($q) => $q->where('phone', $rx->appointment?->phone))
            ->latest('id')->first(['patient_county', 'patient_town']);

        return [$pp?->county ?? $last?->patient_county, $pp?->town ?? $last?->patient_town];
    }

    /** Send (or re-send) a prescription to a partner pharmacy and tell the pharmacy and the patient. */
    public static function send(Prescription $rx, PartnerPharmacy $pharmacy, ?string $county, ?string $town, User $by): void
    {
        $previous = $rx->pharmacy;

        $rx->update([
            'partner_pharmacy_id' => $pharmacy->id,
            'patient_county' => $county,
            'patient_town' => $town,
            'sent_at' => now(),
            'sent_by' => $by->id,
            'pharmacy_status' => 'sent',
            'pharmacy_note' => null,
            'pharmacy_updated_at' => now(),
        ]);

        // Remember where the patient lives for next time.
        if ($county && ($patient = $rx->appointment?->patient) && $patient->isPatient()) {
            $patient->patientProfile()->updateOrCreate([], array_filter(['county' => $county, 'town' => $town]));
        }

        $rx->load('appointment', 'prescriber');
        $a = $rx->appointment;
        $items = count($rx->dispensableItems());
        $clinic = config('psychoafia.name');

        // The pharmacy
        self::toPharmacy($pharmacy, "New prescription {$rx->code} from {$clinic}",
            "A prescription from {$clinic} has been sent to {$pharmacy->name}.\n\n"
            ."Prescription: {$rx->code}\nPatient: {$a?->full_name}\nPhone: {$a?->phone}\nItems: {$items}\nPrescriber: ".($rx->prescriber?->display_name ?? '—')
            ."\nValid until: ".$rx->expires_at->format('j M Y')
            ."\n\nOpen it in your pharmacy portal to accept it, mark it ready for collection, or tell us if you can't supply it.",
            "{$clinic}: new prescription {$rx->code} for {$a?->full_name} ({$items} item(s)). Log in to your pharmacy portal to process it: ".route('pharmacy.prescriptions.show', $rx),
            'pharmacy_rx', $a, route('pharmacy.prescriptions.show', $rx), 'Open prescription');

        // The pharmacy it was taken away from
        if ($previous && $previous->id !== $pharmacy->id) {
            self::toPharmacy($previous, "Prescription {$rx->code} moved to another pharmacy",
                "Prescription {$rx->code} for {$a?->full_name} has been sent to another pharmacy. Please do not prepare or dispense it.",
                "{$clinic}: prescription {$rx->code} ({$a?->full_name}) has moved to another pharmacy. Please do not dispense it.",
                'pharmacy_rx', $a);
        }

        // The patient
        $where = $pharmacy->name.', '.$pharmacy->town.($pharmacy->address ? ' ('.$pharmacy->address.')' : '');
        self::toPatient($a, "Your prescription has been sent to {$pharmacy->name}",
            "Your prescription {$rx->code} has been sent to:\n\n{$pharmacy->name}\n{$pharmacy->location}".($pharmacy->address ? "\n{$pharmacy->address}" : '')."\nTel: {$pharmacy->phone}".($pharmacy->opening_hours ? "\nOpen: {$pharmacy->opening_hours}" : '').($pharmacy->delivers ? "\nThis pharmacy delivers – call them to arrange." : '')
            ."\n\nThe pharmacy will prepare your medicines. We'll let you know when they are ready for collection. Please carry your ID or the prescription code.",
            "{$clinic}: your prescription {$rx->code} has been sent to {$where}. Tel {$pharmacy->phone}. We'll text you when it's ready.",
            'pharmacy_rx_patient');
    }

    /** Taken back from the pharmacy – tell the pharmacy and the patient. */
    public static function withdrawn(Prescription $rx, PartnerPharmacy $pharmacy): void
    {
        $a = $rx->appointment;
        $clinic = config('psychoafia.name');
        self::toPharmacy($pharmacy, "Prescription {$rx->code} withdrawn",
            "The clinic has withdrawn prescription {$rx->code} for {$a?->full_name}. Please do not prepare or dispense it.",
            "{$clinic}: prescription {$rx->code} ({$a?->full_name}) has been withdrawn. Please do not dispense it.",
            'pharmacy_rx', $a);
        self::toPatient($a, 'Your prescription is no longer with '.$pharmacy->name,
            "Your prescription {$rx->code} is no longer with {$pharmacy->name}. You can take the code to any pharmacy, or the clinic will tell you where it has been sent.",
            "{$clinic}: your prescription {$rx->code} is no longer at {$pharmacy->name}. Use the code at any pharmacy or call the clinic.",
            'pharmacy_rx_patient');
    }

    /** Dispensed at the partner pharmacy – confirm to the patient. */
    public static function dispensed(Prescription $rx): void
    {
        $rx->load('appointment', 'pharmacy');
        $p = $rx->pharmacy;
        $clinic = config('psychoafia.name');
        self::toPatient($rx->appointment, 'Your medicines have been dispensed',
            "Your prescription {$rx->code} was dispensed by {$p?->name} on ".now()->format('j M Y, g:i a').". It can't be used again.\n\nIf you did not collect these medicines, please call the clinic straight away.",
            "{$clinic}: prescription {$rx->code} dispensed at {$p?->name}. If this wasn't you, call the clinic.",
            'pharmacy_rx_dispensed');
    }

    /** The pharmacy updates its progress. $status: accepted | ready | unavailable */
    public static function setStatus(Prescription $rx, string $status, ?string $note): void
    {
        $rx->update(['pharmacy_status' => $status, 'pharmacy_note' => $note, 'pharmacy_updated_at' => now()]);
        $rx->load('appointment', 'pharmacy', 'prescriber');
        $a = $rx->appointment;
        $p = $rx->pharmacy;
        $clinic = config('psychoafia.name');

        if ($status === 'ready') {
            self::toPatient($a, 'Your medicines are ready for collection',
                "Your prescription {$rx->code} is ready for collection at {$p->name}, {$p->location}.".($p->address ? "\n{$p->address}" : '')."\nTel: {$p->phone}".($p->opening_hours ? "\nOpen: {$p->opening_hours}" : '').($note ? "\n\nNote from the pharmacy: {$note}" : ''),
                "{$clinic}: your medicines ({$rx->code}) are ready for collection at {$p->name}, {$p->town}. Tel {$p->phone}.".($note ? ' '.$note : ''),
                'pharmacy_rx_ready');
        }

        if ($status === 'unavailable') {
            $msg = "{$p->name} ({$p->town}) can't supply prescription {$rx->code} for {$a?->full_name}.".($note ? "\nReason: {$note}" : '')."\n\nPlease send it to another pharmacy.";
            $sms = "{$clinic}: {$p->name} can't supply {$rx->code} ({$a?->full_name})".($note ? ': '.$note : '').'. Please send it to another pharmacy.';
            if ($doc = $rx->prescriber) {
                if ($doc->email) {
                    Notifier::email($doc->email, "Pharmacy can't supply {$rx->code}", $msg, 'pharmacy_rx_unavailable', $a, route('rx.send', $rx), 'Send to another pharmacy');
                }
                if (Sms::enabled() && $doc->phone) {
                    Notifier::sms($doc->phone, $sms, 'pharmacy_rx_unavailable', $a);
                }
            }
            Notifier::staff("Pharmacy can't supply {$rx->code}", $msg, $a, route('rx.send', $rx), sms: true);
            self::toPatient($a, "{$p->name} can't supply your prescription",
                "{$p->name} is unable to supply your prescription {$rx->code}".($note ? " ({$note})" : '').". The clinic will send it to another pharmacy and let you know – or you can call us.",
                "{$clinic}: {$p->name} can't supply your prescription {$rx->code}. The clinic will send it to another pharmacy – or call us.",
                'pharmacy_rx_unavailable');
        }
    }

    /** Approve / reject / suspend – keeps the login account in step. */
    public static function review(PartnerPharmacy $pharmacy, string $status, ?string $note, User $by): void
    {
        $pharmacy->forceFill(['status' => $status, 'review_note' => $note, 'reviewed_by' => $by->id, 'reviewed_at' => now()])->save();

        if ($u = $pharmacy->user) {
            $u->status = $status === 'approved' ? 'active' : ($status === 'pending' ? 'pending' : 'suspended');
            $u->save();
        }

        $clinic = config('psychoafia.name');
        match ($status) {
            'approved' => self::toPharmacy($pharmacy, "{$pharmacy->name} is now a {$clinic} partner pharmacy",
                "Hello {$pharmacy->pharmacist_name},\n\nYour application has been approved. Our clinicians can now send prescriptions for patients near {$pharmacy->town} to {$pharmacy->name}.\n\nLog in to your pharmacy portal to see prescriptions sent to you, mark them ready for collection and record dispensing. You'll also get an email and SMS for each new prescription.",
                "{$clinic}: {$pharmacy->name} is approved as a partner pharmacy. Log in at ".route('login')." with your email to receive prescriptions.",
                'pharmacy_review', null, route('login'), 'Log in'),
            'rejected' => self::toPharmacy($pharmacy, "Your {$clinic} partner pharmacy application",
                "Hello {$pharmacy->pharmacist_name},\n\nThank you for applying. We are unable to approve {$pharmacy->name} at this time.".($note ? "\n\nReason: {$note}" : '')."\n\nYou are welcome to contact the clinic if you have questions.",
                "{$clinic}: we are unable to approve {$pharmacy->name} as a partner pharmacy at this time.".($note ? ' Reason: '.$note : '').' Check your email for details.',
                'pharmacy_review'),
            'suspended' => self::toPharmacy($pharmacy, "{$pharmacy->name}: partner pharmacy access suspended",
                "Hello {$pharmacy->pharmacist_name},\n\nYour partner pharmacy account has been suspended and you will not receive new prescriptions.".($note ? "\n\nReason: {$note}" : '')."\n\nPlease contact the clinic.",
                "{$clinic}: {$pharmacy->name}'s partner pharmacy access has been suspended.".($note ? ' Reason: '.$note : '').' Please contact the clinic.',
                'pharmacy_review'),
            default => null,
        };
    }

    /** Application received – acknowledge to the pharmacy. */
    public static function applicationReceived(PartnerPharmacy $pharmacy): void
    {
        $clinic = config('psychoafia.name');
        self::toPharmacy($pharmacy, "We've received your partner pharmacy application",
            "Hello {$pharmacy->pharmacist_name},\n\nThank you for applying to become a {$clinic} partner pharmacy. We'll check the premises licence for {$pharmacy->name} and let you know by email and SMS once it's approved. You can then sign in with the email and password you chose.",
            "{$clinic}: we've received the partner pharmacy application for {$pharmacy->name}. We'll text and email you once it's approved.",
            'pharmacy_review');
    }
}
