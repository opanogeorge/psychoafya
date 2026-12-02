<?php

namespace App\Http\Middleware;

use App\Services\LicenseTracker;
use Closure;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\Response;

/**
 * A clinician whose licence is missing, rejected, expired (or awaiting verification, if required)
 * is sent to the licence page on every request until they upload a valid one.
 */
class EnsureDoctorLicensed
{
    public function handle(Request $request, Closure $next): Response
    {
        $user = $request->user();

        if ($user && $user->isDoctor() && LicenseTracker::blocks($user->loadMissing('doctorProfile'))) {
            if ($request->expectsJson()) {
                return response()->json(['message' => 'Your practising licence must be renewed before you continue.'], 423);
            }

            return redirect()->route('doctor.license.edit')
                ->with('license_block', true);
        }

        return $next($request);
    }
}
