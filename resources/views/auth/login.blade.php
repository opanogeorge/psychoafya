@extends('layouts.app')

@section('title', 'Log in')

@push('head')
    <meta name="robots" content="noindex">
@endpush

@section('content')
    <section class="bg-gradient-to-br from-brand-50 via-sand-50 to-white py-16 sm:py-24">
        <div class="container-site grid items-center gap-12 lg:grid-cols-2">
            <div class="hidden lg:block">
                <h1 class="text-4xl font-medium tracking-tight sm:text-5xl">Welcome back</h1>
                <p class="mt-4 max-w-md text-lg text-slate-600">One login for patients, clinicians and clinic staff. You’ll be taken to your own area after signing in.</p>
                <ul class="mt-8 space-y-4 text-slate-700">
                    <li class="flex gap-3"><x-icon name="calendar" class="size-5 text-brand-600" /> Patients: book and track appointments, update your details</li>
                    <li class="flex gap-3"><x-icon name="clipboard-check" class="size-5 text-brand-600" /> Doctors: manage your schedule and clinical notes</li>
                    <li class="flex gap-3"><x-icon name="lock" class="size-5 text-brand-600" /> Your information is private and secure</li>
                </ul>
            </div>

            <div class="card mx-auto w-full max-w-md p-8">
                <h2 class="text-2xl font-medium lg:hidden">Welcome back</h2>
                <h2 class="hidden font-sans text-lg font-semibold text-slate-900 lg:block">Log in to your account</h2>

                @if (session('status'))
                    <div class="mt-5 rounded-xl bg-brand-50 p-4 text-sm text-brand-800" role="status">{{ session('status') }}</div>
                @endif

                <div class="mt-6">@include('auth.partials.google-button', ['intent' => 'login', 'divider' => 'after'])</div>
                <form method="POST" action="{{ route('login.attempt') }}" class="mt-6 space-y-5">
                    @csrf
                    <div>
                        <label for="email" class="label">Email</label>
                        <input id="email" type="email" name="email" value="{{ old('email') }}" required autofocus autocomplete="username" class="input @error('email') input-error @enderror">
                        @error('email') <p class="field-error">{{ $message }}</p> @enderror
                    </div>
                    <div>
                        <label for="password" class="label">Password</label>
                        <input id="password" type="password" name="password" required autocomplete="current-password" class="input">
                    </div>
                    <div class="flex items-center justify-between gap-4">
                        <label class="flex items-center gap-2 text-sm text-slate-600">
                            <input type="checkbox" name="remember" class="size-4 accent-brand-700"> Keep me signed in
                        </label>
                        <a href="{{ route('password.request') }}" class="text-sm font-medium text-brand-700 hover:underline">Forgot password?</a>
                    </div>
                    <button class="btn-primary w-full py-3" data-loading-text="Logging in…">Log in</button>
                </form>

                <div class="mt-7 space-y-2 border-t border-slate-100 pt-6 text-center text-sm text-slate-600">
                    @if (config('psychoafia.registration.patients_open'))
                        <p>New patient? <a href="{{ route('register') }}" class="font-semibold text-brand-700 hover:underline">Create an account</a></p>
                    @endif
                    @if (config('psychoafia.registration.doctors_open'))
                        <p>Psychiatrist or psychologist? <a href="{{ route('register.doctor') }}" class="font-semibold text-brand-700 hover:underline">Join as a clinician</a></p>
                    @endif
                    @if (config('psychoafia.pharmacies.enabled') && config('psychoafia.pharmacies.applications_open'))
                        <p>Pharmacy? <a href="{{ route('pharmacies.apply') }}" class="font-semibold text-brand-700 hover:underline">Become a partner pharmacy</a></p>
                    @endif
                    @if (config('psychoafia.registration.verify_patients') || config('psychoafia.registration.verify_doctors'))
                        <p class="pt-2 text-xs"><a href="{{ route('verification.notice') }}" class="text-brand-700 hover:underline">Didn’t get your activation email?</a></p>
                    @endif
                    <p class="pt-1 text-xs text-slate-500">Trouble logging in? Call {{ config('psychoafia.contact.phone') }}.</p>
                </div>
            </div>
        </div>
    </section>
@endsection
