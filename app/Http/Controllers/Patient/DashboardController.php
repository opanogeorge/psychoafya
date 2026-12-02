<?php

namespace App\Http\Controllers\Patient;

use App\Http\Controllers\Controller;
use Illuminate\Http\Request;

class DashboardController extends Controller
{
    public function index(Request $request)
    {
        $user = $request->user()->load('patientProfile');

        $appointments = $user->appointments()->with(['service', 'doctor.doctorProfile'])->latest()->get();

        $upcoming = $appointments->filter->isUpcoming()
            ->sortBy(fn ($a) => $a->confirmed_for ?? $a->preferred_date)
            ->values();

        $past = $appointments->reject->isUpcoming()->take(5);

        $profileIncomplete = ! $user->phone
            || ! $user->patientProfile?->emergency_contact_name
            || ! $user->patientProfile?->date_of_birth;

        return view('patient.dashboard', compact('user', 'upcoming', 'past', 'profileIncomplete'));
    }
}
