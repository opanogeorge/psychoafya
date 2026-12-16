<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\Facility;
use App\Services\Notifier;
use App\Services\Sms;
use App\Support\Counties;
use Illuminate\Http\Request;
use Illuminate\Validation\Rule;

/** Admin → Clinics & facilities: verify suggestions, edit, add our own branches. */
class FacilityController extends Controller
{
    public function index(Request $request)
    {
        $status = array_key_exists((string) $request->status, Facility::STATUSES) ? $request->status : null;

        return view('admin.facilities.index', [
            'facilities' => Facility::query()
                ->when($status, fn ($q) => $q->where('status', $status))
                ->when($request->filled('county'), fn ($q) => $q->where('county', $request->county))
                ->when($request->filled('q'), fn ($q) => $q->where(fn ($w) => $w->where('name', 'like', '%'.$request->q.'%')->orWhere('town', 'like', '%'.$request->q.'%')))
                ->orderByRaw("case status when 'pending' then 0 when 'approved' then 1 else 2 end")
                ->orderByDesc('is_ours')->orderBy('county')->orderBy('name')
                ->paginate(30)->withQueryString(),
            'counts' => Facility::selectRaw('status, count(*) n')->groupBy('status')->pluck('n', 'status'),
            'counties' => Counties::ALL,
            'status' => $status,
        ]);
    }

    public function create()
    {
        return view('admin.facilities.form', ['facility' => new Facility(['type' => 'our_clinic', 'is_ours' => true]), 'counties' => Counties::ALL]);
    }

    public function store(Request $request)
    {
        $facility = new Facility($this->validated($request));
        $facility->status = 'approved';                 // added by the clinic = verified
        $facility->reviewed_by = $request->user()->id;
        $facility->reviewed_at = now();
        $facility->save();

        return redirect()->route('admin.facilities.index')->with('status', $facility->name.' added and listed.');
    }

    public function edit(Facility $facility)
    {
        return view('admin.facilities.form', ['facility' => $facility, 'counties' => Counties::ALL]);
    }

    public function update(Request $request, Facility $facility)
    {
        $facility->update($this->validated($request));

        return redirect()->route('admin.facilities.index', ['status' => $facility->status])->with('status', $facility->name.' updated.');
    }

    /** Verify (list) or reject a suggested facility – the person who suggested it is told by SMS and email. */
    public function review(Request $request, Facility $facility)
    {
        $data = $request->validate([
            'status' => ['required', Rule::in(['approved', 'rejected', 'pending'])],
            'note' => [Rule::requiredIf($request->status === 'rejected'), 'nullable', 'string', 'max:255'],
        ], ['note.required' => 'Give a reason – it is sent to the person who suggested it.']);

        $facility->forceFill(['status' => $data['status'], 'review_note' => $data['note'] ?? null, 'reviewed_by' => $request->user()->id, 'reviewed_at' => now()])->save();

        $clinic = config('psychoafia.name');
        if (in_array($data['status'], ['approved', 'rejected'], true)) {
            [$subject, $body, $sms] = $data['status'] === 'approved'
                ? ["{$facility->name} is now listed", "Hello {$facility->submitted_name},\n\nThank you – we have verified {$facility->name} ({$facility->location}) and it is now listed under Our clinics:\n".route('clinics.index', ['county' => $facility->county]), "{$clinic}: {$facility->name} has been verified and is now listed under Our clinics. Thank you."]
                : ["About {$facility->name}", "Hello {$facility->submitted_name},\n\nThank you for suggesting {$facility->name}. We were unable to verify it for listing at this time.".($facility->review_note ? "\n\nReason: {$facility->review_note}" : ''), "{$clinic}: we could not verify {$facility->name} for listing at this time.".($facility->review_note ? ' Reason: '.$facility->review_note : '')];
            if ($facility->submitted_email) {
                Notifier::email($facility->submitted_email, $subject, $body, 'facility_review');
            }
            if ($facility->submitted_phone && Sms::enabled()) {
                Notifier::sms($facility->submitted_phone, $sms, 'facility_review');
            }
        }

        return back()->with('status', $facility->name.': '.strtolower(Facility::STATUSES[$data['status']][0]).'.');
    }

    public function destroy(Facility $facility)
    {
        $facility->delete();

        return redirect()->route('admin.facilities.index')->with('status', $facility->name.' removed.');
    }

    private function validated(Request $request): array
    {
        $data = $request->validate([
            'name' => ['required', 'string', 'max:150'],
            'type' => ['required', Rule::in(array_keys(Facility::TYPES))],
            'county' => ['required', Rule::in(Counties::ALL)],
            'town' => ['required', 'string', 'max:80'],
            'address' => ['nullable', 'string', 'max:255'],
            'latitude' => ['nullable', 'numeric', 'between:-90,90'],
            'longitude' => ['nullable', 'numeric', 'between:-180,180'],
            'phone' => ['nullable', 'string', 'max:30'],
            'email' => ['nullable', 'email', 'max:150'],
            'website' => ['nullable', 'url', 'max:190'],
            'services' => ['nullable', 'string', 'max:1500'],
            'opening_hours' => ['nullable', 'string', 'max:120'],
            'sort_order' => ['nullable', 'integer', 'min:0', 'max:9999'],
        ]);
        $data['is_ours'] = $request->boolean('is_ours') || $data['type'] === 'our_clinic';
        $data['sort_order'] = $data['sort_order'] ?? 0;

        return $data;
    }
}
