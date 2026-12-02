@extends('layouts.portal')

@section('title', 'Staff users')

@section('actions')
    <a href="{{ route('admin.roles.index') }}" class="btn-secondary btn-sm hidden sm:inline-flex"><x-icon name="shield-check" class="size-4" /> Roles</a>
    <a href="{{ route('admin.staff.create') }}" class="btn-primary btn-sm"><x-icon name="plus" class="size-4" /> Add staff</a>
@endsection

@section('content')
    <form method="GET" class="card mb-5 grid gap-3 p-4 sm:grid-cols-[1fr_auto_auto]">
        <div class="relative">
            <x-icon name="search" class="pointer-events-none absolute left-3.5 top-1/2 size-4 -translate-y-1/2 text-slate-400" />
            <input name="q" value="{{ request('q') }}" placeholder="Search name or email" class="input pl-10">
        </div>
        <select name="role" class="input">
            <option value="">All roles</option>
            <option value="super" @selected(request('role') === 'super')>Super administrators</option>
            @foreach ($roles as $role)
                <option value="{{ $role->id }}" @selected(request('role') == $role->id)>{{ $role->name }}</option>
            @endforeach
        </select>
        <button class="btn-primary">Filter</button>
    </form>

    <div class="card overflow-hidden">
        <div class="overflow-x-auto">
            <table class="min-w-full divide-y divide-slate-200 text-sm">
                <thead class="bg-slate-50 text-left text-xs font-semibold uppercase tracking-wider text-slate-500">
                    <tr>
                        <th class="px-5 py-3">Name</th>
                        <th class="px-5 py-3">Role</th>
                        <th class="px-5 py-3">Status</th>
                        <th class="px-5 py-3">Added</th>
                        <th class="px-5 py-3"></th>
                    </tr>
                </thead>
                <tbody class="divide-y divide-slate-100 bg-white">
                    @forelse ($staff as $member)
                        <tr class="hover:bg-slate-50">
                            <td class="px-5 py-4">
                                <div class="flex items-center gap-3">
                                    <x-avatar :user="$member" size="size-9" text="text-xs" />
                                    <div>
                                        <p class="font-medium text-slate-900">{{ $member->name }} @if ($member->is(auth()->user())) <span class="text-xs font-normal text-slate-400">(you)</span> @endif</p>
                                        <p class="text-slate-500">{{ $member->email }}</p>
                                    </div>
                                </div>
                            </td>
                            <td class="px-5 py-4">
                                <span @class([
                                    'inline-flex items-center gap-1.5 rounded-full px-2.5 py-1 text-xs font-medium',
                                    'bg-brand-700 text-white' => $member->isSuperAdmin(),
                                    'bg-slate-100 text-slate-700' => ! $member->isSuperAdmin() && $member->accessRole,
                                    'bg-amber-50 text-amber-800' => ! $member->isSuperAdmin() && ! $member->accessRole,
                                ])>
                                    @if ($member->isSuperAdmin()) <x-icon name="shield-check" class="size-3.5" /> @endif
                                    {{ $member->role_label }}
                                </span>
                            </td>
                            <td class="px-5 py-4">
                                @if ($member->status === 'active')
                                    <span class="inline-flex items-center gap-1.5 text-brand-700"><span class="size-1.5 rounded-full bg-brand-500"></span> Active</span>
                                @else
                                    <span class="inline-flex items-center gap-1.5 text-rose-600"><span class="size-1.5 rounded-full bg-rose-500"></span> {{ \App\Models\User::STATUSES[$member->status] ?? $member->status }}</span>
                                @endif
                            </td>
                            <td class="px-5 py-4 text-slate-500">{{ $member->created_at->format('j M Y') }}</td>
                            <td class="px-5 py-4 text-right">
                                <a href="{{ route('admin.staff.edit', $member) }}" class="btn-ghost btn-sm"><x-icon name="pencil" class="size-4" /> Edit</a>
                            </td>
                        </tr>
                    @empty
                        <tr><td colspan="5" class="px-5 py-14 text-center text-slate-500">No staff users found.</td></tr>
                    @endforelse
                </tbody>
            </table>
        </div>
    </div>

    <div class="mt-5">{{ $staff->links() }}</div>
@endsection
