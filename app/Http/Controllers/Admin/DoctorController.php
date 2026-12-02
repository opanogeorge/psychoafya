<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\DoctorProfile;
use App\Models\Service;
use App\Models\User;
use App\Services\Notifier;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Storage;
use Illuminate\Validation\Rule;
use Illuminate\Validation\Rules\Password;

class DoctorController extends Controller
{
    public function index(Request $request)
    {
        $doctors = User::role('doctor')
            ->with(['doctorProfile', 'services:id,name', 'latestLicense'])
            ->withCount(['doctorAppointments as upcoming_count' => fn ($q) => $q->where('status', 'confirmed')->where('confirmed_for', '>=', now())])
            ->when($request->filled('status'), fn ($q) => $q->where('status', $request->status))
            ->when($request->filled('license'), function ($q) use ($request) {
                $warn = today()->addDays((int) config('psychoafia.licenses.warn_days', 30));
                match ($request->input('license')) {
                    'expired' => $q->whereHas('doctorProfile', fn ($p) => $p->whereDate('license_expires_on', '<', today())),
                    'expiring' => $q->whereHas('doctorProfile', fn ($p) => $p->whereDate('license_expires_on', '>=', today())->whereDate('license_expires_on', '<=', $warn)),
                    'unverified' => $q->whereHas('latestLicense', fn ($l) => $l->where('status', 'unverified')),
                    'rejected' => $q->whereHas('latestLicense', fn ($l) => $l->where('status', 'rejected'))->whereDoesntHave('doctorProfile', fn ($p) => $p->where('license_status', 'verified')->whereDate('license_expires_on', '>=', today())),
                    'missing' => $q->whereDoesntHave('doctorLicenses'),
                    default => null,
                };
            })
            ->when($request->filled('q'), fn ($q) => $q->where(fn ($w) => $w
                ->where('name', 'like', '%'.$request->q.'%')
                ->orWhere('email', 'like', '%'.$request->q.'%')))
            ->orderByRaw("CASE status WHEN 'pending' THEN 0 WHEN 'active' THEN 1 ELSE 2 END")
            ->orderBy('name')
            ->paginate(20)
            ->withQueryString();

        \App\Services\LicenseTracker::runDailyFallback();

        return view('admin.doctors.index', compact('doctors'));
    }

    public function create()
    {
        $doctor = new User(['name' => '']);
        $doctor->status = 'active';
        $doctor->setRelation('doctorProfile', new DoctorProfile(['title' => 'Dr.', 'is_public' => true, 'offers_telehealth' => true]));
        $doctor->setRelation('services', collect());

        return view('admin.doctors.form', $this->formData($doctor));
    }

    public function store(Request $request)
    {
        $data = $this->validated($request);

        $doctor = DB::transaction(function () use ($request, $data) {
            $doctor = new User([
                'name' => $data['name'],
                'email' => $data['email'],
                'phone' => $data['phone'] ?? null,
                'password' => $data['password'],
            ]);
            $doctor->role = 'doctor';
            $doctor->status = $data['status'];
            $doctor->email_verified_at = now();
            $this->storeAvatar($request, $doctor);
            $doctor->save();

            $doctor->doctorProfile()->create($this->profileData($request, $data));
            $doctor->services()->sync($data['services'] ?? []);

            return $doctor;
        });

        return redirect()->route('admin.doctors.index')->with('status', "{$doctor->display_name} added.");
    }

    public function edit(User $doctor)
    {
        abort_unless($doctor->isDoctor(), 404);
        $doctor->load('doctorProfile.currentLicense.reviewer', 'services', 'doctorLicenses.reviewer', 'doctorLicenses.submitter', 'latestLicense');

        return view('admin.doctors.form', $this->formData($doctor));
    }

    public function update(Request $request, User $doctor)
    {
        abort_unless($doctor->isDoctor(), 404);
        $data = $this->validated($request, $doctor);

        $wasActive = $doctor->status === 'active';

        DB::transaction(function () use ($request, $doctor, $data) {
            $doctor->fill([
                'name' => $data['name'],
                'email' => $data['email'],
                'phone' => $data['phone'] ?? null,
            ]);
            if (! empty($data['password'])) {
                $doctor->password = $data['password'];
            }
            $doctor->status = $data['status'];
            $this->storeAvatar($request, $doctor);
            $doctor->save();

            $doctor->doctorProfile()->updateOrCreate([], $this->profileData($request, $data));
            $doctor->services()->sync($data['services'] ?? []);
        });

        if (! $wasActive && $data['status'] === 'active') {
            Notifier::doctorApproved($doctor);
        }

        return redirect()->route('admin.doctors.index')->with('status', "{$doctor->fresh()->display_name} updated.");
    }

    /** Quick approve / suspend from the list. */
    public function updateStatus(Request $request, User $doctor)
    {
        abort_unless($doctor->isDoctor(), 404);

        $data = $request->validate(['status' => ['required', Rule::in(array_keys(User::STATUSES))]]);
        $wasActive = $doctor->status === 'active';
        $doctor->status = $data['status'];
        $doctor->save();

        if ($data['status'] === 'active' && $doctor->email_verified_at === null) {
            $doctor->forceFill(['email_verified_at' => now()])->save();
        }

        if (! $wasActive && $data['status'] === 'active') {
            Notifier::doctorApproved($doctor);
        }

        $label = ['active' => 'approved', 'suspended' => 'suspended', 'pending' => 'set to pending'][$data['status']];
        $note = '';
        if ($data['status'] === 'active' && \App\Services\LicenseTracker::blocks($doctor->load('doctorProfile'))) {
            $state = \App\Services\LicenseTracker::state($doctor);
            $note = $state === 'pending'
                ? ' Step 2 still to do: verify their licence (below) – until then they can sign in but can’t use the clinical panel.'
                : ' Their licence is '.strtolower(\App\Services\LicenseTracker::pill($state)[0]).' – they can’t work until a licence is uploaded and verified.';
        }

        return back()->with('status', "{$doctor->display_name} {$label}.{$note}");
    }

    public function destroy(User $doctor)
    {
        abort_unless($doctor->isDoctor(), 404);
        $name = $doctor->display_name;

        if ($doctor->avatar_path) {
            Storage::disk('public')->delete($doctor->avatar_path);
        }
        $doctor->delete(); // their appointments stay, with no doctor assigned

        return redirect()->route('admin.doctors.index')->with('status', "{$name} removed.");
    }

    /* ---------------- helpers ---------------- */

    private function formData(User $doctor): array
    {
        return [
            'doctor' => $doctor,
            'services' => Service::ordered()->get(['id', 'name']),
            'titles' => DoctorProfile::TITLES,
        ];
    }

    private function validated(Request $request, ?User $doctor = null): array
    {
        return $request->validate([
            'title' => ['required', Rule::in(DoctorProfile::TITLES)],
            'name' => ['required', 'string', 'max:120'],
            'email' => ['required', 'email', 'max:150', Rule::unique('users', 'email')->ignore($doctor?->id)],
            'phone' => ['nullable', 'string', 'max:30'],
            'password' => [$doctor ? 'nullable' : 'required', 'confirmed', Password::min(8)],
            'status' => ['required', Rule::in(array_keys(User::STATUSES))],
            'specialty' => ['required', 'string', 'max:120'],
            'qualifications' => ['nullable', 'string', 'max:200'],
            'registration_number' => ['nullable', 'string', 'max:60'],
            'years_experience' => ['nullable', 'integer', 'min:0', 'max:60'],
            'languages' => ['nullable', 'string', 'max:150'],
            'zoom_user' => ['nullable', 'email', 'max:150'],
            'bio' => ['nullable', 'string', 'max:3000'],
            'sort_order' => ['nullable', 'integer', 'min:0', 'max:999'],
            'services' => ['nullable', 'array'],
            'services.*' => ['integer', Rule::exists('services', 'id')],
            'avatar' => ['nullable', 'image', 'mimes:jpg,jpeg,png,webp', 'max:2048'],
        ]);
    }

    private function profileData(Request $request, array $data): array
    {
        return collect($data)->only([
            'title', 'specialty', 'qualifications', 'registration_number',
            'years_experience', 'languages', 'bio', 'zoom_user',
        ])->all() + [
            'sort_order' => $data['sort_order'] ?? 0,
            'is_public' => $request->boolean('is_public'),
            'offers_telehealth' => $request->boolean('offers_telehealth'),
        ];
    }

    private function storeAvatar(Request $request, User $doctor): void
    {
        if ($request->hasFile('avatar')) {
            if ($doctor->avatar_path) {
                Storage::disk('public')->delete($doctor->avatar_path);
            }
            $doctor->avatar_path = $request->file('avatar')->store('avatars', 'public');
        }
    }
}
