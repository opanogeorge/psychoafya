<?php

namespace App\Http\Controllers;

use App\Models\PartnerPharmacy;
use App\Models\Prescription;
use App\Services\PartnerPharmacies;
use App\Support\Counties;
use Illuminate\Http\Request;
use Illuminate\Validation\Rule;

/** The clinician (or clinical staff) sends a prescription to a partner pharmacy near the patient. */
class PrescriptionSendController extends Controller
{
    public function create(Request $request, Prescription $prescription)
    {
        $this->authorizeFor($request, $prescription);
        abort_unless(PartnerPharmacies::enabled(), 404);

        [$county, $town] = PartnerPharmacies::patientLocation($prescription);
        $county = $request->input('county', $county);
        $town = $request->input('town', $town);

        return view('prescriptions.send', [
            'rx' => $prescription->load('appointment.patient.patientProfile', 'pharmacy'),
            'county' => $county,
            'town' => $town,
            'counties' => Counties::ALL,
            'pharmacies' => PartnerPharmacies::nearby($county, $town, $request->input('q')),
            'backUrl' => $this->backUrl($request, $prescription),
        ]);
    }

    public function store(Request $request, Prescription $prescription)
    {
        $this->authorizeFor($request, $prescription);
        abort_unless(PartnerPharmacies::enabled(), 404);

        $data = $request->validate([
            'partner_pharmacy_id' => ['required', Rule::exists('partner_pharmacies', 'id')->where('status', 'approved')],
            'county' => ['nullable', Rule::in(Counties::ALL)],
            'town' => ['nullable', 'string', 'max:80'],
        ], ['partner_pharmacy_id.required' => 'Choose a pharmacy.', 'partner_pharmacy_id.exists' => 'That pharmacy is no longer available.']);

        if (! $prescription->canBeSent()) {
            return redirect($this->backUrl($request, $prescription))->with('error', 'This prescription can’t be sent – it is no longer valid, or the pharmacy is already preparing it.');
        }

        $pharmacy = PartnerPharmacy::findOrFail($data['partner_pharmacy_id']);
        abort_unless($pharmacy->canReceive(), 422, 'This pharmacy’s licence has expired.');

        PartnerPharmacies::send($prescription, $pharmacy, $data['county'] ?? null, $data['town'] ?? null, $request->user());

        return redirect($this->backUrl($request, $prescription))
            ->with('status', "Prescription {$prescription->code} sent to {$pharmacy->name}, {$pharmacy->town}. The pharmacy and the patient have been notified.");
    }

    /** Take it back from the pharmacy (e.g. the patient wants to buy elsewhere). */
    public function withdraw(Request $request, Prescription $prescription)
    {
        $this->authorizeFor($request, $prescription);
        if ($prescription->status === 'valid' && $prescription->partner_pharmacy_id) {
            $pharmacy = $prescription->pharmacy;
            $name = $pharmacy?->name;
            $prescription->update(['partner_pharmacy_id' => null, 'pharmacy_status' => null, 'pharmacy_note' => null, 'sent_at' => null, 'pharmacy_updated_at' => now()]);
            if ($pharmacy) {
                PartnerPharmacies::withdrawn($prescription->load('appointment.patient'), $pharmacy);
            }

            return back()->with('status', "Prescription {$prescription->code} withdrawn from {$name}. The pharmacy and the patient have been told by SMS and email.");
        }

        return back();
    }

    private function authorizeFor(Request $request, Prescription $rx): void
    {
        $u = $request->user();
        $a = $rx->appointment;
        $allowed = ($u->isDoctor() && (int) $a?->doctor_id === (int) $u->id)
            || ($u->canAccessAdmin() && $u->can('appointments.clinical_notes'));
        abort_unless($allowed, 404);
    }

    private function backUrl(Request $request, Prescription $rx): string
    {
        return $request->user()->isDoctor()
            ? route('doctor.appointments.show', $rx->appointment_id)
            : route('admin.appointments.show', $rx->appointment_id);
    }
}
