<?php

namespace App\Http\Controllers\Pharmacy;

use App\Http\Controllers\Controller;
use App\Models\PartnerPharmacy;
use App\Models\Prescription;
use App\Services\PartnerPharmacies;
use App\Services\Prescriptions;
use Illuminate\Http\Request;
use Illuminate\Validation\Rule;

/** The partner pharmacy's own portal: prescriptions sent to it, and its profile. */
class PortalController extends Controller
{
    public const TABS = [
        'new' => 'New',
        'progress' => 'Preparing / ready',
        'done' => 'Dispensed',
        'other' => 'Unavailable, cancelled & expired',
    ];

    private function pharmacy(Request $request): PartnerPharmacy
    {
        $p = $request->user()->partnerPharmacy;
        abort_unless($p, 403, 'No pharmacy is linked to this account. Please contact the clinic.');

        return $p;
    }

    public function dashboard(Request $request)
    {
        $p = $this->pharmacy($request);
        $base = fn () => Prescription::where('partner_pharmacy_id', $p->id);

        return view('pharmacy.dashboard', [
            'pharmacy' => $p,
            'stats' => [
                'new' => $base()->where('status', 'valid')->where('expires_at', '>', now())->where('pharmacy_status', 'sent')->count(),
                'progress' => $base()->where('status', 'valid')->where('expires_at', '>', now())->whereIn('pharmacy_status', ['accepted', 'ready'])->count(),
                'month' => $base()->where('status', 'dispensed')->where('dispensed_at', '>=', now()->startOfMonth())->count(),
                'total' => $base()->where('status', 'dispensed')->count(),
            ],
            'latest' => $base()->with('appointment', 'prescriber')->where('status', 'valid')->where('expires_at', '>', now())
                ->whereIn('pharmacy_status', ['sent', 'accepted', 'ready'])->latest('sent_at')->limit(8)->get(),
        ]);
    }

    public function index(Request $request)
    {
        $p = $this->pharmacy($request);
        $tab = array_key_exists($request->tab, self::TABS) ? $request->tab : 'new';
        $live = fn ($q) => $q->where('status', 'valid')->where('expires_at', '>', now());

        $rxs = Prescription::with('appointment', 'prescriber')
            ->where('partner_pharmacy_id', $p->id)
            ->when($tab === 'new', fn ($q) => $live($q)->where('pharmacy_status', 'sent'))
            ->when($tab === 'progress', fn ($q) => $live($q)->whereIn('pharmacy_status', ['accepted', 'ready']))
            ->when($tab === 'done', fn ($q) => $q->where('status', 'dispensed'))
            ->when($tab === 'other', fn ($q) => $q->where(fn ($w) => $w->where('status', 'cancelled')
                ->orWhere(fn ($x) => $x->where('status', 'valid')->where('expires_at', '<=', now()))
                ->orWhere(fn ($x) => $x->where('status', 'valid')->where('pharmacy_status', 'unavailable'))))
            ->when($request->filled('q'), function ($q) use ($request) {
                $t = '%'.$request->q.'%';
                $q->where(fn ($w) => $w->where('code', 'like', '%'.Prescriptions::normalise($request->q).'%')->orWhere('code', 'like', $t)
                    ->orWhereHas('appointment', fn ($a) => $a->where('full_name', 'like', $t)->orWhere('phone', 'like', $t)));
            })
            ->latest('sent_at')->paginate(25)->withQueryString();

        return view('pharmacy.index', ['pharmacy' => $p, 'rxs' => $rxs, 'tab' => $tab, 'tabs' => self::TABS]);
    }

    public function show(Request $request, Prescription $prescription)
    {
        $p = $this->pharmacy($request);
        abort_unless((int) $prescription->partner_pharmacy_id === (int) $p->id, 404);

        return view('pharmacy.show', ['pharmacy' => $p, 'rx' => $prescription->load('appointment', 'prescriber.doctorProfile')]);
    }

    public function status(Request $request, Prescription $prescription)
    {
        $p = $this->pharmacy($request);
        abort_unless((int) $prescription->partner_pharmacy_id === (int) $p->id, 404);

        $data = $request->validate([
            'status' => ['required', Rule::in(['accepted', 'ready', 'unavailable'])],
            'note' => [Rule::requiredIf($request->status === 'unavailable'), 'nullable', 'string', 'max:255'],
        ], ['note.required' => 'Tell the clinic why (e.g. out of stock) so they can send it elsewhere.']);

        if (! $prescription->isValid()) {
            return back()->with('error', 'This prescription is no longer valid – it was dispensed, cancelled or has expired.');
        }

        PartnerPharmacies::setStatus($prescription, $data['status'], $data['note'] ?? null);

        return back()->with('status', match ($data['status']) {
            'accepted' => 'Accepted. Mark it “Ready for collection” when the medicines are packed.',
            'ready' => 'Marked ready – the patient has been sent an SMS / email.',
            default => 'The clinic and the patient have been told you can’t supply it.',
        });
    }

    public function dispense(Request $request, Prescription $prescription)
    {
        $p = $this->pharmacy($request);
        abort_unless((int) $prescription->partner_pharmacy_id === (int) $p->id, 404);

        $data = $request->validate([
            'pharmacist_name' => ['required', 'string', 'max:120'],
            'pharmacist_reg_no' => ['nullable', 'string', 'max:40'],
            'dispense_note' => ['nullable', 'string', 'max:255'],
            'confirm' => ['accepted'],
        ], ['confirm.accepted' => 'Tick the box to confirm you have dispensed this prescription.']);

        $ok = Prescriptions::dispense($prescription, $data + ['pharmacy_name' => $p->name.', '.$p->town, 'pharmacy_contact' => $p->phone], $request->ip());
        if (! $ok) {
            return back()->with('error', 'This prescription is no longer valid – it was already dispensed, cancelled or has expired.');
        }
        $prescription->forceFill(['pharmacy_status' => 'dispensed', 'pharmacy_updated_at' => now()])->save();
        PartnerPharmacies::dispensed($prescription);

        return redirect()->route('pharmacy.prescriptions.index', ['tab' => 'done'])->with('status', "{$prescription->code} recorded as dispensed. It can't be used again.");
    }

    public function editProfile(Request $request)
    {
        return view('pharmacy.profile', ['pharmacy' => $this->pharmacy($request), 'counties' => \App\Support\Counties::ALL]);
    }

    public function updateProfile(Request $request)
    {
        $p = $this->pharmacy($request);
        $data = $request->validate([
            'phone' => ['required', 'string', 'max:30', 'regex:/^[0-9+\s()-]{9,20}$/'],
            'email' => ['nullable', 'email', 'max:150'],
            'town' => ['required', 'string', 'max:80'],
            'address' => ['required', 'string', 'max:255'],
            'opening_hours' => ['nullable', 'string', 'max:120'],
            'pharmacist_name' => ['required', 'string', 'max:120'],
            'pharmacist_reg_no' => ['nullable', 'string', 'max:60'],
            'licence_expires_on' => ['nullable', 'date'],
            'licence_file' => ['nullable', 'file', 'mimes:pdf,jpg,jpeg,png,webp', 'max:5120'],
        ], ['phone.regex' => 'Please enter a valid phone number.']);

        $p->fill(collect($data)->except('licence_file')->all() + ['delivers' => $request->boolean('delivers')]);
        if ($request->hasFile('licence_file')) {
            $p->licence_path = $request->file('licence_file')->store('pharmacy-licences', 'local');
        }
        $p->save();

        return back()->with('status', 'Pharmacy details saved.');
    }
}
