<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\Role;
use App\Models\User;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Storage;
use Illuminate\Validation\Rule;
use Illuminate\Validation\Rules\Password;

/**
 * Admin-panel users: super administrators and clinic staff with a role.
 * (Doctors and patients are managed on their own pages.)
 */
class StaffController extends Controller
{
    public function index(Request $request)
    {
        $staff = User::whereIn('role', ['admin', 'staff'])
            ->with('accessRole')
            ->when($request->filled('role'), function ($q) use ($request) {
                $request->role === 'super'
                    ? $q->where('role', 'admin')
                    : $q->where('role', 'staff')->where('role_id', $request->role);
            })
            ->when($request->filled('q'), fn ($q) => $q->where(fn ($w) => $w
                ->where('name', 'like', '%'.$request->q.'%')
                ->orWhere('email', 'like', '%'.$request->q.'%')))
            ->orderByRaw("CASE role WHEN 'admin' THEN 0 ELSE 1 END")
            ->orderBy('name')
            ->paginate(25)
            ->withQueryString();

        return view('admin.staff.index', [
            'staff' => $staff,
            'roles' => Role::orderBy('name')->get(),
        ]);
    }

    public function create()
    {
        $member = new User();
        $member->role = 'staff';
        $member->status = 'active';

        return view('admin.staff.form', ['member' => $member, 'roles' => Role::orderBy('name')->get()]);
    }

    public function store(Request $request)
    {
        $data = $this->validated($request);

        $member = new User([
            'name' => $data['name'],
            'email' => $data['email'],
            'phone' => $data['phone'] ?? null,
            'password' => $data['password'],
        ]);
        $member->role = $data['account_type'];
        $member->role_id = $data['account_type'] === 'staff' ? $data['role_id'] : null;
        $member->status = $data['status'];
        $member->email_verified_at = now();
        $member->save();

        return redirect()->route('admin.staff.index')->with('status', "{$member->name} added as {$member->fresh()->role_label}.");
    }

    public function edit(User $staff)
    {
        abort_unless($staff->canAccessAdmin(), 404);

        return view('admin.staff.form', ['member' => $staff, 'roles' => Role::orderBy('name')->get()]);
    }

    public function update(Request $request, User $staff)
    {
        abort_unless($staff->canAccessAdmin(), 404);
        $data = $this->validated($request, $staff);

        if ($error = $this->guardSelfAndLastAdmin($request->user(), $staff, $data['account_type'], $data['status'])) {
            return back()->withInput()->withErrors(['account_type' => $error]);
        }

        $staff->fill([
            'name' => $data['name'],
            'email' => $data['email'],
            'phone' => $data['phone'] ?? null,
        ]);
        if (! empty($data['password'])) {
            $staff->password = $data['password'];
        }
        $staff->role = $data['account_type'];
        $staff->role_id = $data['account_type'] === 'staff' ? $data['role_id'] : null;
        $staff->status = $data['status'];
        $staff->save();

        return redirect()->route('admin.staff.index')->with('status', "{$staff->name} updated.");
    }

    public function destroy(Request $request, User $staff)
    {
        abort_unless($staff->canAccessAdmin(), 404);

        if ($error = $this->guardSelfAndLastAdmin($request->user(), $staff, 'removed', 'removed')) {
            return back()->with('status', $error);
        }

        if ($staff->avatar_path) {
            Storage::disk('public')->delete($staff->avatar_path);
        }
        $name = $staff->name;
        $staff->delete();

        return redirect()->route('admin.staff.index')->with('status', "{$name} removed.");
    }

    /** Stop people locking themselves (or everyone) out. */
    private function guardSelfAndLastAdmin(User $me, User $target, string $newType, string $newStatus): ?string
    {
        $losingSuperAdmin = $target->isSuperAdmin() && ($newType !== 'admin' || $newStatus !== 'active');

        if ($losingSuperAdmin && $me->is($target)) {
            return 'You can’t remove your own super administrator access. Ask another super administrator to do it.';
        }

        if ($losingSuperAdmin && User::where('role', 'admin')->where('status', 'active')->count() <= 1) {
            return 'This is the only active super administrator. Make someone else a super administrator first.';
        }

        return null;
    }

    private function validated(Request $request, ?User $member = null): array
    {
        return $request->validate([
            'name' => ['required', 'string', 'max:120'],
            'email' => ['required', 'email', 'max:150', Rule::unique('users', 'email')->ignore($member?->id)],
            'phone' => ['nullable', 'string', 'max:30'],
            'account_type' => ['required', Rule::in(['admin', 'staff'])],
            'role_id' => ['required_if:account_type,staff', 'nullable', Rule::exists('roles', 'id')],
            'status' => ['required', Rule::in(['active', 'suspended'])],
            'password' => [$member ? 'nullable' : 'required', 'confirmed', Password::min(8)->letters()->numbers()],
        ], [
            'role_id.required_if' => 'Choose a role for this staff member.',
        ]);
    }
}
