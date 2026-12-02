{{-- Licence copy + number + activation/expiry dates, with optional AI reading. $numberValue, $showNumber (bool) --}}
@php
    $showNumber = $showNumber ?? true;
    $aiOn = \App\Services\AiAssistant::canReadLicenses();
@endphp
<div class="space-y-4" data-license-reader="{{ $aiOn ? route('license.read') : '' }}">
    <div>
        <label for="license_file" class="label">Copy of current practising licence <span class="text-rose-600">*</span></label>
        <label for="license_file" class="flex cursor-pointer items-center gap-4 rounded-2xl border-2 border-dashed border-slate-300 bg-slate-50/60 p-4 transition hover:border-brand-400 hover:bg-brand-50/40 @error('license_file') border-rose-300 bg-rose-50/40 @enderror">
            <span class="grid size-11 shrink-0 place-items-center rounded-xl bg-white text-brand-700 shadow-sm"><x-icon name="file-text" class="size-5" /></span>
            <span class="min-w-0 text-sm">
                <span class="block font-medium text-slate-900" data-license-filename>Choose a PDF or photo of your licence</span>
                <span class="block text-xs text-slate-500">PDF, JPG or PNG · max {{ round(config('psychoafia.licenses.max_upload_kb', 5120) / 1024) }} MB{{ $aiOn ? ' · we’ll read the dates for you' : '' }}</span>
            </span>
        </label>
        <input id="license_file" type="file" name="license_file" accept=".pdf,.jpg,.jpeg,.png,.webp,application/pdf,image/*" class="sr-only" data-license-input>
        @error('license_file') <p class="field-error">{{ $message }}</p> @enderror
    </div>

    <div class="hidden rounded-xl px-4 py-3 text-sm" role="status" data-license-status></div>
    <input type="hidden" name="license_ai" value="{{ old('license_ai') }}" data-license-token>

    <div class="grid gap-4 sm:grid-cols-{{ $showNumber ? '3' : '2' }}">
        @if ($showNumber)
            <div>
                <label for="lic_registration_number" class="label">Licence / registration number <span class="text-rose-600">*</span></label>
                <input id="lic_registration_number" name="registration_number" value="{{ old('registration_number', $numberValue ?? '') }}" class="input @error('registration_number') input-error @enderror" placeholder="e.g. KMPDC no." data-license-number>
                @error('registration_number') <p class="field-error">{{ $message }}</p> @enderror
            </div>
        @endif
        <div>
            <label for="license_issued_on" class="label">Activation (issue) date <span class="text-rose-600">*</span></label>
            <input id="license_issued_on" type="date" name="license_issued_on" value="{{ old('license_issued_on') }}" max="{{ today()->toDateString() }}" class="input @error('license_issued_on') input-error @enderror" data-license-issued>
            @error('license_issued_on') <p class="field-error">{{ $message }}</p> @enderror
        </div>
        <div>
            <label for="license_expires_on" class="label">Expiry date <span class="text-rose-600">*</span></label>
            <input id="license_expires_on" type="date" name="license_expires_on" value="{{ old('license_expires_on') }}" class="input @error('license_expires_on') input-error @enderror" data-license-expires>
            @error('license_expires_on') <p class="field-error">{{ $message }}</p> @enderror
        </div>
    </div>
    <p class="text-xs text-slate-500" data-license-days></p>
</div>
