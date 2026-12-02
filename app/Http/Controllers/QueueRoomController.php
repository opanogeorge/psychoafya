<?php

namespace App\Http\Controllers;

use App\Models\Appointment;
use App\Services\ClinicQueue;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\URL;

/** The patient's virtual waiting room (signed link – works for guests and account holders). */
class QueueRoomController extends Controller
{
    public function room(Appointment $appointment)
    {
        abort_unless(config('psychoafia.queue.enabled') && $appointment->finalized_at, 404);
        $appointment->load('doctor.doctorProfile', 'service');

        return view('queue.room', [
            'appointment' => $appointment,
            'status' => ClinicQueue::status($appointment),
            'statusUrl' => URL::signedRoute('queue.status', $appointment, now()->addDay()),
            'checkInUrl' => URL::signedRoute('queue.checkin', $appointment, now()->addDay()),
        ]);
    }

    public function status(Appointment $appointment)
    {
        return response()->json(ClinicQueue::status($appointment))->header('Cache-Control', 'no-store');
    }

    public function checkIn(Request $request, Appointment $appointment)
    {
        if (ClinicQueue::canCheckIn($appointment)) {
            ClinicQueue::checkIn($appointment);
        }

        return $request->expectsJson()
            ? response()->json(ClinicQueue::status($appointment))
            : redirect()->to($appointment->waitingRoomUrl())->with('status', 'You’re checked in – keep this page open.');
    }
}
