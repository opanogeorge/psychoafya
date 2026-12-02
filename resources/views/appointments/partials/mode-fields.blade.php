{{-- Inside the staff/doctor update form: visit type + manual video link. Expects $appointment. --}}
@php
    $modeNow = old('mode', $appointment->mode);
    $zoomAuto = \App\Services\Zoom::enabled();
@endphp
<div>
    <label for="mode" class="label">Visit type</label>
    <select id="mode" name="mode" class="input" data-mode-select>
        @foreach (config('psychoafia.modes') as $key => $label)
            <option value="{{ $key }}" @selected($modeNow === $key)>{{ $label }}</option>
        @endforeach
    </select>
</div>

<div data-video-fields @class(['space-y-3 rounded-xl border border-sky-200 bg-sky-50/60 p-4', 'hidden' => $modeNow !== 'telepsychiatry'])>
    <p class="flex items-center gap-2 text-sm font-medium text-sky-900"><x-icon name="video" class="size-4" /> Video link</p>
    @if ($zoomAuto && $appointment->meeting_provider !== 'manual')
        <p class="text-xs text-sky-900">A Zoom meeting is created automatically when you confirm with a date and time. To use a different link instead, paste it below.</p>
    @else
        <p class="text-xs text-sky-900">Paste the meeting link (Zoom, Google Meet, Microsoft Teams…). It’s sent to the patient when you confirm.</p>
    @endif
    <div>
        <label for="meeting_join_url" class="sr-only">Meeting link</label>
        <input id="meeting_join_url" type="url" name="meeting_join_url" placeholder="https://…"
               value="{{ old('meeting_join_url', $appointment->meeting_provider === 'manual' ? $appointment->meeting_join_url : '') }}"
               class="input @error('meeting_join_url') input-error @enderror">
        @error('meeting_join_url') <p class="field-error">{{ $message }}</p> @enderror
    </div>
    <div>
        <label for="meeting_password" class="sr-only">Passcode</label>
        <input id="meeting_password" name="meeting_password" placeholder="Passcode (optional)"
               value="{{ old('meeting_password', $appointment->meeting_provider === 'manual' ? $appointment->meeting_password : '') }}" class="input">
    </div>
</div>
