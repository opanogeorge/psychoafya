@extends('layouts.portal')

@section('title', 'Services')

@section('actions')
    <a href="{{ route('admin.services.create') }}" class="btn-primary btn-sm"><x-icon name="plus" class="size-4" /> Add service</a>
@endsection

@section('content')
    <div class="card overflow-hidden">
        <div class="overflow-x-auto">
            <table class="min-w-full divide-y divide-slate-200 text-sm">
                <thead class="bg-slate-50 text-left text-xs font-semibold uppercase tracking-wider text-slate-500">
                    <tr>
                        <th class="px-5 py-3">Order</th>
                        <th class="px-5 py-3">Service</th>
                        <th class="px-5 py-3">Duration</th>
                        <th class="px-5 py-3">Fee</th>
                        <th class="px-5 py-3">Bookings</th>
                        <th class="px-5 py-3">Visible</th>
                        <th class="px-5 py-3"></th>
                    </tr>
                </thead>
                <tbody class="divide-y divide-slate-100 bg-white">
                    @forelse ($services as $service)
                        <tr>
                            <td class="px-5 py-4 text-slate-500">{{ $service->sort_order }}</td>
                            <td class="px-5 py-4">
                                <div class="flex items-center gap-3">
                                    <span class="grid size-9 place-items-center rounded-lg bg-brand-50 text-brand-700"><x-icon :name="$service->icon" class="size-4" /></span>
                                    <div>
                                        <p class="font-medium text-slate-900">{{ $service->name }}</p>
                                        <p class="text-xs text-slate-500">/services/{{ $service->slug }}</p>
                                    </div>
                                </div>
                            </td>
                            <td class="px-5 py-4 text-slate-600">{{ $service->duration_minutes ? $service->duration_minutes.' min' : '—' }}</td>
                            <td class="px-5 py-4 text-slate-600">
                                {{ $service->fee_label ?? 'Free' }}
                                @if ($service->payment_exempt)
                                    <span class="ml-1 rounded bg-emerald-50 px-1.5 py-0.5 text-[10px] font-semibold uppercase text-emerald-700">Exempt</span>
                                @endif
                            </td>
                            <td class="px-5 py-4 text-slate-600">{{ $service->appointments_count }}</td>
                            <td class="px-5 py-4">
                                @if ($service->is_active)
                                    <span class="rounded-full bg-brand-50 px-2.5 py-1 text-xs font-medium text-brand-700">Live</span>
                                @else
                                    <span class="rounded-full bg-slate-100 px-2.5 py-1 text-xs font-medium text-slate-600">Hidden</span>
                                @endif
                            </td>
                            <td class="whitespace-nowrap px-5 py-4 text-right">
                                <a href="{{ route('admin.services.edit', $service) }}" class="btn-ghost btn-sm"><x-icon name="pencil" class="size-4" /> Edit</a>
                                <form method="POST" action="{{ route('admin.services.destroy', $service) }}" class="inline" data-confirm="Delete “{{ $service->name }}”? Existing appointments are kept.">
                                    @csrf @method('DELETE')
                                    <button class="btn-ghost btn-sm text-rose-600 hover:bg-rose-50"><x-icon name="trash" class="size-4" /></button>
                                </form>
                            </td>
                        </tr>
                    @empty
                        <tr><td colspan="7" class="px-5 py-14 text-center text-slate-500">No services yet.</td></tr>
                    @endforelse
                </tbody>
            </table>
        </div>
    </div>
@endsection
