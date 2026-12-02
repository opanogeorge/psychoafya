@extends('layouts.portal')

@section('title', $doctor->exists ? 'Edit '.$doctor->display_name : 'Add doctor')

@section('actions')
    <a href="{{ route('admin.doctors.index') }}" class="btn-secondary btn-sm">&larr; Doctors</a>
@endsection

@section('content')
    @php
        $dp = $doctor->doctorProfile;
        $selectedServices = old('services', $doctor->services->pluck('id')->all());
    @endphp

    <form method="POST" enctype="multipart/form-data"
          action="{{ $doctor->exists ? route('admin.doctors.update', $doctor) : route('admin.doctors.store') }}"
          class="grid gap-6 xl:grid-cols-[1.6fr_1fr]">
        @csrf
        @if ($doctor->exists) @method('PUT') @endif

        <div class="space-y-6">
            <section class="card p-6">
                <h2 class="font-sans text-base font-semibold text-slate-900">Account</h2>
                <div class="mt-5 grid gap-5 sm:grid-cols-[7rem_1fr]">
                    <div>
                        <label for="title" class="label">Title</label>
                        <select id="title" name="title" class="input">
                            @foreach ($titles as $t)
                                <option value="{{ $t }}" @selected(old('title', $dp?->title) === $t)>{{ $t }}</option>
                            @endforeach
                        </select>
                    </div>
                    <div>
                        <label for="name" class="label">Full name</label>
                        <input id="name" name="name" value="{{ old('name', $doctor->name) }}" required class="input @error('name') input-error @enderror">
                        @error('name') <p class="field-error">{{ $message }}</p> @enderror
                    </div>
                </div>
                <div class="mt-5 grid gap-5 sm:grid-cols-2">
                    <div>
                        <label for="email" class="label">Email (used to log in)</label>
                        <input id="email" type="email" name="email" value="{{ old('email', $doctor->email) }}" required class="input @error('email') input-error @enderror">
                        @error('email') <p class="field-error">{{ $message }}</p> @enderror
                    </div>
                    <div>
                        <label for="phone" class="label">Phone</label>
                        <input id="phone" name="phone" value="{{ old('phone', $doctor->phone) }}" class="input">
                    </div>
                    <div>
                        <label for="password" class="label">{{ $doctor->exists ? 'New password' : 'Password' }} @if ($doctor->exists)<span class="font-normal text-slate-400">(leave blank to keep)</span>@endif</label>
                        <input id="password" type="password" name="password" autocomplete="new-password" class="input @error('password') input-error @enderror">
                        @error('password') <p class="field-error">{{ $message }}</p> @enderror
                    </div>
                    <div>
                        <label for="password_confirmation" class="label">Confirm password</label>
                        <input id="password_confirmation" type="password" name="password_confirmation" autocomplete="new-password" class="input">
                    </div>
                </div>
            </section>

            <section class="card p-6">
                <h2 class="font-sans text-base font-semibold text-slate-900">Professional profile</h2>
                <div class="mt-5 grid gap-5 sm:grid-cols-2">
                    <div>
                        <label for="specialty" class="label">Specialty / role</label>
                        <input id="specialty" name="specialty" value="{{ old('specialty', $dp?->specialty) }}" required class="input @error('specialty') input-error @enderror">
                        @error('specialty') <p class="field-error">{{ $message }}</p> @enderror
                    </div>
                    <div>
                        <label for="registration_number" class="label">Registration number</label>
                        <input id="registration_number" name="registration_number" value="{{ old('registration_number', $dp?->registration_number) }}" class="input">
                    </div>
                    <div>
                        <label for="qualifications" class="label">Qualifications</label>
                        <input id="qualifications" name="qualifications" value="{{ old('qualifications', $dp?->qualifications) }}" class="input">
                    </div>
                    <div class="grid grid-cols-2 gap-3">
                        <div>
                            <label for="years_experience" class="label">Years’ exp.</label>
                            <input id="years_experience" type="number" min="0" max="60" name="years_experience" value="{{ old('years_experience', $dp?->years_experience) }}" class="input">
                        </div>
                        <div>
                            <label for="sort_order" class="label">Display order</label>
                            <input id="sort_order" type="number" min="0" name="sort_order" value="{{ old('sort_order', $dp?->sort_order ?? 0) }}" class="input">
                        </div>
                    </div>
                    <div class="sm:col-span-2">
                        <label for="languages" class="label">Languages</label>
                        <input id="languages" name="languages" value="{{ old('languages', $dp?->languages) }}" class="input">
                    </div>
                    <div class="sm:col-span-2">
                        <label for="bio" class="label">Bio</label>
                        <textarea id="bio" name="bio" rows="6" class="input">{{ old('bio', $dp?->bio) }}</textarea>
                    </div>
                </div>

                <h3 class="mt-7 font-sans text-sm font-semibold text-slate-900">Services</h3>
                <div class="mt-3 grid gap-2 sm:grid-cols-2">
                    @foreach ($services as $service)
                        <label class="flex items-center gap-3 rounded-xl border border-slate-200 bg-white px-4 py-3 text-sm has-[:checked]:border-brand-500 has-[:checked]:bg-brand-50">
                            <input type="checkbox" name="services[]" value="{{ $service->id }}" class="size-4 accent-brand-700" @checked(in_array($service->id, $selectedServices))>
                            {{ $service->name }}
                        </label>
                    @endforeach
                </div>
            </section>
        </div>

        <div class="space-y-6">
            <section class="card space-y-5 p-6">
                <div class="flex items-center gap-4">
                    <div>
                        <img id="doctor-avatar-preview" src="{{ $doctor->avatar_url }}" alt="" @class(['size-16 rounded-full object-cover', 'hidden' => ! $doctor->avatar_url])>
                        @unless ($doctor->avatar_url)
                            <x-avatar :user="$doctor" size="size-16" text="text-lg" data-placeholder-for="doctor-avatar-preview" />
                        @endunless
                    </div>
                    <div>
                        <label for="avatar" class="label">Photo</label>
                        <input id="avatar" type="file" name="avatar" accept="image/jpeg,image/png,image/webp" data-preview="doctor-avatar-preview" class="block w-full text-sm text-slate-600 file:mr-3 file:rounded-lg file:border-0 file:bg-brand-50 file:px-3 file:py-2 file:text-sm file:font-medium file:text-brand-700">
                        @error('avatar') <p class="field-error">{{ $message }}</p> @enderror
                    </div>
                </div>

                <div>
                    <label for="status" class="label">Account status</label>
                    <select id="status" name="status" class="input">
                        @foreach (\App\Models\User::STATUSES as $key => $label)
                            <option value="{{ $key }}" @selected(old('status', $doctor->status) === $key)>{{ $label }}</option>
                        @endforeach
                    </select>
                    <p class="mt-1.5 text-xs text-slate-500">Only active doctors can sign in. Check their registration before approving.</p>
                </div>

                <label class="flex items-center gap-3 text-sm text-slate-700">
                    <input type="checkbox" name="is_public" value="1" class="size-4 accent-brand-700" @checked(old('is_public', $dp?->is_public))>
                    Show on the Our Team page
                </label>
                <label class="flex items-center gap-3 text-sm text-slate-700">
                    <input type="checkbox" name="offers_telehealth" value="1" class="size-4 accent-brand-700" @checked(old('offers_telehealth', $dp?->offers_telehealth))>
                    Offers video consultations
                </label>
                <div>
                    <label for="zoom_user" class="label">Zoom host email <span class="font-normal text-slate-400">(optional)</span></label>
                    <input id="zoom_user" type="email" name="zoom_user" value="{{ old('zoom_user', $dp?->zoom_user) }}" placeholder="{{ config('psychoafia.zoom.host_user') ?: 'doctor@yourclinic.co.ke' }}" class="input @error('zoom_user') input-error @enderror">
                    @error('zoom_user') <p class="field-error">{{ $message }}</p> @else <p class="mt-1.5 text-xs text-slate-500">If this clinician has their own user on your Zoom account, their video meetings are created under it. Otherwise the default host is used.</p> @enderror
                </div>
            </section>

            <button class="btn-primary w-full">{{ $doctor->exists ? 'Save changes' : 'Create doctor' }}</button>
        </div>
    </form>

    @if ($doctor->exists)
        @if (config('psychoafia.licenses.enabled'))
            @include('admin.doctors.license-panel')
        @endif

        <div class="mt-6 max-w-xl">
            @include('admin.partials.email-status', ['account' => $doctor, 'permission' => 'doctors.manage'])
        </div>

        <form method="POST" action="{{ route('admin.doctors.destroy', $doctor) }}" class="mt-6 max-w-xl" data-confirm="Remove {{ $doctor->display_name }}? Their appointments will be kept but unassigned.">
            @csrf @method('DELETE')
            <button class="btn-ghost btn-sm text-rose-600 hover:bg-rose-50"><x-icon name="trash" class="size-4" /> Remove doctor account</button>
        </form>
    @endif
@endsection
