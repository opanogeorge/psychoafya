@extends('layouts.portal')

@section('title', 'Pharmacy details')

@section('content')
    <form method="POST" action="{{ route('pharmacy.details.update') }}" enctype="multipart/form-data" class="card max-w-3xl space-y-6 p-6 sm:p-8">
        @csrf @method('PUT')
        <div>
            <p class="text-lg font-semibold text-slate-900">{{ $pharmacy->name }}</p>
            <p class="text-sm text-slate-500">Licence {{ $pharmacy->licence_no }} · {{ $pharmacy->county }} County. To change the name, licence number or county, contact the clinic.</p>
        </div>

        <div class="grid gap-5 sm:grid-cols-2">
            <div><label class="label" for="town">Town / area</label><input id="town" name="town" value="{{ old('town', $pharmacy->town) }}" required class="input @error('town') input-error @enderror">@error('town')<p class="field-error">{{ $message }}</p>@enderror</div>
            <div><label class="label" for="opening_hours">Opening hours</label><input id="opening_hours" name="opening_hours" value="{{ old('opening_hours', $pharmacy->opening_hours) }}" class="input" placeholder="e.g. Mon–Sat 8am–9pm"></div>
            <div class="sm:col-span-2"><label class="label" for="address">Street, building or landmark</label><input id="address" name="address" value="{{ old('address', $pharmacy->address) }}" required class="input @error('address') input-error @enderror">@error('address')<p class="field-error">{{ $message }}</p>@enderror</div>
            <div><label class="label" for="phone">Phone (SMS alerts)</label><input id="phone" name="phone" value="{{ old('phone', $pharmacy->phone) }}" required class="input @error('phone') input-error @enderror">@error('phone')<p class="field-error">{{ $message }}</p>@enderror</div>
            <div><label class="label" for="email">Email for alerts</label><input id="email" type="email" name="email" value="{{ old('email', $pharmacy->email) }}" class="input @error('email') input-error @enderror">@error('email')<p class="field-error">{{ $message }}</p>@enderror</div>
            <div><label class="label" for="pharmacist_name">Pharmacist in charge</label><input id="pharmacist_name" name="pharmacist_name" value="{{ old('pharmacist_name', $pharmacy->pharmacist_name) }}" required class="input"></div>
            <div><label class="label" for="pharmacist_reg_no">PPB registration no.</label><input id="pharmacist_reg_no" name="pharmacist_reg_no" value="{{ old('pharmacist_reg_no', $pharmacy->pharmacist_reg_no) }}" class="input"></div>
            <label class="flex items-center gap-3 rounded-xl border border-slate-200 bg-white px-4 py-3 text-sm has-[:checked]:border-brand-500 has-[:checked]:bg-brand-50 sm:col-span-2">
                <input type="checkbox" name="delivers" value="1" class="size-4 accent-brand-700" @checked(old('delivers', $pharmacy->delivers))> We deliver to patients
            </label>
        </div>

        <div class="grid gap-5 border-t border-slate-200 pt-6 sm:grid-cols-2">
            <p class="text-sm font-semibold text-slate-900 sm:col-span-2">Renewed premises licence</p>
            <div><label class="label" for="licence_expires_on">Valid until</label><input id="licence_expires_on" type="date" name="licence_expires_on" value="{{ old('licence_expires_on', $pharmacy->licence_expires_on?->format('Y-m-d')) }}" class="input"></div>
            <div><label class="label" for="licence_file">New copy (PDF or photo)</label><input id="licence_file" type="file" name="licence_file" accept=".pdf,image/*" class="input">@error('licence_file')<p class="field-error">{{ $message }}</p>@enderror</div>
        </div>

        <button class="btn-primary">Save details</button>
    </form>
@endsection
