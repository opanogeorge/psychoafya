<?php

namespace App\Http\Controllers\Doctor;

use App\Http\Controllers\Controller;
use App\Http\Controllers\LicenseReaderController;
use App\Models\DoctorLicense;
use App\Services\LicenseTracker;
use App\Services\Notifier;
use Illuminate\Http\Request;

class LicenseController extends Controller
{
    public function edit(Request $request)
    {
        $doctor = $request->user()->load('doctorProfile.currentLicense');

        return view('doctor.license', [
            'doctor' => $doctor,
            'state' => LicenseTracker::state($doctor),
            'daysLeft' => LicenseTracker::daysLeft($doctor),
            'history' => $doctor->doctorLicenses()->with('reviewer')->get(),
            'blocked' => LicenseTracker::blocks($doctor),
            'latest' => LicenseTracker::latestUpload($doctor),
            'renewal' => LicenseTracker::renewalPending($doctor),
        ]);
    }

    public function store(Request $request)
    {
        $doctor = $request->user();
        $data = $request->validate([
            'license_file' => LicenseTracker::fileRules(),
            'registration_number' => ['required', 'string', 'max:60'],
        ] + LicenseTracker::dateRules(), LicenseTracker::messages());

        $license = LicenseTracker::submit($doctor, $request->file('license_file'), $data, $doctor, LicenseReaderController::readingFrom($request));

        Notifier::staff(
            'Licence to verify: '.$doctor->display_name,
            "{$doctor->display_name} uploaded a practising licence.\nNumber: {$license->license_number}\nActivation: {$license->issued_on->format('j M Y')}\nExpiry: {$license->expires_on->format('j M Y')}",
            actionUrl: route('admin.doctors.edit', $doctor),
        );

        $doctor->refresh();
        $msg = LicenseTracker::blocks($doctor)
            ? 'Licence uploaded. The clinic must verify it before you can continue – you’ll get an email as soon as it is verified.'
            : 'Renewed licence uploaded. The clinic will verify it; meanwhile you can keep working on your current licence until it expires.';

        return redirect()->route(LicenseTracker::blocks($doctor) ? 'doctor.license.edit' : 'doctor.dashboard')->with('status', $msg);
    }

    public function file(Request $request, DoctorLicense $license)
    {
        abort_unless((int) $license->user_id === (int) $request->user()->id, 404);

        return LicenseTracker::download($license);
    }
}
