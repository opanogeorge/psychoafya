<?php

namespace App\Http\Controllers;

use App\Models\Appointment;
use App\Services\Zoom;
use Illuminate\Http\Request;

/**
 * Video consultation inside the system (Zoom Meeting SDK, Component View).
 * Clinician: video + clerking side by side. Patient: video in their portal.
 */
class ConsultationRoomController extends Controller
{
    /** Clinician's room. */
    public function doctor(Request $request, Appointment $appointment)
    {
        abort_unless((int) $appointment->doctor_id === (int) $request->user()->id, 404);
        $this->ensureRoom($appointment);
        $appointment->loadMissing('service');

        return view('consultation.doctor', [
            'appointment' => $appointment,
            'joinUrl' => route('doctor.appointments.room.join', $appointment),
            'fallbackUrl' => route('doctor.appointments.start', $appointment),
        ]);
    }

    /** Patient's room. */
    public function patient(Request $request, Appointment $appointment)
    {
        abort_unless((int) $appointment->user_id === (int) $request->user()->id, 404);
        $this->ensureRoom($appointment);

        if (! $appointment->canJoinNow()) {
            return redirect()->route('patient.appointments.show', $appointment)
                ->with('error', 'The video room opens '.config('psychoafia.telepsychiatry.join_opens_minutes', 15).' minutes before your appointment.');
        }

        return view('consultation.patient', [
            'appointment' => $appointment->loadMissing('service', 'doctor'),
            'joinUrl' => route('patient.appointments.room.join', $appointment),
            'fallbackUrl' => $appointment->meeting_join_url,
        ]);
    }

    /** One-time join details for the browser (never cached, never logged). */
    public function join(Request $request, Appointment $appointment)
    {
        $user = $request->user();
        $isHost = $user->role === 'doctor' && (int) $appointment->doctor_id === (int) $user->id;
        $isPatient = (int) $appointment->user_id === (int) $user->id && $user->role === 'patient';
        abort_unless($isHost || $isPatient, 404);
        $this->ensureRoom($appointment);
        abort_if($isPatient && ! $appointment->canJoinNow(), 403, 'The video room is not open yet.');

        try {
            $zak = $isHost ? Zoom::hostZak($appointment) : null;
        } catch (\Throwable $e) {
            report($e);

            return response()->json(['message' => 'Could not start the meeting as host: '.$e->getMessage()], 422);
        }

        return response()->json([
            'signature' => Zoom::sdkSignature((string) $appointment->meeting_id, $isHost ? 1 : 0),
            'meetingNumber' => (string) $appointment->meeting_id,
            'password' => (string) $appointment->meeting_password,
            'userName' => $isHost ? $user->display_name : ($appointment->full_name ?: $user->name),
            'userEmail' => $user->email,
            'zak' => $zak,
        ])->header('Cache-Control', 'no-store');
    }

    private function ensureRoom(Appointment $appointment): void
    {
        abort_unless(Zoom::roomEnabled(), 404);
        abort_unless($appointment->isRemote() && $appointment->status === 'confirmed'
            && $appointment->meeting_provider === 'zoom' && filled($appointment->meeting_id), 404);
    }
}
