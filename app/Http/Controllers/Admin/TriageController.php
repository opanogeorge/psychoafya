<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\Appointment;
use App\Services\ClinicalRecords;
use App\Services\TreatmentPlan;
use App\Services\TriageRecorder;
use App\Support\Clinical;
use Illuminate\Http\Request;
use Illuminate\Support\Carbon;

class TriageController extends Controller
{
    /** Today's (or a chosen day's) patients: not yet triaged first, then by urgency. */
    public function index(Request $request)
    {
        \App\Services\ReferralOffers::runFallback();
        $day = rescue(fn () => Carbon::parse($request->input('date', today()->toDateString())), today(), false);

        $base = Appointment::submitted()
            ->with(['service', 'doctor.doctorProfile', 'latestTriage.nurse'])
            ->whereIn('status', ['pending', 'confirmed', 'completed'])
            ->where(fn ($q) => $q->whereDate('confirmed_for', $day)
                ->orWhere(fn ($w) => $w->whereNull('confirmed_for')->whereDate('preferred_date', $day)));

        $waiting = (clone $base)->whereNull('triage_level')->where('status', '!=', 'completed')
            ->orderByDesc('is_express')->orderByRaw('confirmed_for IS NULL, confirmed_for ASC')->get();

        $triaged = (clone $base)->whereNotNull('triage_level')
            ->orderByRaw("CASE WHEN status = 'completed' THEN 1 ELSE 0 END")
            ->priorityFirst()->orderBy('triaged_at')->get();

        $counts = collect(Clinical::TRIAGE)->keys()->mapWithKeys(fn ($l) => [$l => $triaged->where('triage_level', $l)->where('status', '!=', 'completed')->count()]);

        return view('admin.triage.index', compact('day', 'waiting', 'triaged', 'counts'));
    }

    public function create(Appointment $appointment)
    {
        $appointment->load('service', 'triages.nurse', 'patient.patientProfile', 'doctor.doctorProfile');

        return view('clinical.triage', [
            'appointment' => $appointment,
            'action' => route('admin.triage.store', $appointment),
            'back' => url()->previous() !== url()->current() ? url()->previous() : route('admin.triage.index'),
        ]);
    }

    public function store(Request $request, Appointment $appointment)
    {
        [$triage, $note] = TriageRecorder::record($request, $appointment, $request->user());

        return redirect()->route('admin.triage.index')
            ->with('status', trim("{$appointment->full_name} triaged as ".Clinical::triageName($triage->level).'. '.$note));
    }

    /** Read-only clerking record for staff with the clinical-notes permission. */
    public function record(Appointment $appointment)
    {
        $appointment->load('service', 'clinicalRecord.doctor.doctorProfile', 'clinicalRecord.signer', 'latestTriage.nurse');
        abort_unless($appointment->clinicalRecord, 404);

        return view('clinical.record', [
            'record' => $appointment->clinicalRecord,
            'appointment' => $appointment,
            'back' => route('admin.appointments.show', $appointment),
            'editUrl' => null,
            'previous' => ClinicalRecords::forPatient($appointment, $appointment->clinicalRecord->id),
            'previousRoute' => 'admin.appointments.clerking',
        ]);
    }

    public function plan(Appointment $appointment)
    {
        $record = $appointment->clinicalRecord;
        abort_unless($record, 404);

        return view('clinical.plan', [
            'record' => $record->load('appointment.service', 'appointment.patient.patientProfile', 'doctor.doctorProfile'),
            'back' => route('admin.appointments.show', $appointment),
            'sendUrl' => $record->isSigned() ? route('admin.appointments.plan.send', $appointment) : null,
        ]);
    }

    public function sendPlan(Appointment $appointment)
    {
        $record = $appointment->clinicalRecord;
        abort_unless($record && $record->isSigned(), 404);
        [$ok, $note] = TreatmentPlan::send($record);

        return back()->with($ok ? 'status' : 'error', $note);
    }

    /** Reception: the patient has arrived – add them to their clinician's queue. */
    public function checkIn(Appointment $appointment)
    {
        \App\Services\ClinicQueue::checkIn($appointment);

        return back()->with('status', $appointment->full_name.' checked in – now in '.($appointment->doctor?->display_name ?? 'the clinician').'’s queue.');
    }
}
