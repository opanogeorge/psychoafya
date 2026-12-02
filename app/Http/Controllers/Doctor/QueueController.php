<?php

namespace App\Http\Controllers\Doctor;

use App\Http\Controllers\Controller;
use App\Models\Appointment;
use App\Services\ClinicQueue;
use App\Services\ReferralOffers;
use Illuminate\Http\Request;

class QueueController extends Controller
{
    public function index(Request $request)
    {
        ReferralOffers::runFallback();
        $board = ClinicQueue::board($request->user()->id);

        return $request->boolean('partial')
            ? view('doctor.queue.board', $board)
            : view('doctor.queue.index', $board);
    }

    public function call(Request $request, Appointment $appointment)
    {
        $this->mine($request, $appointment);

        return back()->with('status', ClinicQueue::call($appointment, $request->user()));
    }

    /** Finish the current patient and (optionally) call the next one. */
    public function finish(Request $request, Appointment $appointment)
    {
        $this->mine($request, $appointment);
        ClinicQueue::finish($appointment, $request->user());
        $msg = $appointment->full_name.' marked as seen.';

        if ($request->boolean('next') && ($next = ClinicQueue::next($request->user()->id))) {
            $msg .= ' '.ClinicQueue::call($next, $request->user());
        } elseif ($request->boolean('next')) {
            $msg .= ' Nobody else is waiting.';
        }

        return redirect()->route('doctor.queue.index')->with('status', $msg);
    }

    public function next(Request $request)
    {
        $next = ClinicQueue::next($request->user()->id);

        return back()->with('status', $next ? ClinicQueue::call($next, $request->user()) : 'Nobody is waiting.');
    }

    public function requeue(Request $request, Appointment $appointment)
    {
        $this->mine($request, $appointment);
        ClinicQueue::requeue($appointment);

        return back()->with('status', $appointment->full_name.' moved to the back of the queue.');
    }

    public function checkIn(Request $request, Appointment $appointment)
    {
        $this->mine($request, $appointment);
        ClinicQueue::checkIn($appointment);

        return back()->with('status', $appointment->full_name.' checked in.');
    }

    private function mine(Request $request, Appointment $appointment): void
    {
        abort_unless((int) $appointment->doctor_id === (int) $request->user()->id, 404);
    }
}
