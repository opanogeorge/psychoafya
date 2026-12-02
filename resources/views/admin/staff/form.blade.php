@extends('layouts.portal')

@section('title', $member->exists ? 'Edit '.$member->name : 'Add staff member')

@section('actions')
    <a href="{{ route('admin.staff.index') }}" class="btn-secondary btn-sm">&larr; Staff</a>
@endsection

@section('content')
    @php $type = old('account_type', $member->role === 'admin' ? 'admin' : 'staff'); @endphp

    <form method="POST" action="{{ $member->exists ? route('admin.staff.update', $member) : route('admin.staff.store') }}"
          class="grid max-w-5xl gap-6 xl:grid-cols-[1.4fr_1fr]">
        @csrf
        @if ($member->exists) @method('PUT') @endif

        <section class="card space-y-5 p-6">
            <h2 class="font-sans text-base font-semibold text-slate-900">Details</h2>
            <div>
                <label for="name" class="label">Full name</label>
                <input id="name" name="name" value="{{ old('name', $member->name) }}" required class="input @error('name') input-error @enderror">
                @error('name') <p class="field-error">{{ $message }}</p> @enderror
            </div>
            <div class="grid gap-5 sm:grid-cols-2">
                <div>
                    <label for="email" class="label">Email (used to log in)</label>
                    <input id="email" type="email" name="email" value="{{ old('email', $member->email) }}" required class="input @error('email') input-error @enderror">
                    @error('email') <p class="field-error">{{ $message }}</p> @enderror
                </div>
                <div>
                    <label for="phone" class="label">Phone</label>
                    <input id="phone" name="phone" value="{{ old('phone', $member->phone) }}" class="input">
                </div>
                <div>
                    <label for="password" class="label">{{ $member->exists ? 'New password' : 'Password' }} @if ($member->exists)<span class="font-normal text-slate-400">(leave blank to keep)</span>@endif</label>
                    <input id="password" type="password" name="password" autocomplete="new-password" class="input @error('password') input-error @enderror">
                    @error('password') <p class="field-error">{{ $message }}</p> @else <p class="mt-1.5 text-xs text-slate-500">At least 8 characters, letters and numbers.</p> @enderror
                </div>
                <div>
                    <label for="password_confirmation" class="label">Confirm password</label>
                    <input id="password_confirmation" type="password" name="password_confirmation" autocomplete="new-password" class="input">
                </div>
            </div>
        </section>

        <div class="space-y-6">
            <section class="card space-y-4 p-6">
                <h2 class="font-sans text-base font-semibold text-slate-900">Access</h2>

                <div class="space-y-2">
                    <label class="flex cursor-pointer items-start gap-3 rounded-xl border border-slate-200 p-4 has-[:checked]:border-brand-500 has-[:checked]:bg-brand-50">
                        <input type="radio" name="account_type" value="staff" class="mt-1 accent-brand-700" data-toggle-role @checked($type === 'staff')>
                        <span>
                            <span class="block text-sm font-medium text-slate-900">Clinic staff</span>
                            <span class="block text-xs text-slate-500">Can do only what their role allows.</span>
                        </span>
                    </label>
                    <label class="flex cursor-pointer items-start gap-3 rounded-xl border border-slate-200 p-4 has-[:checked]:border-brand-500 has-[:checked]:bg-brand-50">
                        <input type="radio" name="account_type" value="admin" class="mt-1 accent-brand-700" data-toggle-role @checked($type === 'admin')>
                        <span>
                            <span class="block text-sm font-medium text-slate-900">Super administrator</span>
                            <span class="block text-xs text-slate-500">Full access to everything, including staff and roles.</span>
                        </span>
                    </label>
                    @error('account_type') <p class="field-error">{{ $message }}</p> @enderror
                </div>

                <div id="role-picker" @class(['hidden' => $type === 'admin'])>
                    <label for="role_id" class="label">Role</label>
                    <select id="role_id" name="role_id" class="input @error('role_id') input-error @enderror">
                        <option value="">Choose a role…</option>
                        @foreach ($roles as $role)
                            <option value="{{ $role->id }}" @selected((string) old('role_id', $member->role_id) === (string) $role->id)>{{ $role->name }}</option>
                        @endforeach
                    </select>
                    @error('role_id') <p class="field-error">{{ $message }}</p> @enderror
                    <p class="mt-1.5 text-xs text-slate-500"><a href="{{ route('admin.roles.index') }}" class="text-brand-700 underline" target="_blank">See what each role can do</a> · <a href="{{ route('admin.roles.create') }}" class="text-brand-700 underline" target="_blank">Create a role</a></p>
                </div>

                <div>
                    <label for="status" class="label">Status</label>
                    <select id="status" name="status" class="input">
                        <option value="active" @selected(old('status', $member->status) === 'active')>Active – can log in</option>
                        <option value="suspended" @selected(old('status', $member->status) === 'suspended')>Suspended – cannot log in</option>
                    </select>
                </div>
            </section>

            <button class="btn-primary w-full" data-loading-text="Saving…">{{ $member->exists ? 'Save changes' : 'Add staff member' }}</button>
        </div>
    </form>

    @if ($member->exists && ! $member->is(auth()->user()))
        <form method="POST" action="{{ route('admin.staff.destroy', $member) }}" class="mt-6" data-confirm="Remove {{ $member->name }}’s account? They will no longer be able to log in.">
            @csrf @method('DELETE')
            <button class="btn-ghost btn-sm text-rose-600 hover:bg-rose-50"><x-icon name="trash" class="size-4" /> Remove account</button>
        </form>
    @endif
@endsection
