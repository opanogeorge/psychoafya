<?php

namespace App\Http\Controllers;

use App\Models\Appointment;
use App\Services\ReferralOffers;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\URL;

/** "Would you like to be referred to another consultant?" – answered from the SMS / email link. */
class ReferralController extends Controller
{
    /** Shows a confirmation page (so link previews in messaging apps can't answer for the patient). */
    public function show(Request $request, Appointment $appointment)
    {
        $answer = $request->query('answer') === 'no' ? 'no' : 'yes';

        return view('queue.referral', [
            'appointment' => $appointment->load('doctor.doctorProfile'),
            'answer' => $answer,
            'answered' => $appointment->referral_offer_response,
            'yesUrl' => URL::temporarySignedRoute('referral.respond', now()->addHours(2), ['appointment' => $appointment, 'answer' => 'yes']),
            'noUrl' => URL::temporarySignedRoute('referral.respond', now()->addHours(2), ['appointment' => $appointment, 'answer' => 'no']),
        ]);
    }

    public function respond(Request $request, Appointment $appointment)
    {
        $message = ReferralOffers::respond($appointment, $request->query('answer') === 'yes' ? 'yes' : 'no');

        return view('queue.referral', [
            'appointment' => $appointment->fresh('doctor.doctorProfile'),
            'done' => $message,
            'roomUrl' => $appointment->waitingRoomUrl(),
        ]);
    }
}
