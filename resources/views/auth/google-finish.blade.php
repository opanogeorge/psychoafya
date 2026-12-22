@extends('layouts.app')

@section('title', 'Finish creating your account')

@section('content')
    <section class="py-10 lg:py-14">
        <div class="container-site max-w-2xl">
            <div class="text-center">
                <p class="text-sm font-semibold uppercase tracking-wider text-brand-600">Almost done</p>
                <h1 class="mt-2 text-3xl font-medium">Finish creating your account</h1>
                <p class="mt-2 text-slate-600">You’re signing up with Google as <strong>{{ $g['email'] }}</strong>. We just need a few details to look after you.</p>
            </div>

            <form method="POST" action="{{ route('auth.google.store') }}" class="card mt-8 grid gap-5 p-7 sm:grid-cols-2 sm:p-9" novalidate>
                @csrf
                <div class="sm:col-span-2">
                    <label for="name" class="label">Full name</label>
                    <input id="name" name="name" value="{{ old('name', $g['name']) }}" required autocomplete="name" class="input @error('name') input-error @enderror">
                    @error('name') <p class="field-error">{{ $message }}</p> @enderror
                </div>
                <div>
                    <label for="phone" class="label">Phone number</label>
                    <input id="phone" type="tel" name="phone" value="{{ old('phone') }}" placeholder="07xx xxx xxx" required autocomplete="tel" class="input @error('phone') input-error @enderror">
                    @error('phone') <p class="field-error">{{ $message }}</p> @else <p class="mt-1.5 text-xs text-slate-500">For appointment reminders and consent codes.</p> @enderror
                </div>
                <div>
                    <label for="date_of_birth" class="label">Date of birth</label>
                    <input id="date_of_birth" type="date" name="date_of_birth" value="{{ old('date_of_birth') }}" max="{{ today()->toDateString() }}" required autocomplete="bday" class="input @error('date_of_birth') input-error @enderror">
                    @error('date_of_birth') <p class="field-error">{{ $message }}</p> @enderror
                </div>
                <div class="sm:col-span-2">
                    <label for="gender" class="label">Gender <span class="font-normal text-slate-400">(optional)</span></label>
                    <select id="gender" name="gender" class="input">
                        <option value="">—</option>
                        @foreach ($genders as $gender)<option value="{{ $gender }}" @selected(old('gender') === $gender)>{{ $gender }}</option>@endforeach
                    </select>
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
                    <button class="btn-primary w-full py-3.5 text-base" data-loading-text="Creating your account…">Create my account</button>
                    <p class="mt-4 text-center text-xs text-slate-500">You’ll sign in with Google from now on. You can also set a password later under My profile.</p>
                </div>
            </form>
        </div>
    </section>
@endsection
