<?php

namespace App\Http\Controllers;

use App\Services\AiAssistant;
use App\Services\LicenseTracker;
use Illuminate\Http\Request;

/** Reads the licence number and dates from an uploaded licence copy with AI, so the form can be pre-filled. */
class LicenseReaderController extends Controller
{
    public function read(Request $request)
    {
        $user = $request->user();
        $allowed = $user
            ? ($user->isDoctor() || $user->can('doctors.manage'))
            : (bool) config('psychoafia.registration.doctors_open'); // the clinician sign-up form

        abort_unless($allowed && LicenseTracker::enabled(), 403);

        if (! AiAssistant::canReadLicenses()) {
            return response()->json(['ok' => false, 'message' => 'Automatic reading isn’t set up – please type the dates from your licence.'], 200);
        }

        $request->validate(['license_file' => LicenseTracker::fileRules()], LicenseTracker::messages());
        $file = $request->file('license_file');

        try {
            $reading = AiAssistant::readLicense($file->getRealPath(), $file->getMimeType() === 'image/jpg' ? 'image/jpeg' : $file->getMimeType());
        } catch (\Throwable $e) {
            report($e);

            return response()->json(['ok' => false, 'message' => 'We couldn’t read this copy automatically – please type the dates from your licence.']);
        }

        $found = array_filter([$reading['issued_on'], $reading['expires_on'], $reading['license_number']]);

        return response()->json([
            'ok' => (bool) $found,
            'reading' => $reading,
            'token' => encrypt($reading + ['at' => now()->timestamp]), // sent back with the form so reviewers see what the AI read
            'message' => $found
                ? 'We read these details from your licence – please check they are correct.'.($reading['confidence'] !== 'high' ? ' Some parts were hard to read.' : '')
                : 'We couldn’t find the dates on this copy – please type them in.'.($reading['notes'] ? ' ('.$reading['notes'].')' : ''),
        ]);
    }

    /** Decode the reading sent back with a form (or null if missing/tampered). */
    public static function readingFrom(Request $request): ?array
    {
        if (! $request->filled('license_ai')) {
            return null;
        }
        try {
            $r = decrypt($request->input('license_ai'));

            return is_array($r) ? $r : null;
        } catch (\Throwable) {
            return null;
        }
    }
}
