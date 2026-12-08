<?php

namespace App\Http\Controllers;

use App\Services\ConsentOtp;
use Illuminate\Http\Request;

/** Booking form: send and check the consent code (called from the page with fetch). */
class ConsentOtpController extends Controller
{
    public function send(Request $request)
    {
        abort_unless(ConsentOtp::enabled(), 404);
        $data = $request->validate([
            'phone' => ['required', 'string', 'max:30', 'regex:/^[0-9+\s()-]{9,20}$/'],
            'email' => ['nullable', 'email', 'max:150'],
            'full_name' => ['nullable', 'string', 'max:120'],
        ], ['phone.required' => 'Enter your phone number above first.', 'phone.regex' => 'Enter a valid phone number above first.']);

        $r = ConsentOtp::send($data['phone'], $data['email'] ?? null, $data['full_name'] ?? '');

        return response()->json($r, $r['ok'] ? 200 : 422);
    }

    public function verify(Request $request)
    {
        abort_unless(ConsentOtp::enabled(), 404);
        $data = $request->validate(['code' => ['required', 'string', 'max:10'], 'phone' => ['required', 'string', 'max:30']]);

        $r = ConsentOtp::verify($data['code'], $data['phone']);

        return response()->json($r, $r['ok'] ? 200 : 422);
    }
}
