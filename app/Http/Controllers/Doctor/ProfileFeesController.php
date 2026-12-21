<?php

namespace App\Http\Controllers\Doctor;

use App\Http\Controllers\Controller;
use App\Models\Service;
use App\Services\DoctorFees;
use App\Services\DoctorStats;
use App\Support\Counties;
use Illuminate\Http\Request;
use Illuminate\Validation\Rule;
use Illuminate\Validation\ValidationException;

/** Clinician portal → Profile & fees: practice details, and the services offered with the clinician's own fee and visit format. */
class ProfileFeesController extends Controller
{
    public function edit(Request $request)
    {
        $doctor = $request->user()->load('doctorProfile', 'services');

        return view('doctor.practice.profile-fees', [
            'doctor' => $doctor,
            'services' => Service::active()->ordered()->get(),
            'offered' => $doctor->services->keyBy('id'),
            'counties' => Counties::ALL,
            'share' => DoctorStats::share(),
        ]);
    }

    public function update(Request $request)
    {
        $doctor = $request->user();
        $min = DoctorFees::min();
        $max = DoctorFees::max();

        $data = $request->validate([
            'practice_county' => ['nullable', Rule::in(Counties::ALL)],
            'practice_town' => ['nullable', 'string', 'max:80'],
            'practice_address' => ['nullable', 'string', 'max:255'],
            'qualifications' => ['nullable', 'string', 'max:200'],
            'languages' => ['nullable', 'string', 'max:150'],
            'bio' => ['nullable', 'string', 'max:3000'],
            'offer' => ['nullable', 'array'],
            'offer.*' => ['integer', Rule::exists('services', 'id')],
            'fee' => ['nullable', 'array'],
            'fee.*' => ['nullable', 'numeric', 'min:0', 'max:1000000'],
            'format' => ['nullable', 'array'],
            'format.*' => [Rule::in(array_keys(DoctorFees::FORMATS))],
        ]);

        $services = Service::whereIn('id', $data['offer'] ?? [])->get()->keyBy('id');
        $sync = [];
        $errors = [];
        foreach ($services as $id => $service) {
            $fee = DoctorFees::enabled() && isset($data['fee'][$id]) && $data['fee'][$id] !== '' ? (float) $data['fee'][$id] : null;
            if ($fee !== null && ! $service->payment_exempt) {
                if ($min !== null && $fee < $min) {
                    $errors["fee.$id"] = "The lowest fee the clinic allows is KSh ".number_format($min).'.';
                } elseif ($max !== null && $fee > $max) {
                    $errors["fee.$id"] = "The highest fee the clinic allows is KSh ".number_format($max).'.';
                }
            }
            $format = $data['format'][$id] ?? 'both';
            if (! $service->offers_telehealth || ! $doctor->doctorProfile?->offers_telehealth) {
                $format = 'in_person';      // this service (or this clinician) isn't offered by video
            }
            $sync[$id] = ['fee' => $service->payment_exempt ? null : $fee, 'visit_format' => $format];
        }
        if ($errors) {
            throw ValidationException::withMessages($errors);
        }

        $doctor->doctorProfile()->updateOrCreate([], collect($data)->only(['practice_county', 'practice_town', 'practice_address', 'qualifications', 'languages', 'bio'])->all());
        $doctor->services()->sync($sync);

        return back()->with('status', 'Profile and fees saved. New bookings use these fees; existing visits keep the fee they were booked at.');
    }
}
