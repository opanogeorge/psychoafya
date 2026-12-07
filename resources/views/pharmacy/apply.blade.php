@extends('layouts.app')

@section('title', 'Become a partner pharmacy')

@section('content')
    <section class="bg-gradient-to-br from-brand-50 via-sand-50 to-white py-16">
        <div class="container-site max-w-3xl">
            <div class="text-center">
                <span class="eyebrow"><x-icon name="pill" class="size-4" /> For registered pharmacies</span>
                <h1 class="mt-5 text-4xl font-medium tracking-tight">Become a partner pharmacy</h1>
                <p class="mx-auto mt-3 max-w-xl text-slate-600">Receive prescriptions for {{ config('psychoafia.name') }} patients who live near you. Our clinicians send each prescription straight to your pharmacy portal, with an SMS and email alert.</p>
            </div>

            <div class="mt-8 grid gap-3 text-sm sm:grid-cols-3">
                @foreach ([['send', 'Prescriptions sent to you', 'Clinicians choose a pharmacy near the patient.'], ['check', 'Verified & one-time', 'Each prescription can only be dispensed once.'], ['phone', 'Patients alerted', 'They get an SMS when you mark it ready.']] as [$ic, $t, $d])
                    <div class="rounded-2xl border border-slate-200 bg-white p-4">
                        <p class="font-semibold text-slate-900">{{ $t }}</p>
                        <p class="mt-1 text-slate-600">{{ $d }}</p>
                    </div>
                @endforeach
            </div>

            <form method="POST" action="{{ route('pharmacies.apply.store') }}" enctype="multipart/form-data" class="card mt-8 space-y-8 p-7 sm:p-9" novalidate>
                @csrf

                <fieldset class="grid gap-5 sm:grid-cols-2">
                    <legend class="mb-4 font-serif text-xl font-medium text-brand-900 sm:col-span-2">The pharmacy</legend>
                    <div class="sm:col-span-2">
                        <label for="name" class="label">Pharmacy name</label>
                        <input id="name" name="name" value="{{ old('name') }}" required class="input @error('name') input-error @enderror" placeholder="As on your premises licence">
                        @error('name') <p class="field-error">{{ $message }}</p> @enderror
                    </div>
                    <div>
                        <label for="licence_no" class="label">PPB premises licence no.</label>
                        <input id="licence_no" name="licence_no" value="{{ old('licence_no') }}" required class="input @error('licence_no') input-error @enderror">
                        @error('licence_no') <p class="field-error">{{ $message }}</p> @enderror
                    </div>
                    <div>
                        <label for="licence_expires_on" class="label">Licence valid until</label>
                        <input id="licence_expires_on" type="date" name="licence_expires_on" value="{{ old('licence_expires_on') }}" required class="input @error('licence_expires_on') input-error @enderror">
                        @error('licence_expires_on') <p class="field-error">{{ $message }}</p> @enderror
                    </div>
                    <div class="sm:col-span-2">
                        <label for="licence_file" class="label">Copy of the premises licence <span class="font-normal text-slate-400">(PDF or photo, up to 5 MB)</span></label>
                        <input id="licence_file" type="file" name="licence_file" accept=".pdf,image/*" required class="input @error('licence_file') input-error @enderror">
                        @error('licence_file') <p class="field-error">{{ $message }}</p> @enderror
                    </div>
                </fieldset>

                <div class="border-t border-slate-200 pt-8"><fieldset class="grid gap-5 sm:grid-cols-2">
                    <legend class="mb-4 font-serif text-xl font-medium text-brand-900 sm:col-span-2">Location</legend>
                    <div>
                        <label for="county" class="label">County</label>
                        <select id="county" name="county" required class="input @error('county') input-error @enderror">
                            <option value="">Choose…</option>
                            @foreach ($counties as $c)<option value="{{ $c }}" @selected(old('county') === $c)>{{ $c }}</option>@endforeach
                        </select>
                        @error('county') <p class="field-error">{{ $message }}</p> @enderror
                    </div>
                    <div>
                        <label for="town" class="label">Town / area</label>
                        <input id="town" name="town" value="{{ old('town') }}" required class="input @error('town') input-error @enderror" placeholder="e.g. Kondele">
                        @error('town') <p class="field-error">{{ $message }}</p> @enderror
                    </div>
                    <div class="sm:col-span-2">
                        <label for="address" class="label">Street, building or landmark</label>
                        <input id="address" name="address" value="{{ old('address') }}" required class="input @error('address') input-error @enderror" placeholder="e.g. Ground floor, Mega Plaza, opposite the bus stage">
                        @error('address') <p class="field-error">{{ $message }}</p> @enderror
                    </div>
                    <div>
                        <label for="opening_hours" class="label">Opening hours <span class="font-normal text-slate-400">(optional)</span></label>
                        <input id="opening_hours" name="opening_hours" value="{{ old('opening_hours') }}" class="input" placeholder="e.g. Mon–Sat 8am–9pm">
                    </div>
                    <label class="flex items-center gap-3 self-end rounded-xl border border-slate-200 bg-white px-4 py-3 text-sm has-[:checked]:border-brand-500 has-[:checked]:bg-brand-50">
                        <input type="checkbox" name="delivers" value="1" class="size-4 accent-brand-700" @checked(old('delivers'))> We deliver to patients
                    </label>
                </fieldset></div>

                <div class="border-t border-slate-200 pt-8"><fieldset class="grid gap-5 sm:grid-cols-2">
                    <legend class="mb-4 font-serif text-xl font-medium text-brand-900 sm:col-span-2">Pharmacist in charge &amp; sign-in</legend>
                    <div>
                        <label for="pharmacist_name" class="label">Pharmacist's full name</label>
                        <input id="pharmacist_name" name="pharmacist_name" value="{{ old('pharmacist_name') }}" required class="input @error('pharmacist_name') input-error @enderror">
                        @error('pharmacist_name') <p class="field-error">{{ $message }}</p> @enderror
                    </div>
                    <div>
                        <label for="pharmacist_reg_no" class="label">PPB registration no.</label>
                        <input id="pharmacist_reg_no" name="pharmacist_reg_no" value="{{ old('pharmacist_reg_no') }}" required class="input @error('pharmacist_reg_no') input-error @enderror">
                        @error('pharmacist_reg_no') <p class="field-error">{{ $message }}</p> @enderror
                    </div>
                    <div>
                        <label for="email" class="label">Email <span class="font-normal text-slate-400">(you sign in with this)</span></label>
                        <input id="email" type="email" name="email" value="{{ old('email') }}" required autocomplete="email" class="input @error('email') input-error @enderror">
                        @error('email') <p class="field-error">{{ $message }}</p> @enderror
                    </div>
                    <div>
                        <label for="phone" class="label">Phone <span class="font-normal text-slate-400">(new-prescription SMS)</span></label>
                        <input id="phone" type="tel" name="phone" value="{{ old('phone') }}" required class="input @error('phone') input-error @enderror">
                        @error('phone') <p class="field-error">{{ $message }}</p> @enderror
                    </div>
                    <div>
                        <label for="password" class="label">Password</label>
                        <input id="password" type="password" name="password" required autocomplete="new-password" class="input @error('password') input-error @enderror">
                        @error('password') <p class="field-error">{{ $message }}</p> @enderror
                    </div>
                    <div>
                        <label for="password_confirmation" class="label">Confirm password</label>
                        <input id="password_confirmation" type="password" name="password_confirmation" required autocomplete="new-password" class="input">
                    </div>
                </fieldset></div>

                <div class="border-t border-slate-200 pt-6">
                    <label class="flex items-start gap-3 text-sm text-slate-700">
                        <input type="checkbox" name="declaration" value="1" class="mt-0.5 size-4 accent-brand-700" @checked(old('declaration'))>
                        <span>I confirm this pharmacy is licensed by the Pharmacy and Poisons Board, the details above are accurate, and patient information received will be kept confidential.</span>
                    </label>
                    @error('declaration') <p class="field-error">{{ $message }}</p> @enderror
                    <button class="btn-primary mt-6 w-full sm:w-auto">Submit application</button>
                    <p class="mt-3 text-xs text-slate-500">Already a partner? <a href="{{ route('login') }}" class="font-medium text-brand-700 hover:underline">Sign in</a></p>
                </div>
            </form>
        </div>
    </section>
@endsection
