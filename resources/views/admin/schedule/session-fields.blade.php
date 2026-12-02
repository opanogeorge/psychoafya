{{-- Fields for adding/editing a session. Expects $s (ClinicSession). --}}
<div class="grid gap-3 sm:grid-cols-4">
    <div class="sm:col-span-2">
        <label class="label">Name</label>
        <input name="name" value="{{ $s->name }}" placeholder="e.g. Morning" class="input" required>
    </div>
    <div>
        <label class="label">Starts</label>
        <input type="time" name="start_time" value="{{ $s->start_time ? substr($s->start_time, 0, 5) : '08:00' }}" class="input" required>
    </div>
    <div>
        <label class="label">Ends</label>
        <input type="time" name="end_time" value="{{ $s->end_time ? substr($s->end_time, 0, 5) : '12:00' }}" class="input" required>
    </div>
    <div>
        <label class="label">Places</label>
        <input type="number" min="1" name="capacity" value="{{ $s->capacity }}" placeholder="No limit" class="input">
    </div>
    <div class="sm:col-span-3">
        <label class="label">Visit types</label>
        <select name="mode" class="input">
            @foreach (\App\Models\ClinicSession::MODES as $key => $label)
                <option value="{{ $key }}" @selected($s->mode === $key)>{{ $label }}</option>
            @endforeach
        </select>
    </div>
</div>
<div>
    <p class="label">Runs on</p>
    <div class="grid grid-cols-7 gap-1.5">
        @foreach (\App\Models\ClinicSession::WEEKDAYS as $num => $label)
            <label class="flex cursor-pointer items-center justify-center rounded-lg border border-slate-200 py-2 text-xs font-semibold text-slate-600 has-[:checked]:border-brand-600 has-[:checked]:bg-brand-50 has-[:checked]:text-brand-800">
                <input type="checkbox" name="days[]" value="{{ $num }}" class="sr-only" @checked(in_array($num, array_map('intval', $s->days ?? [])))>
                {{ $label }}
            </label>
        @endforeach
    </div>
    <p class="mt-1 text-xs text-slate-500">A session only shows on days the clinic is open (set on the left).</p>
</div>
<div>
    <p class="label">Services offered in this session</p>
    @php $attached = $s->exists ? $s->services->pluck('id')->all() : []; @endphp
    <div class="grid gap-1.5 sm:grid-cols-2">
        @foreach ($services as $service)
            <label class="flex cursor-pointer items-center gap-2.5 rounded-lg border border-slate-200 bg-white px-3 py-2 text-sm text-slate-700 has-[:checked]:border-brand-500 has-[:checked]:bg-brand-50">
                <input type="checkbox" name="services[]" value="{{ $service->id }}" class="size-4 accent-brand-700" @checked(in_array($service->id, $attached))>
                <span class="truncate">{{ $service->name }}</span>
                @unless ($service->is_active) <span class="text-[10px] text-slate-400">(hidden)</span> @endunless
            </label>
        @endforeach
    </div>
    <p class="mt-1 text-xs text-slate-500">Leave all unticked to offer <strong>every service</strong> in this session.</p>
</div>
<div>
    <p class="label">Clinicians working in this session</p>
    @php $rota = $s->exists ? $s->doctors->pluck('id')->all() : []; @endphp
    @if ($doctors->isEmpty())
        <p class="text-xs text-slate-500">No active doctors yet. Add or approve them in Doctors.</p>
    @else
        <div class="grid gap-1.5 sm:grid-cols-2">
            @foreach ($doctors as $doc)
                <label class="flex cursor-pointer items-center gap-2.5 rounded-lg border border-slate-200 bg-white px-3 py-2 text-sm text-slate-700 has-[:checked]:border-brand-500 has-[:checked]:bg-brand-50">
                    <input type="checkbox" name="doctors[]" value="{{ $doc->id }}" class="size-4 accent-brand-700" @checked(in_array($doc->id, $rota))>
                    <span class="truncate">{{ $doc->display_name }}</span>
                </label>
            @endforeach
        </div>
        <p class="mt-1 text-xs text-slate-500">Leave all unticked if <strong>any clinician</strong> may see patients in this session. If only one is ticked, bookings are assigned to them automatically.</p>
    @endif
</div>
