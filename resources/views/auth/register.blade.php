@extends('layouts.app')

@section('title', 'Create a patient account')

@section('content')
    <section class="bg-gradient-to-br from-brand-50 via-sand-50 to-white py-16">
        <div class="container-site max-w-2xl">
            <div class="text-center">
                <h1 class="text-4xl font-medium tracking-tight">Create your patient account</h1>
                <p class="mt-3 text-slate-600">Book faster, see your appointment status and keep your details up to date.</p>
            </div>

            @if (\App\Http\Controllers\Auth\GoogleAuthController::enabled() && config('psychoafia.google.allow_signup', true))
                <div class="mx-auto mt-8 max-w-md">@include('auth.partials.google-button', ['intent' => 'register', 'divider' => 'after'])</div>
            @endif
            <form method="POST" action="{{ route('register.store') }}" class="card {{ \App\Http\Controllers\Auth\GoogleAuthController::enabled() && config('psychoafia.google.allow_signup', true) ? 'mt-2' : 'mt-10' }} grid gap-5 p-7 sm:grid-cols-2 sm:p-9" novalidate>
                @csrf

                <div class="sm:col-span-2">
                    <label for="name" class="label">Full name</label>
                    <input id="name" name="name" value="{{ old('name') }}" required autocomplete="name" class="input @error('name') input-error @enderror">
                    @error('name') <p class="field-error">{{ $message }}</p> @enderror
                </div>
                <div>
                    <label for="email" class="label">Email</label>
                    <input id="email" type="email" name="email" value="{{ old('email') }}" required autocomplete="email" class="input @error('email') input-error @enderror">
                    @error('email') <p class="field-error">{{ $message }}</p> @enderror
                </div>
                <div>
                    <label for="phone" class="label">Phone number</label>
                    <input id="phone" type="tel" name="phone" value="{{ old('phone') }}" placeholder="07xx xxx xxx" required autocomplete="tel" class="input @error('phone') input-error @enderror">
                    @error('phone') <p class="field-error">{{ $message }}</p> @enderror
                </div>
                <div>
                    <label for="date_of_birth" class="label">Date of birth <span class="text-rose-600">*</span></label>
                    <input id="date_of_birth" type="date" name="date_of_birth" value="{{ old('date_of_birth') }}" max="{{ today()->toDateString() }}" required autocomplete="bday" class="input @error('date_of_birth') input-error @enderror">
                    <p class="mt-1 text-xs text-slate-500">Used to choose the right assessment (children &amp; adolescents have their own).</p>
                    @error('date_of_birth') <p class="field-error">{{ $message }}</p> @enderror
                </div>
                <div>
                    <label for="gender" class="label">Gender <span class="font-normal text-slate-400">(optional)</span></label>
                    <select id="gender" name="gender" class="input">
                        <option value="">—</option>
                        @foreach ($genders as $g)
                            <option value="{{ $g }}" @selected(old('gender') === $g)>{{ $g }}</option>
                        @endforeach
                    </select>
                </div>
                <div>
                    <label for="password" class="label">Password</label>
                    <input id="password" type="password" name="password" required autocomplete="new-password" class="input @error('password') input-error @enderror">
                    @error('password') <p class="field-error">{{ $message }}</p> @else <p class="mt-1.5 text-xs text-slate-500">At least 8 characters, with letters and numbers.</p> @enderror
                </div>
                <div>
                    <label for="password_confirmation" class="label">Confirm password</label>
                    <input id="password_confirmation" type="password" name="password_confirmation" required autocomplete="new-password" class="input">
                </div>

                <div class="sm:col-span-2">
                    <label class="flex items-start gap-3 text-sm text-slate-700">
                        <input type="checkbox" name="consent" value="1" class="mt-0.5 size-4 accent-brand-700" @checked(old('consent'))>
                        <span>I agree to {{ config('psychoafia.name') }} storing my details to provide my care, as described in the
                            <a href="{{ route('about') }}#privacy" target="_blank" class="font-medium text-brand-700 underline">privacy notice</a>.</span>
                    </label>
                    @error('consent') <p class="field-error">{{ $message }}</p> @enderror
                </div>

                <div class="sm:col-span-2">
                    <button class="btn-primary w-full py-3.5 text-base" data-loading-text="Please wait…">Create account</button>
                    <p class="mt-5 text-center text-sm text-slate-600">Already have an account? <a href="{{ route('login') }}" class="font-semibold text-brand-700 hover:underline">Log in</a></p>
                </div>
            </form>

            <p class="mt-6 text-center text-sm text-slate-500">You can also <a href="{{ route('appointments.create') }}" class="font-medium text-brand-700 underline">book without an account</a>.</p>
        </div>
    </section>
@endsection
