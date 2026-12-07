<?php

namespace App\Http\Controllers;

use App\Models\PartnerPharmacy;
use App\Models\User;
use App\Services\EmailVerification;
use App\Services\Notifier;
use App\Support\Counties;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\Rule;
use Illuminate\Validation\Rules\Password;

/** Pharmacies apply online to become partner pharmacies. The clinic approves them. */
class PharmacyApplicationController extends Controller
{
    public function show()
    {
        abort_unless(config('psychoafia.pharmacies.enabled') && config('psychoafia.pharmacies.applications_open'), 404);

        return view('pharmacy.apply', ['counties' => Counties::ALL]);
    }

    public function store(Request $request)
    {
        abort_unless(config('psychoafia.pharmacies.enabled') && config('psychoafia.pharmacies.applications_open'), 404);

        $data = $request->validate([
            'name' => ['required', 'string', 'max:150'],
            'licence_no' => ['required', 'string', 'max:60'],
            'licence_expires_on' => ['required', 'date', 'after:today'],
            'licence_file' => ['required', 'file', 'mimes:pdf,jpg,jpeg,png,webp', 'max:5120'],
            'pharmacist_name' => ['required', 'string', 'max:120'],
            'pharmacist_reg_no' => ['required', 'string', 'max:60'],
            'phone' => ['required', 'string', 'max:30', 'regex:/^[0-9+\s()-]{9,20}$/'],
            'email' => ['required', 'email', 'max:150', Rule::unique('users', 'email')],
            'county' => ['required', Rule::in(Counties::ALL)],
            'town' => ['required', 'string', 'max:80'],
            'address' => ['required', 'string', 'max:255'],
            'opening_hours' => ['nullable', 'string', 'max:120'],
            'delivers' => ['nullable', 'boolean'],
            'password' => ['required', 'confirmed', Password::min(8)->letters()->numbers()],
            'declaration' => ['accepted'],
        ], [
            'phone.regex' => 'Please enter a valid phone number.',
            'email.unique' => 'An account with this email already exists. Use another email or sign in.',
            'licence_expires_on.after' => 'The premises licence must still be valid.',
            'declaration.accepted' => 'Please confirm the information is accurate.',
        ]);

        $user = DB::transaction(function () use ($request, $data) {
            $user = new User(['name' => $data['name'], 'email' => $data['email'], 'phone' => $data['phone'], 'password' => $data['password']]);
            $user->role = 'pharmacy';
            $user->status = 'pending';    // the clinic must approve first
            $user->save();

            $pharmacy = new PartnerPharmacy(collect($data)->only([
                'name', 'licence_no', 'licence_expires_on', 'pharmacist_name', 'pharmacist_reg_no', 'phone', 'email', 'county', 'town', 'address', 'opening_hours',
            ])->all() + ['delivers' => $request->boolean('delivers')]);
            $pharmacy->user_id = $user->id;
            $pharmacy->status = 'pending';
            $pharmacy->licence_path = $request->file('licence_file')->store('pharmacy-licences', 'local');
            $pharmacy->save();

            return $user;
        });

        if (EmailVerification::required($user)) {
            EmailVerification::send($user);
        } else {
            $user->forceFill(['email_verified_at' => now()])->save();
        }

        \App\Services\PartnerPharmacies::applicationReceived($user->partnerPharmacy);

        Notifier::staff(
            'New partner pharmacy application',
            "{$data['name']} ({$data['town']}, {$data['county']} County) has applied to become a partner pharmacy.\nPharmacist: {$data['pharmacist_name']} ({$data['pharmacist_reg_no']})\nPremises licence: {$data['licence_no']}, valid to {$data['licence_expires_on']}\n\nPlease check the licence before approving.",
            actionUrl: route('admin.pharmacies.show', $user->partnerPharmacy),
            sms: true,
        );

        return redirect()->route('login')->with('status', 'Thank you – your application has been received. The clinic will check your licence and approve your pharmacy. We’ll email you, and you can then sign in with this email and password.');
    }
}
