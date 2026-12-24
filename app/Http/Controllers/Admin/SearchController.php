<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\Appointment;
use App\Models\User;
use Illuminate\Http\Request;

/** Top-bar search: patients and appointments in one place. */
class SearchController extends Controller
{
    public function __invoke(Request $request)
    {
        $term = trim((string) $request->query('q'));
        $patients = $appointments = collect();

        if (mb_strlen($term) >= 2) {
            $like = '%'.$term.'%';
            if ($request->user()->can('patients.view')) {
                $patients = User::role('patient')
                    ->where(fn ($w) => $w->where('name', 'like', $like)->orWhere('email', 'like', $like)->orWhere('phone', 'like', $like))
                    ->latest()->limit(10)->get();
            }
            if ($request->user()->can('appointments.view')) {
                $appointments = Appointment::submitted()->with(['service', 'doctor'])
                    ->where(fn ($w) => $w->where('full_name', 'like', $like)->orWhere('phone', 'like', $like)
                        ->orWhere('email', 'like', $like)->orWhere('reference', 'like', $like))
                    ->latest()->limit(10)->get();
            }
        }

        return view('admin.search', compact('term', 'patients', 'appointments'));
    }
}
