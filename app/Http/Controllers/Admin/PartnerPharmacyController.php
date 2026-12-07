<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\PartnerPharmacy;
use App\Services\PartnerPharmacies;
use App\Support\Counties;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Storage;
use Illuminate\Validation\Rule;

class PartnerPharmacyController extends Controller
{
    public function index(Request $request)
    {
        $pharmacies = PartnerPharmacy::query()
            ->withCount(['prescriptions', 'prescriptions as dispensed_count' => fn ($q) => $q->where('status', 'dispensed')])
            ->when($request->filled('status'), fn ($q) => $q->where('status', $request->status))
            ->when($request->filled('county'), fn ($q) => $q->where('county', $request->county))
            ->when($request->filled('q'), function ($q) use ($request) {
                $t = '%'.$request->q.'%';
                $q->where(fn ($w) => $w->where('name', 'like', $t)->orWhere('town', 'like', $t)->orWhere('licence_no', 'like', $t)->orWhere('pharmacist_name', 'like', $t));
            })
            ->orderByRaw("case status when 'pending' then 0 when 'approved' then 1 when 'suspended' then 2 else 3 end")
            ->orderBy('county')->orderBy('name')
            ->paginate(30)->withQueryString();

        return view('admin.pharmacies.index', [
            'pharmacies' => $pharmacies,
            'counties' => Counties::ALL,
            'counts' => PartnerPharmacy::selectRaw('status, count(*) as n')->groupBy('status')->pluck('n', 'status'),
        ]);
    }

    public function show(PartnerPharmacy $pharmacy)
    {
        $pharmacy->load('user', 'reviewer');

        return view('admin.pharmacies.show', [
            'pharmacy' => $pharmacy,
            'recent' => $pharmacy->prescriptions()->with('appointment')->latest('sent_at')->limit(15)->get(),
        ]);
    }

    public function review(Request $request, PartnerPharmacy $pharmacy)
    {
        $data = $request->validate([
            'status' => ['required', Rule::in(['approved', 'rejected', 'suspended'])],
            'note' => [Rule::requiredIf(in_array($request->status, ['rejected', 'suspended'], true)), 'nullable', 'string', 'max:255'],
        ], ['note.required' => 'Please give a reason – it is emailed to the pharmacy.']);

        PartnerPharmacies::review($pharmacy, $data['status'], $data['note'] ?? null, $request->user());

        return back()->with('status', $pharmacy->name.': '.strtolower(PartnerPharmacy::STATUSES[$data['status']][0]).'. The pharmacy has been emailed.');
    }

    public function licence(PartnerPharmacy $pharmacy)
    {
        abort_unless($pharmacy->licence_path && Storage::disk('local')->exists($pharmacy->licence_path), 404);

        return Storage::disk('local')->response($pharmacy->licence_path, 'licence-'.\Illuminate\Support\Str::slug($pharmacy->name).'.'.pathinfo($pharmacy->licence_path, PATHINFO_EXTENSION));
    }
}
