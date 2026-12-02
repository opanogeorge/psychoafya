@extends('layouts.portal')

@section('title', 'Roles & permissions')

@section('actions')
    <a href="{{ route('admin.roles.create') }}" class="btn-primary btn-sm"><x-icon name="plus" class="size-4" /> New role</a>
@endsection

@section('content')
    <div class="max-w-6xl space-y-6">
        <div class="flex flex-wrap items-start gap-4 rounded-2xl border border-sky-200 bg-sky-50 p-5 text-sm text-sky-900">
            <x-icon name="shield-check" class="size-5 shrink-0" />
            <div class="flex-1">
                <p><strong>How access works.</strong> <strong>Super administrators</strong> can do everything. <strong>Clinic staff</strong> can do only what their role allows. Doctors and patients use their own portals and aren’t affected by these roles.</p>
                <p class="mt-1"><a href="{{ route('admin.staff.index') }}" class="font-semibold underline">Manage staff users →</a></p>
            </div>
        </div>

        {{-- Role cards --}}
        <div class="grid gap-5 md:grid-cols-2 xl:grid-cols-3">
            <div class="card flex flex-col border-brand-200 p-6">
                <div class="flex items-start justify-between gap-3">
                    <div>
                        <h2 class="font-sans text-base font-semibold text-slate-900">Super administrator</h2>
                        <p class="mt-1 text-sm text-slate-500">Built in. Full access to everything, including staff and roles.</p>
                    </div>
                    <span class="rounded-full bg-brand-700 px-2.5 py-1 text-xs font-semibold text-white">All</span>
                </div>
                <p class="mt-auto pt-5 text-sm text-slate-500">{{ \App\Models\User::where('role', 'admin')->count() }} user(s)</p>
            </div>

            @foreach ($roles as $role)
                @php $count = count($role->valid_permissions); @endphp
                <div class="card flex flex-col p-6">
                    <div class="flex items-start justify-between gap-3">
                        <div>
                            <h2 class="font-sans text-base font-semibold text-slate-900">{{ $role->name }}</h2>
                            @if ($role->description)
                                <p class="mt-1 text-sm text-slate-500">{{ $role->description }}</p>
                            @endif
                        </div>
                        <span class="shrink-0 rounded-full bg-slate-100 px-2.5 py-1 text-xs font-semibold text-slate-700">{{ $count }}/{{ $totalPermissions }}</span>
                    </div>

                    <div class="mt-4 h-1.5 overflow-hidden rounded-full bg-slate-100">
                        <div class="h-full rounded-full bg-brand-500" style="width: {{ $totalPermissions ? round($count / $totalPermissions * 100) : 0 }}%"></div>
                    </div>

                    <div class="mt-4 flex flex-wrap gap-1.5">
                        @foreach (collect($role->valid_permissions)->take(6) as $permission)
                            <span class="rounded-md bg-brand-50 px-2 py-0.5 text-xs text-brand-800">{{ \App\Support\Permissions::label($permission) }}</span>
                        @endforeach
                        @if ($count > 6)
                            <span class="rounded-md bg-slate-100 px-2 py-0.5 text-xs text-slate-600">+{{ $count - 6 }} more</span>
                        @endif
                    </div>

                    <div class="mt-auto flex items-center justify-between gap-2 pt-5">
                        <a href="{{ route('admin.staff.index', ['role' => $role->id]) }}" class="text-sm text-slate-500 hover:text-brand-700">{{ $role->users_count }} user(s)</a>
                        <div class="flex gap-1">
                            <a href="{{ route('admin.roles.create', ['copy' => $role->id]) }}" class="btn-ghost btn-sm" title="Duplicate">Duplicate</a>
                            <a href="{{ route('admin.roles.edit', $role) }}" class="btn-secondary btn-sm"><x-icon name="pencil" class="size-4" /> Edit</a>
                        </div>
                    </div>
                </div>
            @endforeach
        </div>

        {{-- Permission matrix --}}
        @if ($roles->isNotEmpty())
            <section class="card overflow-hidden">
                <div class="border-b border-slate-100 px-6 py-4">
                    <h2 class="font-sans text-base font-semibold text-slate-900">Permission overview</h2>
                    <p class="text-sm text-slate-500">Who can do what, at a glance.</p>
                </div>
                <div class="overflow-x-auto">
                    <table class="min-w-full text-sm">
                        <thead class="bg-slate-50 text-left text-xs font-semibold uppercase tracking-wider text-slate-500">
                            <tr>
                                <th class="sticky left-0 bg-slate-50 px-5 py-3">Permission</th>
                                <th class="px-4 py-3 text-center">Super admin</th>
                                @foreach ($roles as $role)
                                    <th class="whitespace-nowrap px-4 py-3 text-center">{{ $role->name }}</th>
                                @endforeach
                            </tr>
                        </thead>
                        <tbody class="divide-y divide-slate-100">
                            @foreach ($groups as $group => $permissions)
                                <tr class="bg-slate-50/60">
                                    <td colspan="{{ $roles->count() + 2 }}" class="sticky left-0 px-5 py-2 text-xs font-semibold uppercase tracking-wider text-brand-700">{{ $group }}</td>
                                </tr>
                                @foreach ($permissions as $key => [$label, $help])
                                    <tr>
                                        <td class="sticky left-0 bg-white px-5 py-3 text-slate-700">{{ $label }}</td>
                                        <td class="px-4 py-3 text-center"><x-icon name="check" class="mx-auto size-4 text-brand-600" /></td>
                                        @foreach ($roles as $role)
                                            <td class="px-4 py-3 text-center">
                                                @if ($role->allows($key))
                                                    <x-icon name="check" class="mx-auto size-4 text-brand-600" />
                                                @else
                                                    <span class="text-slate-300">–</span>
                                                @endif
                                            </td>
                                        @endforeach
                                    </tr>
                                @endforeach
                            @endforeach
                        </tbody>
                    </table>
                </div>
            </section>
        @endif
    </div>
@endsection
