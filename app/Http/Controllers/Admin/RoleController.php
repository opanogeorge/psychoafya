<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\Role;
use App\Support\Permissions;
use Illuminate\Http\Request;
use Illuminate\Support\Str;
use Illuminate\Validation\Rule;

class RoleController extends Controller
{
    public function index()
    {
        $roles = Role::withCount('users')->orderBy('name')->get();

        return view('admin.roles.index', [
            'roles' => $roles,
            'groups' => Permissions::groups(),
            'totalPermissions' => count(Permissions::all()),
        ]);
    }

    public function create(Request $request)
    {
        $role = new Role(['permissions' => ['dashboard.view']]);

        // "Duplicate" button: start from an existing role's permissions.
        if ($copy = Role::find($request->query('copy'))) {
            $role->fill([
                'name' => $copy->name.' (copy)',
                'description' => $copy->description,
                'permissions' => $copy->permissions,
            ]);
        }

        return view('admin.roles.form', ['role' => $role, 'groups' => Permissions::groups()]);
    }

    public function store(Request $request)
    {
        $role = Role::create($this->validated($request));

        return redirect()->route('admin.roles.index')->with('status', "Role “{$role->name}” created.");
    }

    public function edit(Role $role)
    {
        $role->loadCount('users');

        return view('admin.roles.form', ['role' => $role, 'groups' => Permissions::groups()]);
    }

    public function update(Request $request, Role $role)
    {
        $role->update($this->validated($request, $role));

        return redirect()->route('admin.roles.index')->with('status', "Role “{$role->name}” updated. Changes apply on the next page each user opens.");
    }

    public function destroy(Role $role)
    {
        if ($role->users()->exists()) {
            return back()->with('status', "“{$role->name}” is still assigned to {$role->users()->count()} staff member(s). Move them to another role first.");
        }

        $name = $role->name;
        $role->delete();

        return redirect()->route('admin.roles.index')->with('status', "Role “{$name}” deleted.");
    }

    private function validated(Request $request, ?Role $role = null): array
    {
        $data = $request->validate([
            'name' => ['required', 'string', 'max:80', Rule::unique('roles', 'name')->ignore($role?->id)],
            'description' => ['nullable', 'string', 'max:255'],
            'permissions' => ['nullable', 'array'],
            'permissions.*' => ['string', Rule::in(Permissions::all())],
        ]);

        $permissions = $data['permissions'] ?? [];

        // Managing something implies being able to see it.
        $implied = [
            'appointments.manage' => 'appointments.view',
            'appointments.delete' => 'appointments.view',
            'appointments.clinical_notes' => 'appointments.view',
            'appointments.triage' => 'appointments.view',
            'inventory.manage' => 'inventory.view',
            'forms.manage' => 'appointments.view',
            'inventory.adjust' => 'inventory.view',
            'doctors.manage' => 'doctors.view',
            'doctors.approve' => 'doctors.view',
            'patients.manage' => 'patients.view',
            'messages.delete' => 'messages.view',
        ];
        foreach ($implied as $permission => $needs) {
            if (in_array($permission, $permissions, true) && ! in_array($needs, $permissions, true)) {
                $permissions[] = $needs;
            }
        }

        return [
            'name' => $data['name'],
            'slug' => $role?->slug ?? $this->uniqueSlug($data['name']),
            'description' => $data['description'] ?? null,
            'permissions' => array_values(array_unique($permissions)),
        ];
    }

    private function uniqueSlug(string $name): string
    {
        $base = Str::slug($name) ?: 'role';
        $slug = $base;
        $i = 2;
        while (Role::where('slug', $slug)->exists()) {
            $slug = $base.'-'.$i++;
        }

        return $slug;
    }
}
