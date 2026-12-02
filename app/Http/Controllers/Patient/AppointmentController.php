<?php

namespace App\Http\Controllers\Patient;

use App\Http\Controllers\Controller;
use App\Models\Appointment;
use App\Services\Notifier;
use Illuminate\Http\Request;

class AppointmentController extends Controller
{
    public function index(Request $request)
    {
        $appointments = $request->user()->appointments()
            ->with(['service', 'doctor.doctorProfile'])
            ->when($request->filled('status'), fn ($q) => $q->where('status', $request->status))
            ->latest()
            ->paginate(15)
            ->withQueryString();

        return view('patient.appointments.index', compact('appointments'));
    }

    public function show(Request $request, Appointment $appointment)
    {
        $this->authorizeOwner($request, $appointment);

        $appointment->load(['service', 'doctor.doctorProfile', 'payments', 'clinicalRecord']);

        return view('patient.appointments.show', compact('appointment'));
    }

    /** The medication plan the clinician shared (never the clinical notes). */
    public function plan(Request $request, Appointment $appointment)
    {
        $this->authorizeOwner($request, $appointment);
        $record = $appointment->clinicalRecord;
        abort_unless($record && $record->isSigned() && $record->plan_sent_at, 404);

        return view('clinical.plan', [
            'record' => $record->load('appointment.service', 'appointment.patient.patientProfile', 'doctor.doctorProfile'),
            'back' => route('patient.appointments.show', $appointment),
            'sendUrl' => null,
        ]);
    }

    public function cancel(Request $request, Appointment $appointment)
    {
        $this->authorizeOwner($request, $appointment);

        abort_unless($appointment->canBeCancelledByPatient(), 403, 'This appointment can no longer be cancelled online. Please call the clinic.');

        $data = $request->validate([
            'cancellation_reason' => ['nullable', 'string', 'max:255'],
        ]);

        $appointment->update([
            'status' => 'cancelled',
            'cancelled_at' => now(),
            'cancellation_reason' => $data['cancellation_reason'] ?? 'Cancelled by patient',
        ]);

        $wasDraft = $appointment->finalized_at === null;

        // Unpaid drafts were never sent to the clinic, so there's nobody to tell.
        if (! $wasDraft) Notifier::staff(
            "Patient cancelled {$appointment->reference}",
            "{$appointment->full_name} cancelled appointment {$appointment->reference}.\nReason: {$appointment->cancellation_reason}",
            $appointment,
            route('admin.appointments.show', $appointment),
        );

        return redirect()
            ->route('patient.appointments.show', $appointment)
            ->with('status', "Appointment {$appointment->reference} has been cancelled.");
    }

    /** Patients can only ever see their own appointments. */
    private function authorizeOwner(Request $request, Appointment $appointment): void
    {
        abort_unless((int) $appointment->user_id === (int) $request->user()->id, 404);
    }
}
