<?php

namespace App\Http\Controllers;

use App\Models\Prescription;
use App\Services\Prescriptions;
use Illuminate\Http\Request;

/** Public pharmacist verification of one-time prescriptions, and the printable copy. */
class PrescriptionController extends Controller
{
    public function verify(Request $request)
    {
        if ($request->filled('code')) {
            return redirect()->route('rx.show', Prescriptions::normalise($request->input('code')));
        }

        return view('prescriptions.verify');
    }

    public function show(string $code)
    {
        $rx = Prescription::with('appointment', 'prescriber.doctorProfile')->where('code', Prescriptions::normalise($code))->first();
        if (! $rx) {
            return view('prescriptions.verify', ['notFound' => $code]);
        }
        $rx->increment('views');

        return view('prescriptions.check', ['rx' => $rx]);
    }

    public function dispense(Request $request, string $code)
    {
        $rx = Prescription::where('code', Prescriptions::normalise($code))->firstOrFail();
        $data = $request->validate([
            'pharmacist_name' => ['required', 'string', 'max:120'],
            'pharmacy_name' => ['required', 'string', 'max:150'],
            'pharmacy_contact' => ['nullable', 'string', 'max:60'],
            'pharmacist_reg_no' => ['nullable', 'string', 'max:40'],
            'dispense_note' => ['nullable', 'string', 'max:255'],
            'confirm' => ['accepted'],
        ], ['confirm.accepted' => 'Tick the box to confirm you have dispensed this prescription.']);

        if (! Prescriptions::dispense($rx, $data, $request->ip())) {
            return redirect()->route('rx.show', $rx->code)->with('error', 'This prescription is no longer valid – it was already dispensed, cancelled or has expired.');
        }

        return redirect()->route('rx.show', $rx->code)->with('status', 'Recorded. This prescription is now cancelled and cannot be dispensed again.');
    }

    /** Printable copy via the signed link in the patient's email. */
    public function printSigned(string $code)
    {
        return $this->printView(Prescription::where('code', $code)->firstOrFail());
    }

    /** Printable copy for signed-in staff / the patient. */
    public function printAuth(Request $request, Prescription $prescription)
    {
        $u = $request->user();
        $a = $prescription->appointment;
        $allowed = ($u->isDoctor() && (int) $a->doctor_id === (int) $u->id)
            || (! $u->isDoctor() && ! $u->isPatient() && $u->can('appointments.clinical_notes'))
            || ($u->isPatient() && (int) $a->user_id === (int) $u->id);
        abort_unless($allowed, 404);

        return $this->printView($prescription);
    }

    private function printView(Prescription $rx)
    {
        return view('prescriptions.print', ['rx' => $rx->load('appointment.patient.patientProfile', 'prescriber.doctorProfile', 'record')]);
    }
}
