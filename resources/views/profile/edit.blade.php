@extends('layouts.portal')

@section('title', 'My profile')

@section('content')
    @php
        $pp = $user->patientProfile;
        $dp = $user->doctorProfile;
    @endphp

    <div class="grid max-w-6xl gap-6 xl:grid-cols-[1fr_22rem]">
        <form method="POST" action="{{ route('profile.update') }}" enctype="multipart/form-data" class="space-y-6">
            @csrf @method('PUT')

            {{-- Account --}}
            <section class="card p-6 sm:p-8">
                <h2 class="font-sans text-base font-semibold text-slate-900">Account details</h2>
                <p class="mt-1 text-sm text-slate-500">Your name and contact details.</p>

                <div class="mt-6 flex flex-wrap items-center gap-5">
                    <div class="relative">
                        <img id="avatar-preview" src="{{ $user->avatar_url }}" alt="" @class(['size-20 rounded-full object-cover ring-4 ring-brand-50', 'hidden' => ! $user->avatar_url])>
                        @unless ($user->avatar_url)
                            <x-avatar :user="$user" size="size-20" text="text-xl" data-placeholder-for="avatar-preview" />
                        @endunless
                    </div>
                    <div>
                        <label for="avatar" class="btn-secondary btn-sm cursor-pointer"><x-icon name="plus" class="size-4" /> Choose photo</label>
                        <input id="avatar" type="file" name="avatar" accept="image/jpeg,image/png,image/webp" class="sr-only" data-preview="avatar-preview">
                        <p class="mt-2 text-xs text-slate-500">JPG, PNG or WebP, up to 2 MB.@if ($user->isDoctor()) Shown on your public profile.@endif</p>
                        @error('avatar') <p class="field-error">{{ $message }}</p> @enderror
                    </div>
                </div>

                <div class="mt-6 grid gap-5 sm:grid-cols-2">
                    @if ($user->isDoctor())
                        <div class="grid grid-cols-[6rem_1fr] gap-3 sm:col-span-2">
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
                                <input id="name" name="name" value="{{ old('name', $user->name) }}" required class="input @error('name') input-error @enderror">
                                @error('name') <p class="field-error">{{ $message }}</p> @enderror
                            </div>
                        </div>
                    @else
                        <div class="sm:col-span-2">
                            <label for="name" class="label">Full name</label>
                            <input id="name" name="name" value="{{ old('name', $user->name) }}" required class="input @error('name') input-error @enderror">
                            @error('name') <p class="field-error">{{ $message }}</p> @enderror
                        </div>
                    @endif
                    <div>
                        <label for="email" class="label">Email</label>
                        <input id="email" type="email" name="email" value="{{ old('email', $user->email) }}" required class="input @error('email') input-error @enderror">
                        @error('email') <p class="field-error">{{ $message }}</p> @enderror
                    </div>
                    <div>
                        <label for="phone" class="label">Phone</label>
                        <input id="phone" type="tel" name="phone" value="{{ old('phone', $user->phone) }}" class="input @error('phone') input-error @enderror">
                        @error('phone') <p class="field-error">{{ $message }}</p> @enderror
                    </div>
                </div>
            </section>

            {{-- Patient details --}}
            @if ($user->isPatient())
                <section class="card p-6 sm:p-8">
                    <h2 class="font-sans text-base font-semibold text-slate-900">Personal details</h2>
                    <p class="mt-1 text-sm text-slate-500">Helps your clinician prepare. Only clinic staff can see this.</p>
                    <div class="mt-6 grid gap-5 sm:grid-cols-2">
                        <div>
                            <label for="date_of_birth" class="label">Date of birth <span class="text-rose-600">*</span></label>
                            <input id="date_of_birth" type="date" name="date_of_birth" value="{{ old('date_of_birth', $pp?->date_of_birth?->toDateString()) }}" max="{{ today()->toDateString() }}" required class="input @error('date_of_birth') input-error @enderror">
                            @error('date_of_birth') <p class="field-error">{{ $message }}</p> @enderror
                        </div>
                        <div>
                            <label for="gender" class="label">Gender</label>
                            <select id="gender" name="gender" class="input">
                                <option value="">—</option>
                                @foreach ($genders as $g)
                                    <option value="{{ $g }}" @selected(old('gender', $pp?->gender) === $g)>{{ $g }}</option>
                                @endforeach
                            </select>
                        </div>
                        <div>
                            <label for="county" class="label">County <span class="font-normal text-slate-400">(for a pharmacy near you)</span></label>
                            <select id="county" name="county" class="input">
                                <option value="">—</option>
                                @foreach (\App\Support\Counties::ALL as $c)
                                    <option value="{{ $c }}" @selected(old('county', $pp?->county) === $c)>{{ $c }}</option>
                                @endforeach
                            </select>
                        </div>
                        <div>
                            <label for="town" class="label">Town / area</label>
                            <input id="town" name="town" value="{{ old('town', $pp?->town) }}" class="input" placeholder="e.g. Kondele">
                        </div>
                        <div class="sm:col-span-2">
                            <label for="address" class="label">Address</label>
                            <input id="address" name="address" value="{{ old('address', $pp?->address) }}" class="input">
                        </div>
                        <div class="sm:col-span-2">
                            <label for="insurance_provider" class="label">Insurance provider <span class="font-normal text-slate-400">(if any)</span></label>
                            <input id="insurance_provider" name="insurance_provider" value="{{ old('insurance_provider', $pp?->insurance_provider) }}" class="input">
                        </div>
                    </div>

                    <h3 class="mt-8 font-sans text-sm font-semibold text-slate-900">Emergency contact</h3>
                    <div class="mt-4 grid gap-5 sm:grid-cols-3">
                        <div>
                            <label for="emergency_contact_name" class="label">Name</label>
                            <input id="emergency_contact_name" name="emergency_contact_name" value="{{ old('emergency_contact_name', $pp?->emergency_contact_name) }}" class="input">
                        </div>
                        <div>
                            <label for="emergency_contact_relationship" class="label">Relationship</label>
                            <input id="emergency_contact_relationship" name="emergency_contact_relationship" value="{{ old('emergency_contact_relationship', $pp?->emergency_contact_relationship) }}" placeholder="e.g. Sister" class="input">
                        </div>
                        <div>
                            <label for="emergency_contact_phone" class="label">Phone</label>
                            <input id="emergency_contact_phone" type="tel" name="emergency_contact_phone" value="{{ old('emergency_contact_phone', $pp?->emergency_contact_phone) }}" class="input">
                        </div>
                    </div>
                </section>
            @endif

            {{-- Doctor professional profile --}}
            @if ($user->isDoctor())
                <section class="card p-6 sm:p-8">
                    <h2 class="font-sans text-base font-semibold text-slate-900">Professional profile</h2>
                    <p class="mt-1 text-sm text-slate-500">Shown on the Our Team page once the clinic publishes your profile.</p>
                    <div class="mt-6 grid gap-5 sm:grid-cols-2">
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
                                <label for="years_experience" class="label">Years’ experience</label>
                                <input id="years_experience" type="number" min="0" max="60" name="years_experience" value="{{ old('years_experience', $dp?->years_experience) }}" class="input">
                            </div>
                            <div>
                                <label for="languages" class="label">Languages</label>
                                <input id="languages" name="languages" value="{{ old('languages', $dp?->languages) }}" placeholder="English, Kiswahili" class="input">
                            </div>
                        </div>
                        <div class="sm:col-span-2">
                            <label for="bio" class="label">About you</label>
                            <textarea id="bio" name="bio" rows="5" class="input" placeholder="Your approach, areas of interest and who you work with.">{{ old('bio', $dp?->bio) }}</textarea>
                        </div>
                        <label class="flex items-center gap-3 text-sm text-slate-700 sm:col-span-2">
                            <input type="checkbox" name="offers_telehealth" value="1" class="size-4 accent-brand-700" @checked(old('offers_telehealth', $dp?->offers_telehealth ?? true))>
                            I offer video (telepsychiatry) consultations
                        </label>
                    </div>

                    @if ($services->isNotEmpty())
                        <h3 class="mt-8 font-sans text-sm font-semibold text-slate-900">Services I provide</h3>
                        @php $mine = old('services', $user->services->pluck('id')->all()); @endphp
                        <div class="mt-3 grid gap-2 sm:grid-cols-2">
                            @foreach ($services as $service)
                                <label class="flex items-center gap-3 rounded-xl border border-slate-200 bg-white px-4 py-3 text-sm has-[:checked]:border-brand-500 has-[:checked]:bg-brand-50">
                                    <input type="checkbox" name="services[]" value="{{ $service->id }}" class="size-4 accent-brand-700" @checked(in_array($service->id, $mine))>
                                    {{ $service->name }}
                                </label>
                            @endforeach
                        </div>
                    @endif
                </section>
            @endif

            <div class="flex justify-end">
                <button class="btn-primary px-8" data-loading-text="Saving…">Save profile</button>
            </div>
        </form>

        <aside class="space-y-6">
            <form method="POST" action="{{ route('profile.password') }}" class="card space-y-5 p-6">
                @csrf @method('PUT')
                <h2 class="font-sans text-base font-semibold text-slate-900">Change password</h2>
                <div>
                    <label for="current_password" class="label">Current password</label>
                    <input id="current_password" type="password" name="current_password" autocomplete="current-password" class="input @error('current_password', 'password') input-error @enderror">
                    @error('current_password', 'password') <p class="field-error">{{ $message }}</p> @enderror
                </div>
                <div>
                    <label for="new_password" class="label">New password</label>
                    <input id="new_password" type="password" name="password" autocomplete="new-password" class="input @error('password', 'password') input-error @enderror">
                    @error('password', 'password') <p class="field-error">{{ $message }}</p> @enderror
                </div>
                <div>
                    <label for="new_password_confirmation" class="label">Confirm new password</label>
                    <input id="new_password_confirmation" type="password" name="password_confirmation" autocomplete="new-password" class="input">
                </div>
                <button class="btn-secondary w-full" data-loading-text="Updating…">Update password</button>
            </form>

            @if ($user->avatar_path)
                <form method="POST" action="{{ route('profile.avatar.remove') }}" class="card p-6" data-confirm="Remove your profile photo?">
                    @csrf @method('DELETE')
                    <h2 class="font-sans text-base font-semibold text-slate-900">Profile photo</h2>
                    <button class="btn-ghost btn-sm mt-3 text-rose-600 hover:bg-rose-50"><x-icon name="trash" class="size-4" /> Remove photo</button>
                </form>
            @endif

            <div class="card p-6 text-sm text-slate-600">
                <p class="font-semibold text-slate-900">Account type</p>
                <p class="mt-1">{{ $user->role_label }}</p>
                <p class="mt-3 text-xs text-slate-500">Member since {{ $user->created_at->format('F Y') }}</p>
            </div>
        </aside>
    </div>
@endsection
