<?php

namespace App\Http\Controllers\Doctor;

use App\Http\Controllers\Controller;
use App\Models\Appointment;
use App\Services\Notifier;
use App\Services\VideoSession;
use App\Services\Zoom;
use Illuminate\Http\Request;
use Illuminate\Validation\Rule;

class AppointmentController extends Controller
{
    public function index(Request $request)
    {
        $doctor = $request->user();

        $appointments = Appointment::submitted()->with('service')
            ->where('doctor_id', $doctor->id)
            ->when($request->filled('status'), fn ($q) => $q->where('status', $request->status))
            ->when($request->input('when') === 'today', fn ($q) => $q->whereDate('confirmed_for', today()))
            ->when($request->input('when') === 'upcoming', fn ($q) => $q->where('confirmed_for', '>=', now()))
            ->when($request->filled('q'), function ($q) use ($request) {
                $term = '%'.$request->q.'%';
                $q->where(fn ($w) => $w->where('full_name', 'like', $term)
                    ->orWhere('phone', 'like', $term)
                    ->orWhere('reference', 'like', $term));
            })
            ->orderByRaw("CASE WHEN triage_level IS NOT NULL AND triage_level <= 2 AND status IN ('pending','confirmed') THEN triage_level ELSE 9 END")
            ->orderByRaw("CASE WHEN is_express = 1 AND status = 'pending' THEN 0 ELSE 1 END")
            ->orderByRaw('confirmed_for IS NULL, confirmed_for ASC')
            ->orderByDesc('created_at')
            ->paginate(20)
            ->withQueryString();

        return view('doctor.appointments.index', compact('appointments'));
    }

    public function show(Request $request, Appointment $appointment)
    {
        $this->authorizeAccess($request, $appointment);

        $appointment->load(['service', 'patient.patientProfile', 'latestTriage.nurse', 'clinicalRecord', 'prescription']);

        // Earlier visits by the same patient with this doctor (by account or phone).
        $history = Appointment::submitted()->with('service', 'clinicalRecord')
            ->where('doctor_id', $request->user()->id)
            ->whereKeyNot($appointment->id)
            ->where(fn ($q) => $q->where('phone', $appointment->phone)
                ->when($appointment->user_id, fn ($w) => $w->orWhere('user_id', $appointment->user_id)))
            ->latest()
            ->limit(10)
            ->get();

        $screenings = $appointment->user_id
            ? \App\Models\SelfScreening::where('user_id', $appointment->user_id)->whereNotNull('shared_at')->latest()->limit(10)->get()
            : collect();

        $candidates = (int) $appointment->doctor_id === (int) $request->user()->id
            ? \App\Services\AppointmentTransfers::candidates($appointment, $request->user()->id)
            : collect();
        $appointment->load('transfers.fromDoctor.doctorProfile', 'transfers.toDoctor.doctorProfile');

        return view('doctor.appointments.show', compact('appointment', 'history', 'screenings', 'candidates'));
    }

    public function update(Request $request, Appointment $appointment)
    {
        $this->authorizeAccess($request, $appointment, mustBeAssigned: true);

        // The form sends a date and a time slot; combine them.
        $request->merge(['confirmed_for' => $request->filled('confirmed_date') && $request->filled('confirmed_time')
            ? $request->input('confirmed_date').' '.$request->input('confirmed_time')
            : null]);

        $data = $request->validate([
            'status' => ['required', Rule::in(array_keys(Appointment::STATUSES))],
            'confirmed_for' => ['nullable', 'date', Rule::requiredIf($request->status === 'confirmed')],
            'doctor_notes' => ['nullable', 'string', 'max:5000'],
            'mode' => ['required', Rule::in(array_keys(config('psychoafia.modes')))],
            'meeting_join_url' => ['nullable', 'url', 'max:1000'],
            'meeting_password' => ['nullable', 'string', 'max:32'],
        ], [
            'confirmed_for.required' => 'Choose the date and time before confirming.',
        ]);

        $old = [$appointment->status, $appointment->confirmed_for?->copy(), $appointment->mode];
        $manualLink = [$data['meeting_join_url'] ?? null, $data['meeting_password'] ?? null];
        unset($data['meeting_join_url'], $data['meeting_password']);

        if ($data['status'] === 'cancelled' && $appointment->status !== 'cancelled') {
            $data['cancelled_at'] = now();
            $data['cancellation_reason'] = 'Cancelled by clinician';
        }

        $event = null;
        if ($data['status'] === 'cancelled' && $appointment->status !== 'cancelled') {
            $event = 'cancelled';
        } elseif ($data['status'] === 'confirmed') {
            $newTime = filled($data['confirmed_for'] ?? null) ? \Illuminate\Support\Carbon::parse($data['confirmed_for']) : null;
            if ($appointment->status !== 'confirmed' || $data['mode'] !== $appointment->mode || ($newTime && ! $newTime->equalTo($appointment->confirmed_for))) {
                $event = 'confirmed';
            }
        }

        // Workload: clerked = clinical notes taken (or ticked); seen = marked completed.
        $doctorId = $request->user()->id;
        if (! $appointment->clerked_at && ($request->boolean('clerked') || filled($data['doctor_notes'] ?? null))) {
            $data['clerked_at'] = now();
            $data['clerked_by'] = $doctorId;
        }
        if ($data['status'] === 'completed' && $appointment->status !== 'completed') {
            $data['completed_at'] = now();
            $data['seen_by'] = $doctorId;
        }

        $appointment->update($data);

        if ($appointment->isRemote()) {
            VideoSession::applyManualLink($appointment, ...$manualLink);
        }
        $videoNote = VideoSession::afterChange($appointment, ...$old);

        if ($event && $request->boolean('notify_patient')) {
            Notifier::appointment($appointment->fresh(), $event);
        }

        return redirect()
            ->route('doctor.appointments.show', $appointment)
            ->with('status', trim("Appointment {$appointment->reference} updated. ".$videoNote));
    }

    /** "Start as host": opens Zoom with a fresh host link. */
    public function start(Request $request, Appointment $appointment)
    {
        $this->authorizeAccess($request, $appointment, mustBeAssigned: true);

        $url = Zoom::freshStartUrl($appointment);
        abort_unless($url, 404);

        return redirect()->away($url);
    }

    /** Not available? Hand the patient over to another consultant. */
    public function transfer(Request $request, Appointment $appointment)
    {
        $this->authorizeAccess($request, $appointment, mustBeAssigned: true);

        $data = $request->validate([
            'to_doctor_id' => ['required', Rule::exists('users', 'id')->where('role', 'doctor')->where('status', 'active'), Rule::notIn([$request->user()->id]),
                function ($attr, $value, $fail) {
                    if (! \App\Models\User::whereKey($value)->licensed()->exists()) {
                        $fail('That clinician’s practising licence is not current, so patients can’t be transferred to them.');
                    }
                }],
            'reason' => ['required', 'string', 'max:255'],
        ], [
            'to_doctor_id.required' => 'Choose the clinician to transfer to.',
            'reason.required' => 'Please give a short reason, e.g. “On leave that day”.',
        ]);

        $to = \App\Models\User::with('doctorProfile')->findOrFail($data['to_doctor_id']);
        \App\Services\AppointmentTransfers::transfer($appointment, $to, $request->user(), $data['reason'], $request->boolean('notify_patient'));

        return redirect()->route('doctor.appointments.index')
            ->with('status', "{$appointment->reference} transferred to {$to->display_name}. They’ve been notified.");
    }

    /** "Create / recreate Zoom meeting" button. */
    public function meeting(Request $request, Appointment $appointment)
    {
        $this->authorizeAccess($request, $appointment, mustBeAssigned: true);

        return back()->with('status', VideoSession::recreate($appointment));
    }

    /** Take an unassigned request for one of this doctor's services. */
    public function claim(Request $request, Appointment $appointment)
    {
        $doctor = $request->user();

        abort_unless(
            $appointment->doctor_id === null
            && $appointment->finalized_at !== null
            && $appointment->status === 'pending'
            && $doctor->services()->whereKey($appointment->service_id)->exists(),
            403
        );

        $appointment->update(['doctor_id' => $doctor->id]);

        return redirect()
            ->route('doctor.appointments.show', $appointment)
            ->with('status', "You've taken request {$appointment->reference}. Contact the patient to confirm a time.");
    }

    private function authorizeAccess(Request $request, Appointment $appointment, bool $mustBeAssigned = false): void
    {
        $doctor = $request->user();
        $assigned = (int) $appointment->doctor_id === (int) $doctor->id;

        // Doctors may preview open requests for their services before claiming them.
        $canPreview = ! $mustBeAssigned
            && $appointment->doctor_id === null
            && $appointment->finalized_at !== null
            && $appointment->status === 'pending'
            && $doctor->services()->whereKey($appointment->service_id)->exists();

        abort_unless($assigned || $canPreview, 404);
    }
}
