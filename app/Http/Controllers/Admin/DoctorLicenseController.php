<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Http\Controllers\LicenseReaderController;
use App\Models\DoctorLicense;
use App\Models\User;
use App\Services\LicenseTracker;
use Illuminate\Http\Request;
use Illuminate\Validation\Rule;

class DoctorLicenseController extends Controller
{
    /** Admin uploads a licence on the clinician's behalf (saved as verified). */
    public function store(Request $request, User $doctor)
    {
        abort_unless($doctor->isDoctor(), 404);
        $data = $request->validate([
            'license_file' => LicenseTracker::fileRules(),
            'registration_number' => ['nullable', 'string', 'max:60'],
            'license_issued_on' => ['required', 'date'],
            'license_expires_on' => ['required', 'date', 'after:license_issued_on'],
        ], LicenseTracker::messages());

        LicenseTracker::submit($doctor, $request->file('license_file'), $data, $request->user(), LicenseReaderController::readingFrom($request));

        return back()->with('status', 'Licence saved for '.$doctor->display_name.'.');
    }

    public function review(Request $request, User $doctor, DoctorLicense $license)
    {
        abort_unless((int) $license->user_id === (int) $doctor->id, 404);
        $data = $request->validate([
            'status' => ['required', Rule::in(['verified', 'rejected'])],
            'review_note' => ['nullable', 'required_if:status,rejected', 'string', 'max:255'],
        ], ['review_note.required_if' => 'Give a reason – it is sent to the clinician.']);

        LicenseTracker::review($license, $data['status'], $data['review_note'] ?? null, $request->user());

        return back()->with('status', $data['status'] === 'verified' ? 'Licence verified.' : 'Licence rejected – the clinician has been told to upload a new copy.');
    }

    public function file(User $doctor, DoctorLicense $license)
    {
        abort_unless((int) $license->user_id === (int) $doctor->id, 404);

        return LicenseTracker::download($license);
    }
}
