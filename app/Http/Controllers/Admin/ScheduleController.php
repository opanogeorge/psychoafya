<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\ClinicClosure;
use App\Models\ClinicSession;
use App\Models\Setting;
use App\Services\ClinicSchedule;
use Illuminate\Http\Request;
use Illuminate\Support\Str;
use Illuminate\Validation\Rule;

class ScheduleController extends Controller
{
    public function index()
    {
        $sessions = ClinicSession::ordered()->with(['services:id,name', 'doctors.doctorProfile'])->get();
        $closures = ClinicClosure::whereDate('date', '>=', today())->orderBy('date')->get();

        // Next 14 days: bookings vs. limits, so staff can see how full the clinic is.
        $from = today();
        $to = today()->addDays(13);
        $load = ClinicSchedule::availability($from, $to);
        $counts = ClinicSchedule::counts($from, $to);

        return view('admin.schedule.index', [
            'sessions' => $sessions,
            'closures' => $closures,
            'load' => $load,
            'counts' => $counts,
            'openDays' => ClinicSchedule::openDays(),
            'weekdays' => ClinicSession::WEEKDAYS,
            'services' => \App\Models\Service::ordered()->get(['id', 'name', 'is_active']),
            'doctors' => \App\Models\User::role('doctor')->where('status', 'active')->with('doctorProfile')->orderBy('name')->get(),
        ]);
    }

    /** Clinic days, daily limit, overbooking and notice. */
    public function updateRules(Request $request)
    {
        $data = $request->validate([
            'days' => ['array'],
            'days.*' => ['integer', 'between:1,7'],
            'daily_capacity' => ['nullable', 'integer', 'min:1', 'max:1000'],
            'min_notice_hours' => ['required', 'integer', 'min:0', 'max:168'],
            'hold_minutes' => ['required', 'integer', 'min:5', 'max:1440'],
            'slot_minutes' => ['required', 'integer', Rule::in([5, 10, 15, 20, 30, 45, 60, 90, 120])],
            'max_days_ahead' => ['required', 'integer', 'min:1', 'max:365'],
        ]);

        Setting::put('schedule.days', array_values(array_map('intval', $data['days'] ?? [])));
        Setting::put('schedule.daily_capacity', $data['daily_capacity'] ?? null);
        Setting::put('schedule.allow_overbooking', $request->boolean('allow_overbooking'));
        Setting::put('schedule.min_notice_hours', (int) $data['min_notice_hours']);
        Setting::put('schedule.hold_minutes', (int) $data['hold_minutes']);
        Setting::put('schedule.slot_minutes', (int) $data['slot_minutes']);
        Setting::put('booking.max_days_ahead', (int) $data['max_days_ahead']);
        Setting::flushCache();

        return back()->with('status', 'Clinic days and booking limits saved.');
    }

    public function storeSession(Request $request)
    {
        $data = $this->validatedSession($request);
        $data['key'] = $this->uniqueKey($data['name']);
        $data['sort_order'] = (int) ClinicSession::max('sort_order') + 1;

        $services = $data['services'] ?? [];
        $doctors = $data['doctors'] ?? [];
        unset($data['services'], $data['doctors']);

        $session = ClinicSession::create($data);
        $session->services()->sync($services);
        $session->doctors()->sync($doctors);

        return back()->with('status', "Session “{$data['name']}” added.");
    }

    public function updateSession(Request $request, ClinicSession $session)
    {
        $data = $this->validatedSession($request);
        $services = $data['services'] ?? [];
        $doctors = $data['doctors'] ?? [];
        unset($data['services'], $data['doctors']);

        $session->update($data);
        $session->services()->sync($services);
        $session->doctors()->sync($doctors);

        return back()->with('status', "Session “{$session->name}” updated.");
    }

    public function destroySession(ClinicSession $session)
    {
        // Keep the record if bookings use it, so their labels stay correct; just switch it off.
        if (\App\Models\Appointment::where('preferred_time', $session->key)->exists()) {
            $session->update(['is_active' => false]);

            return back()->with('status', "“{$session->name}” has bookings, so it was switched off instead of deleted.");
        }

        $session->delete();

        return back()->with('status', 'Session deleted.');
    }

    public function storeClosure(Request $request)
    {
        $data = $request->validate([
            'date' => ['required', 'date', 'after_or_equal:today', Rule::unique('clinic_closures', 'date')],
            'reason' => ['nullable', 'string', 'max:120'],
        ], ['date.unique' => 'That date is already marked as closed.']);

        ClinicClosure::create($data);

        $booked = \App\Models\Appointment::submitted()->whereDate('preferred_date', $data['date'])->whereIn('status', ['pending', 'confirmed'])->count();

        return back()->with('status', 'Closed date added.'.($booked ? " Note: {$booked} existing booking(s) on that day – please contact them to rebook." : ''));
    }

    public function destroyClosure(ClinicClosure $closure)
    {
        $closure->delete();

        return back()->with('status', 'Closed date removed.');
    }

    private function validatedSession(Request $request): array
    {
        $data = $request->validate([
            'name' => ['required', 'string', 'max:60'],
            'start_time' => ['required', 'date_format:H:i'],
            'end_time' => ['required', 'date_format:H:i', 'after:start_time'],
            'capacity' => ['nullable', 'integer', 'min:1', 'max:500'],
            'days' => ['required', 'array', 'min:1'],
            'days.*' => ['integer', 'between:1,7'],
            'mode' => ['required', Rule::in(array_keys(ClinicSession::MODES))],
            'services' => ['nullable', 'array'],
            'services.*' => ['integer', Rule::exists('services', 'id')],
            'doctors' => ['nullable', 'array'],
            'doctors.*' => ['integer', Rule::exists('users', 'id')->where('role', 'doctor')],
        ], [
            'days.required' => 'Choose at least one day for this session.',
            'end_time.after' => 'The end time must be after the start time.',
        ]);

        return $data + ['is_active' => $request->boolean('is_active', true), 'services' => [], 'doctors' => []];
    }

    private function uniqueKey(string $name): string
    {
        $base = Str::slug($name) ?: 'session';
        $key = $base;
        $i = 2;
        while (ClinicSession::where('key', $key)->exists()) {
            $key = $base.'-'.$i++;
        }

        return Str::limit($key, 40, '');
    }
}
