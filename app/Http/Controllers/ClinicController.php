<?php

namespace App\Http\Controllers;

use App\Models\Facility;
use App\Services\Notifier;
use App\Services\Sms;
use App\Support\Counties;
use Illuminate\Http\Request;
use Illuminate\Support\Str;
use Illuminate\Validation\Rule;

/** Public "Our clinics": find mental health facilities nearby, or suggest one (listed after verification). */
class ClinicController extends Controller
{
    public function index(Request $request)
    {
        abort_unless(config('psychoafia.facilities.enabled', true), 404);

        $county = in_array($request->county, Counties::ALL, true) ? $request->county : null;
        $town = Str::lower(trim((string) $request->town));
        $lat = is_numeric($request->lat) ? (float) $request->lat : null;
        $lng = is_numeric($request->lng) ? (float) $request->lng : null;
        $neighbours = Counties::near($county);

        $facilities = Facility::listed()
            ->when($request->filled('type') && array_key_exists($request->type, Facility::TYPES), fn ($q) => $q->where('type', $request->type))
            ->when($request->filled('q'), function ($q) use ($request) {
                $t = '%'.$request->q.'%';
                $q->where(fn ($w) => $w->where('name', 'like', $t)->orWhere('town', 'like', $t)->orWhere('county', 'like', $t)->orWhere('services', 'like', $t));
            })
            ->get()
            ->each(function (Facility $f) use ($county, $town, $neighbours, $lat, $lng) {
                $f->distance_km = $f->distanceFrom($lat, $lng);
                $sameTown = $town !== '' && (Str::contains(Str::lower($f->town), $town) || Str::contains($town, Str::lower($f->town)));
                $f->rank = match (true) {
                    $f->distance_km !== null => 0,
                    $sameTown && (! $county || $f->county === $county) => 1,
                    $county && $f->county === $county => 2,
                    in_array($f->county, $neighbours, true) => 3,
                    default => 4,
                };
            })
            ->sortBy([['rank', 'asc'], ['distance_km', 'asc'], ['is_ours', 'desc'], ['sort_order', 'asc'], ['name', 'asc']])
            ->values();

        // Nothing near? Only show the nearby ones when a location was given and something matched.
        $searched = $county || $town !== '' || $lat !== null;

        return view('clinics.index', [
            'facilities' => $facilities,
            'counties' => Counties::ALL,
            'county' => $county,
            'town' => $request->town,
            'located' => $lat !== null,
            'searched' => $searched,
        ]);
    }

    public function create()
    {
        abort_unless(config('psychoafia.facilities.enabled', true), 404);

        return view('clinics.create', ['counties' => Counties::ALL]);
    }

    public function store(Request $request)
    {
        abort_unless(config('psychoafia.facilities.enabled', true), 404);

        $data = $request->validate([
            'name' => ['required', 'string', 'max:150'],
            'type' => ['required', Rule::in(array_keys(Facility::TYPES))],
            'county' => ['required', Rule::in(Counties::ALL)],
            'town' => ['required', 'string', 'max:80'],
            'address' => ['nullable', 'string', 'max:255'],
            'latitude' => ['nullable', 'numeric', 'between:-5,6'],     // Kenya
            'longitude' => ['nullable', 'numeric', 'between:33,42.5'],
            'phone' => ['required', 'string', 'max:30', 'regex:/^[0-9+\s()-]{9,20}$/'],
            'email' => ['nullable', 'email', 'max:150'],
            'website' => ['nullable', 'url', 'max:190'],
            'services' => ['nullable', 'string', 'max:1500'],
            'opening_hours' => ['nullable', 'string', 'max:120'],
            'submitted_name' => ['required', 'string', 'max:120'],
            'submitted_phone' => ['required', 'string', 'max:30', 'regex:/^[0-9+\s()-]{9,20}$/'],
            'submitted_email' => ['nullable', 'email', 'max:150'],
            'submitted_role' => ['required', 'string', 'max:120'],
            'declaration' => ['accepted'],
        ], [
            'phone.regex' => 'Enter a valid phone number.',
            'submitted_phone.regex' => 'Enter a valid phone number.',
            'declaration.accepted' => 'Please confirm the details are correct.',
        ]);

        if ($data['type'] === 'our_clinic') {
            $data['type'] = 'clinic';   // only the clinic can mark its own branches
        }
        $facility = new Facility(collect($data)->except('declaration')->all());
        $facility->status = 'pending';
        $facility->submitted_by = $request->user()?->id;
        $facility->save();

        Notifier::staff(
            'New facility to verify: '.$facility->name,
            "{$facility->name} ({$facility->type_label}, {$facility->location}) was suggested for “Our clinics”.\nPhone: {$facility->phone}\nSuggested by: {$facility->submitted_name} ({$facility->submitted_role}), {$facility->submitted_phone}\n\nPlease verify it before it is listed.",
            actionUrl: route('admin.facilities.index', ['status' => 'pending']),
            sms: true,
        );

        $clinic = config('psychoafia.name');
        if (Sms::enabled()) {
            Notifier::sms($facility->submitted_phone, "{$clinic}: thank you for adding {$facility->name}. We'll verify the details and let you know when it is listed.", 'facility_submitted');
        }
        if ($facility->submitted_email) {
            Notifier::email($facility->submitted_email, 'Thank you – we’ll verify '.$facility->name,
                "Hello {$facility->submitted_name},\n\nThank you for adding {$facility->name} ({$facility->location}) to {$clinic}'s list of clinics. Our team will verify the details, and it will appear on the site once confirmed. We'll let you know by SMS and email.",
                'facility_submitted');
        }

        return redirect()->route('clinics.index')->with('status', 'Thank you – '.$facility->name.' has been sent for verification. It will be listed once our team confirms the details.');
    }
}
