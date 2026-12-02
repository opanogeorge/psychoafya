@extends('layouts.app')

@section('title', 'Join as a clinician')

@section('content')
    @php
        $licenseOn = config('psychoafia.licenses.enabled') && config('psychoafia.licenses.required_at_signup');
    @endphp
    <section class="bg-gradient-to-br from-brand-50 via-sand-50 to-white py-16">
        <div class="container-site max-w-3xl">
            <div class="text-center">
                <span class="eyebrow"><x-icon name="users" class="size-4" /> For psychiatrists, psychologists &amp; counsellors</span>
                <h1 class="mt-5 text-4xl font-medium tracking-tight">Join our clinical team</h1>
                <p class="mx-auto mt-3 max-w-xl text-slate-600">Create your clinician account. The clinic will verify your registration before your account is activated and your profile appears on the website.</p>
            </div>

            <form method="POST" action="{{ route('register.doctor.store') }}" enctype="multipart/form-data" class="card mt-10 space-y-8 p-7 sm:p-9" novalidate>
                @csrf

                <fieldset class="grid gap-5 sm:grid-cols-[8rem_1fr]">
                    <legend class="mb-4 font-serif text-xl font-medium text-brand-900 sm:col-span-2">Your details</legend>
                    <div>
                        <label for="title" class="label">Title</label>
                        <select id="title" name="title" class="input">
                            @foreach (\App\Models\DoctorProfile::TITLES as $t)
                                <option value="{{ $t }}" @selected(old('title', 'Dr.') === $t)>{{ $t }}</option>
                            @endforeach
                        </select>
                    </div>
                    <div>
                        <label for="name" class="label">Full name</label>
                        <input id="name" name="name" value="{{ old('name') }}" required autocomplete="name" class="input @error('name') input-error @enderror">
                        @error('name') <p class="field-error">{{ $message }}</p> @enderror
                    </div>
                    <div class="sm:col-span-2 grid gap-5 sm:grid-cols-2">
                        <div>
                            <label for="email" class="label">Email</label>
                            <input id="email" type="email" name="email" value="{{ old('email') }}" required autocomplete="email" class="input @error('email') input-error @enderror">
                            @error('email') <p class="field-error">{{ $message }}</p> @enderror
                        </div>
                        <div>
                            <label for="phone" class="label">Phone</label>
                            <input id="phone" type="tel" name="phone" value="{{ old('phone') }}" required autocomplete="tel" class="input @error('phone') input-error @enderror">
                            @error('phone') <p class="field-error">{{ $message }}</p> @enderror
                        </div>
                    </div>
                </fieldset>

                <div class="border-t border-slate-200 pt-8"><fieldset class="grid gap-5 sm:grid-cols-2">
                    <legend class="mb-4 font-serif text-xl font-medium text-brand-900 sm:col-span-2">Professional information</legend>
                    <div>
                        <label for="specialty" class="label">Specialty / role</label>
                        <input id="specialty" name="specialty" value="{{ old('specialty') }}" placeholder="e.g. Consultant Psychiatrist" required class="input @error('specialty') input-error @enderror">
                        @error('specialty') <p class="field-error">{{ $message }}</p> @enderror
                    </div>
                    @unless ($licenseOn)
                    <div>
                        <label for="registration_number" class="label">Registration / licence number</label>
                        <input id="registration_number" name="registration_number" value="{{ old('registration_number') }}" placeholder="e.g. KMPDC or CPB number" required class="input @error('registration_number') input-error @enderror">
                        @error('registration_number') <p class="field-error">{{ $message }}</p> @enderror
                    </div>
                    @endunless
                    <div class="sm:col-span-2">
                        <label for="qualifications" class="label">Qualifications</label>
                        <input id="qualifications" name="qualifications" value="{{ old('qualifications') }}" placeholder="e.g. MBChB, MMed (Psychiatry)" required class="input @error('qualifications') input-error @enderror">
                        @error('qualifications') <p class="field-error">{{ $message }}</p> @enderror
                    </div>
                    @if ($services->isNotEmpty())
                        <div class="sm:col-span-2">
                            <p class="label">Services you provide</p>
                            <div class="grid gap-2 sm:grid-cols-2">
                                @foreach ($services as $service)
                                    <label class="flex items-center gap-3 rounded-xl border border-slate-200 bg-white px-4 py-3 text-sm has-[:checked]:border-brand-500 has-[:checked]:bg-brand-50">
                                        <input type="checkbox" name="services[]" value="{{ $service->id }}" class="size-4 accent-brand-700" @checked(in_array($service->id, old('services', [])))>
                                        {{ $service->name }}
                                    </label>
                                @endforeach
                            </div>
                        </div>
                    @endif
                </fieldset></div>

                <div class="border-t border-slate-200 pt-8"><fieldset class="grid gap-5 sm:grid-cols-2">
                    <legend class="mb-4 font-serif text-xl font-medium text-brand-900 sm:col-span-2">Password</legend>
                    <div>
                        <label for="password" class="label">Password</label>
                        <input id="password" type="password" name="password" required autocomplete="new-password" class="input @error('password') input-error @enderror">
                        @error('password') <p class="field-error">{{ $message }}</p> @else <p class="mt-1.5 text-xs text-slate-500">At least 8 characters, with letters and numbers.</p> @enderror
                    </div>
                    <div>
                        <label for="password_confirmation" class="label">Confirm password</label>
                        <input id="password_confirmation" type="password" name="password_confirmation" required autocomplete="new-password" class="input">
                    </div>
                </fieldset></div>

                @if ($licenseOn)
                    <fieldset class="space-y-4 border-t border-slate-200 pt-8">
                        <legend class="mb-4 font-serif text-xl font-medium text-brand-900">Practising licence</legend>
                        <p class="-mt-2 text-sm text-slate-500">Upload your current licence (or annual retention certificate). The clinic tracks the expiry date and will remind you to renew.</p>
                        @include('partials.license-fields')
                    </fieldset>
                @endif

                <div class="border-t border-slate-200 pt-8">
                    <label class="flex items-start gap-3 text-sm text-slate-700">
                        <input type="checkbox" name="declaration" value="1" class="mt-0.5 size-4 accent-brand-700" @checked(old('declaration'))>
                        <span>I confirm that this information is accurate and that I hold a current licence to practise.</span>
                    </label>
                    @error('declaration') <p class="field-error">{{ $message }}</p> @enderror

                    <button class="btn-primary mt-6 w-full py-3.5 text-base sm:w-auto sm:px-8" data-loading-text="Please wait…">Submit for approval</button>
                </div>
            </form>
        </div>
    </section>
@endsection
