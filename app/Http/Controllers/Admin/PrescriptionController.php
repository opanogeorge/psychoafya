<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\Prescription;
use App\Services\Prescriptions;
use Illuminate\Http\Request;

class PrescriptionController extends Controller
{
    public function index(Request $request)
    {
        $state = $request->input('state');
        $rxs = Prescription::with('appointment', 'prescriber', 'pharmacy')
            ->when($request->filled('q'), function ($q) use ($request) {
                $t = '%'.$request->q.'%';
                $q->where(fn ($w) => $w->where('code', 'like', $t)->orWhere('pharmacy_name', 'like', $t)
                    ->orWhereHas('appointment', fn ($a) => $a->where('full_name', 'like', $t)->orWhere('reference', 'like', $t)));
            })
            ->when($state === 'valid', fn ($q) => $q->where('status', 'valid')->where('expires_at', '>', now()))
            ->when($state === 'expired', fn ($q) => $q->where('status', 'valid')->where('expires_at', '<=', now()))
            ->when(in_array($state, ['dispensed', 'cancelled'], true), fn ($q) => $q->where('status', $state))
            ->latest('id')->paginate(30)->withQueryString();

        return view('admin.prescriptions.index', compact('rxs'));
    }

    public function cancel(Request $request, Prescription $prescription)
    {
        $data = $request->validate(['reason' => ['required', 'string', 'max:255']]);
        Prescriptions::cancel($prescription, $request->user(), $data['reason']);

        return back()->with('status', $prescription->code.' cancelled – pharmacies will see it is no longer valid.');
    }
}
