<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\Appointment;
use App\Models\Service;
use App\Models\User;
use App\Services\Notifier;
use App\Services\VideoSession;
use App\Services\Zoom;
use Illuminate\Http\Request;
use Illuminate\Validation\Rule;

class AppointmentController extends Controller
{
    public function index(Request $request)
    {
        $appointments = Appointment::with(['service', 'doctor.doctorProfile'])
            // Unpaid drafts haven't been sent to the clinic yet – only shown when filtering for them.
            ->when($request->input('payment') === 'draft', fn ($q) => $q->whereNull('finalized_at'), fn ($q) => $q->submitted())
            ->when($request->filled('status'), fn ($q) => $q->where('status', $request->status))
            ->when($request->boolean('express'), fn ($q) => $q->where('is_express', true))
            ->when($request->filled('service'), fn ($q) => $q->where('service_id', $request->service))
            ->when($request->filled('mode'), fn ($q) => $q->where('mode', $request->mode))
            ->when($request->filled('payment') && $request->payment !== 'draft', fn ($q) => $q->where('payment_status', $request->payment))
            ->when($request->input('doctor') === 'none', fn ($q) => $q->whereNull('doctor_id'))
            ->when(is_numeric($request->input('doctor')), fn ($q) => $q->where('doctor_id', $request->doctor))
            ->when($request->filled('q'), function ($q) use ($request) {
                $term = '%'.$request->q.'%';
                $q->where(fn ($w) => $w->where('full_name', 'like', $term)
                    ->orWhere('phone', 'like', $term)
                    ->orWhere('email', 'like', $term)
                    ->orWhere('reference', 'like', $term));
            })
            // Emergency/Urgent triage first, then Express (VIP) requests that still need action.
            ->orderByRaw("CASE WHEN triage_level IS NOT NULL AND triage_level <= 2 AND status IN ('pending','confirmed') THEN triage_level ELSE 9 END")
            ->orderByRaw("CASE WHEN is_express = 1 AND status = 'pending' THEN 0 ELSE 1 END")
            ->latest()
            ->paginate(20)
            ->withQueryString();

        $services = Service::ordered()->get(['id', 'name']);
        $doctors = User::role('doctor')->where('status', 'active')->with('doctorProfile')->orderBy('name')->get();

        return view('admin.appointments.index', compact('appointments', 'services', 'doctors'));
    }

    public function show(Appointment $appointment)
    {
        $appointment->load(['service', 'doctor.doctorProfile', 'patient', 'payments.recorder', 'transfers.fromDoctor.doctorProfile', 'transfers.toDoctor.doctorProfile', 'transfers.by', 'clerkedBy.doctorProfile', 'seenBy.doctorProfile', 'latestTriage.nurse', 'clinicalRecord', 'prescription']);

        // Active doctors, those offering this service listed first.
        $doctors = User::role('doctor')->where('status', 'active')
            ->with(['doctorProfile', 'services:id', 'latestLicense'])
            ->orderBy('name')
            ->get()
            ->sortByDesc(fn ($d) => $d->services->contains('id', $appointment->service_id))
            ->values();

        $history = Appointment::where('phone', $appointment->phone)
            ->whereKeyNot($appointment->id)
            ->latest()
            ->limit(5)
            ->get();

        $screenings = $appointment->user_id && auth()->user()->can('screenings.view')
            ? \App\Models\SelfScreening::where('user_id', $appointment->user_id)->whereNotNull('shared_at')->latest()->limit(10)->get()
            : collect();

        return view('admin.appointments.show', compact('appointment', 'history', 'doctors', 'screenings'));
    }

    public function update(Request $request, Appointment $appointment)
    {
        // The form sends a date and a time slot; combine them.
        $request->merge(['confirmed_for' => $request->filled('confirmed_date') && $request->filled('confirmed_time')
            ? $request->input('confirmed_date').' '.$request->input('confirmed_time')
            : null]);

        $data = $request->validate([
            'status' => ['required', Rule::in(array_keys(Appointment::STATUSES))],
            'doctor_id' => ['nullable', Rule::exists('users', 'id')->where('role', 'doctor'), function ($attr, $value, $fail) use ($appointment) {
                if ($value && (int) $value !== (int) $appointment->doctor_id && ($doc = User::with('doctorProfile')->find($value)) && \App\Services\LicenseTracker::blocks($doc)) {
                    $fail('That clinician’s practising licence is not valid – they can’t be assigned until it is renewed.');
                }
            }],
            'confirmed_for' => ['nullable', 'date', Rule::requiredIf($request->status === 'confirmed')],
            'admin_notes' => ['nullable', 'string', 'max:3000'],
            'mode' => ['required', Rule::in(array_keys(config('psychoafia.modes')))],
            'meeting_join_url' => ['nullable', 'url', 'max:1000'],
            'meeting_password' => ['nullable', 'string', 'max:32'],
        ], [
            'confirmed_for.required' => 'Choose the date and time before marking as confirmed.',
        ]);

        $old = [$appointment->status, $appointment->confirmed_for?->copy(), $appointment->mode];
        $manualLink = [$data['meeting_join_url'] ?? null, $data['meeting_password'] ?? null];
        unset($data['meeting_join_url'], $data['meeting_password']);

        if ($data['status'] === 'cancelled' && $appointment->status !== 'cancelled') {
            $data['cancelled_at'] = now();
            $data['cancellation_reason'] = $appointment->cancellation_reason ?: 'Cancelled by clinic';
        }

        $event = $this->notificationEvent($appointment, $data);

        // Clinician changes go through the transfer log (and notify the new clinician).
        $newDoctorId = $data['doctor_id'] ?? null;
        unset($data['doctor_id']);
        if ((int) $newDoctorId !== (int) $appointment->doctor_id) {
            \App\Services\AppointmentTransfers::transfer(
                $appointment,
                $newDoctorId ? \App\Models\User::with('doctorProfile')->find($newDoctorId) : null,
                $request->user(),
                $request->input('transfer_reason') ?: 'Assigned by '.$request->user()->name,
                $request->boolean('notify_patient'),
            );
        }

        if ($data['status'] === 'completed' && $appointment->status !== 'completed') {
            $data['completed_at'] = now();
            $data['seen_by'] = $appointment->fresh()->doctor_id;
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
            ->route('admin.appointments.show', $appointment)
            ->with('status', trim("Appointment {$appointment->reference} updated. ".$videoNote));
    }

    public function destroy(Appointment $appointment)
    {
        $ref = $appointment->reference;
        $appointment->delete();

        return redirect()->route('admin.appointments.index')->with('status', "Appointment {$ref} deleted.");
    }

    /** Which patient notification (if any) this change should trigger. */
    private function notificationEvent(Appointment $appointment, array $data): ?string
    {
        if ($data['status'] === 'cancelled' && $appointment->status !== 'cancelled') {
            return 'cancelled';
        }

        $newTime = filled($data['confirmed_for'] ?? null) ? \Illuminate\Support\Carbon::parse($data['confirmed_for']) : null;
        $timeChanged = $newTime && (! $appointment->confirmed_for || ! $newTime->equalTo($appointment->confirmed_for));

        $modeChanged = ($data['mode'] ?? $appointment->mode) !== $appointment->mode;

        if ($data['status'] === 'confirmed' && ($appointment->status !== 'confirmed' || $timeChanged || $modeChanged)) {
            return 'confirmed';
        }

        return null;
    }

    /** "Start as host": opens Zoom with a fresh host link. */
    public function start(Request $request, Appointment $appointment)
    {
        $url = Zoom::freshStartUrl($appointment);
        abort_unless($url, 404);

        return redirect()->away($url);
    }

    /** "Create / recreate Zoom meeting" button. */
    public function meeting(Appointment $appointment)
    {
        return back()->with('status', VideoSession::recreate($appointment));
    }
}
