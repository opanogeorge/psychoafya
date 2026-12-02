{{-- Confirm date & time: pre-filled from the day and session the patient chose, but changeable. --}}
@php
    [$suggestDate, $suggestTime] = \App\Services\ClinicSchedule::suggestedConfirm($appointment);
    $cDate = old('confirmed_date', $suggestDate);
    $cTime = old('confirmed_time', $suggestTime);
    $slotMap = \App\Services\ClinicSchedule::confirmSlots();
    $busy = \App\Services\ClinicSchedule::busyTimes($appointment->doctor_id, $appointment->id);
    $prefDate = $appointment->preferred_date?->toDateString();
@endphp
<div data-confirm-time
     data-slots='@json($slotMap)'
     data-busy='@json($busy)'
     data-selected="{{ $cTime }}"
     data-preferred-session="{{ $appointment->preferred_time }}"
     data-preferred-date="{{ $prefDate }}">
    <span class="label">Confirmed date &amp; time</span>
    <div class="grid gap-2 sm:grid-cols-2">
        <div>
            <label for="confirmed_date" class="sr-only">Date</label>
            <input id="confirmed_date" type="date" name="confirmed_date" value="{{ $cDate }}" data-confirm-date
                   class="input @error('confirmed_for') input-error @enderror">
        </div>
        <div>
            <label for="confirmed_time" class="sr-only">Time</label>
            <select id="confirmed_time" name="confirmed_time" data-confirm-select
                    class="input @error('confirmed_for') input-error @enderror">
                <option value="">Choose a time…</option>
                @if ($cTime)
                    <option value="{{ $cTime }}" selected>{{ \Illuminate\Support\Carbon::parse($cTime)->format('g:i a') }}</option>
                @endif
            </select>
        </div>
    </div>
    <p class="mt-1 text-xs text-slate-500" data-confirm-hint>
        Patient asked for <strong>{{ $appointment->preferred_date?->format('D j M') }}</strong>, {{ $appointment->time_label }}. You can pick another day or time.
    </p>
    @error('confirmed_for') <p class="field-error">{{ $message }}</p> @enderror
</div>
