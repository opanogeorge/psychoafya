@extends('layouts.portal')

@section('title', $role->exists ? 'Edit role: '.$role->name : 'New role')

@section('actions')
    <a href="{{ route('admin.roles.index') }}" class="btn-secondary btn-sm">&larr; Roles</a>
@endsection

@section('content')
    @php $selected = old('permissions', $role->permissions ?? []); @endphp

    <form method="POST" action="{{ $role->exists ? route('admin.roles.update', $role) : route('admin.roles.store') }}"
          class="grid max-w-6xl gap-6 xl:grid-cols-[1fr_20rem]">
        @csrf
        @if ($role->exists) @method('PUT') @endif

        <div class="space-y-6">
            <section class="card grid gap-5 p-6 sm:grid-cols-2">
                <div>
                    <label for="name" class="label">Role name</label>
                    <input id="name" name="name" value="{{ old('name', $role->name) }}" required placeholder="e.g. Receptionist" class="input @error('name') input-error @enderror">
                    @error('name') <p class="field-error">{{ $message }}</p> @enderror
                </div>
                <div>
                    <label for="description" class="label">Description <span class="font-normal text-slate-400">(optional)</span></label>
                    <input id="description" name="description" value="{{ old('description', $role->description) }}" placeholder="What this person does" class="input">
                </div>
            </section>

            <section class="card overflow-hidden" data-permission-matrix>
                <div class="flex flex-wrap items-center justify-between gap-3 border-b border-slate-100 px-6 py-4">
                    <div>
                        <h2 class="font-sans text-base font-semibold text-slate-900">Permissions</h2>
                        <p class="text-sm text-slate-500"><span data-permission-count>{{ count($selected) }}</span> selected</p>
                    </div>
                    <div class="flex gap-2">
                        <button type="button" class="btn-ghost btn-sm" data-permission-all>Select all</button>
                        <button type="button" class="btn-ghost btn-sm" data-permission-none>Clear</button>
                    </div>
                </div>

                <div class="divide-y divide-slate-100">
                    @foreach ($groups as $group => $permissions)
                        <fieldset class="px-6 py-5" data-permission-group>
                            <div class="flex items-center justify-between gap-3">
                                <legend class="text-xs font-semibold uppercase tracking-wider text-brand-700">{{ $group }}</legend>
                                <label class="flex items-center gap-2 text-xs text-slate-500">
                                    <input type="checkbox" class="size-3.5 accent-brand-700" data-permission-group-toggle> All in {{ strtolower($group) }}
                                </label>
                            </div>
                            <div class="mt-3 grid gap-2 md:grid-cols-2">
                                @foreach ($permissions as $key => [$label, $help])
                                    <label class="flex cursor-pointer items-start gap-3 rounded-xl border border-slate-200 p-3.5 transition hover:border-brand-200 has-[:checked]:border-brand-400 has-[:checked]:bg-brand-50/60">
                                        <input type="checkbox" name="permissions[]" value="{{ $key }}" class="mt-0.5 size-4 accent-brand-700" data-permission
                                               @checked(in_array($key, $selected, true))>
                                        <span>
                                            <span class="block text-sm font-medium text-slate-900">{{ $label }}</span>
                                            @if ($help) <span class="mt-0.5 block text-xs text-slate-500">{{ $help }}</span> @endif
                                            @if ($key === 'users.manage')
                                                <span class="mt-1 inline-flex items-center gap-1 text-xs font-medium text-amber-700"><x-icon name="alert" class="size-3.5" /> Someone with this can give themselves any permission.</span>
                                            @endif
                                        </span>
                                    </label>
                                @endforeach
                            </div>
                        </fieldset>
                    @endforeach
                </div>
                @error('permissions.*') <p class="field-error px-6 pb-4">{{ $message }}</p> @enderror
            </section>
        </div>

        <aside class="space-y-5 xl:sticky xl:top-24 xl:self-start">
            <div class="card space-y-4 p-6 text-sm text-slate-600">
                <p class="font-semibold text-slate-900">Tips</p>
                <p>Give each person only what they need for their job.</p>
                <p>Choosing “Manage” or “Delete” automatically includes “View” for the same area.</p>
                <p><strong>Clinical notes</strong> are sensitive. Keep them to clinical staff.</p>
                @if ($role->exists)
                    <p class="rounded-lg bg-slate-50 p-3 text-xs">{{ $role->users_count }} staff member(s) have this role. Changes apply to them straight away.</p>
                @endif
            </div>
            <button class="btn-primary w-full" data-loading-text="Saving…">{{ $role->exists ? 'Save role' : 'Create role' }}</button>
        </aside>
    </form>

    @if ($role->exists)
        <form method="POST" action="{{ route('admin.roles.destroy', $role) }}" class="mt-6" data-confirm="Delete the “{{ $role->name }}” role?">
            @csrf @method('DELETE')
            <button class="btn-ghost btn-sm text-rose-600 hover:bg-rose-50"><x-icon name="trash" class="size-4" /> Delete role</button>
        </form>
    @endif
@endsection
