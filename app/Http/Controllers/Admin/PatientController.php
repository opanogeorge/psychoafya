<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\User;
use Illuminate\Http\Request;
use Illuminate\Validation\Rule;

class PatientController extends Controller
{
    public function index(Request $request)
    {
        $patients = User::role('patient')
            ->with('patientProfile')
            ->withCount('appointments')
            ->when($request->filled('status'), fn ($q) => $q->where('status', $request->status))
            ->when($request->filled('q'), fn ($q) => $q->where(fn ($w) => $w
                ->where('name', 'like', '%'.$request->q.'%')
                ->orWhere('email', 'like', '%'.$request->q.'%')
                ->orWhere('phone', 'like', '%'.$request->q.'%')))
            ->latest()
            ->paginate(25)
            ->withQueryString();

        return view('admin.patients.index', compact('patients'));
    }

    public function show(User $patient)
    {
        abort_unless($patient->isPatient(), 404);

        $patient->load('patientProfile');
        $appointments = $patient->appointments()->with(['service', 'doctor.doctorProfile'])->latest()->get();

        $screenings = auth()->user()->can('screenings.view')
            ? \App\Models\SelfScreening::where('user_id', $patient->id)->whereNotNull('shared_at')->latest()->limit(15)->get()
            : collect();

        return view('admin.patients.show', compact('patient', 'appointments', 'screenings'));
    }

    public function updateStatus(Request $request, User $patient)
    {
        abort_unless($patient->isPatient(), 404);

        $data = $request->validate(['status' => ['required', Rule::in(['active', 'suspended'])]]);
        $patient->status = $data['status'];
        $patient->save();

        return back()->with('status', "{$patient->name}'s account is now ".strtolower(User::STATUSES[$data['status']]).'.');
    }
}
