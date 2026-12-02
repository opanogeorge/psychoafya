{{-- Triage queue shortcut (page header) – for staff who can triage. --}}
@can('appointments.triage')
    @php $waitingTriage = \App\Models\Appointment::submitted()->whereNull('triage_level')->whereIn('status', ['pending', 'confirmed'])->whereDate('confirmed_for', today())->count(); @endphp
    <a href="{{ route('admin.triage.index') }}" class="btn-secondary btn-sm {{ $waitingTriage ? 'border-rose-200 bg-rose-50 text-rose-700 hover:bg-rose-100' : '' }}">
        <x-icon name="stethoscope" class="size-4" /> Triage queue
        @if ($waitingTriage)<span class="rounded-full bg-rose-600 px-1.5 text-[11px] font-semibold text-white">{{ $waitingTriage }}</span>@endif
    </a>
@endcan
