<?php

namespace App\Http\Controllers\Doctor;

use App\Http\Controllers\Controller;
use App\Models\Appointment;
use App\Models\ClinicSession;
use App\Services\DoctorAvailability;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;

/** Clinician portal → Availability: weekly hours, dates off, and the clinic sessions they're on. */
class AvailabilityController extends Controller
{
    public function edit(Request $request)
    {
        $doctor = $request->user()->load('doctorProfile', 'services');

        return view('doctor.practice.availability', [
            'profile' => $doctor->doctorProfile,
            'timeOff' => DB::table('doctor_time_off')->where('user_id', $doctor->id)->where('date', '>=', today()->toDateString())->orderBy('date')->get(),
            'mine' => ClinicSession::active()->ordered()->with('services')->whereHas('doctors', fn ($q) => $q->whereKey($doctor->id))->get(),
            'services' => $doctor->services->sortBy('name'),
        ]);
    }

    public function update(Request $request)
    {
        $data = $request->validate([
            'days' => ['required', 'array', 'min:1'],
            'days.*' => ['integer', 'between:1,7'],
            'from' => ['required', 'date_format:H:i'],
            'to' => ['required', 'date_format:H:i', 'after:from'],
        ], ['days.required' => 'Tick at least one day.', 'to.after' => 'Finish must be after start.']);

        $request->user()->doctorProfile()->updateOrCreate([], [
            'available_days' => array_values(array_unique(array_map('intval', $data['days']))),
            'available_from' => $data['from'],
            'available_to' => $data['to'],
        ]);

        return back()->with('status', 'Availability saved. New bookings must fit these days and hours; existing appointments are kept.');
    }

    public function blockDate(Request $request)
    {
        $data = $request->validate([
            'date' => ['required', 'date', 'after_or_equal:today', 'before:'.today()->addYear()->toDateString()],
            'reason' => ['nullable', 'string', 'max:150'],
        ]);
        $doctorId = $request->user()->id;

        DB::table('doctor_time_off')->updateOrInsert(
            ['user_id' => $doctorId, 'date' => $data['date']],
            ['reason' => $data['reason'] ?? null, 'updated_at' => now(), 'created_at' => now()],
        );

        $clash = Appointment::submitted()->where('doctor_id', $doctorId)->whereIn('status', ['pending', 'confirmed'])
            ->where(fn ($q) => $q->whereDate('confirmed_for', $data['date'])->orWhere(fn ($w) => $w->whereNull('confirmed_for')->whereDate('preferred_date', $data['date'])))
            ->count();

        return back()->with('status', \Illuminate\Support\Carbon::parse($data['date'])->format('l j F').' blocked.'
            .($clash ? " You already have {$clash} ".\Illuminate\Support\Str::plural('appointment', $clash).' that day – reschedule or ask the clinic to reassign '.($clash === 1 ? 'it' : 'them').'.' : ''));
    }

    public function unblockDate(Request $request, int $id)
    {
        DB::table('doctor_time_off')->where('user_id', $request->user()->id)->where('id', $id)->delete();

        return back()->with('status', 'Date unblocked.');
    }
}
