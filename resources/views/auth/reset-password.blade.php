@extends('layouts.app')

@section('title', 'Choose a new password')

@push('head')
    <meta name="robots" content="noindex">
@endpush

@section('content')
    <section class="bg-gradient-to-br from-brand-50 via-sand-50 to-white py-12 lg:py-14">
        <div class="container-site max-w-md">
            <div class="card p-8">
                <h1 class="text-2xl font-medium">Choose a new password</h1>

                <form method="POST" action="{{ route('password.update') }}" class="mt-6 space-y-5">
                    @csrf
                    <input type="hidden" name="token" value="{{ $token }}">
                    <div>
                        <label for="email" class="label">Email</label>
                        <input id="email" type="email" name="email" value="{{ old('email', $email) }}" required autocomplete="username" class="input @error('email') input-error @enderror">
                        @error('email') <p class="field-error">{{ $message }}</p> @enderror
                    </div>
                    <div>
                        <label for="password" class="label">New password</label>
                        <input id="password" type="password" name="password" required autocomplete="new-password" class="input @error('password') input-error @enderror">
                        @error('password') <p class="field-error">{{ $message }}</p> @else <p class="mt-1.5 text-xs text-slate-500">At least 8 characters, with letters and numbers.</p> @enderror
                    </div>
                    <div>
                        <label for="password_confirmation" class="label">Confirm new password</label>
                        <input id="password_confirmation" type="password" name="password_confirmation" required autocomplete="new-password" class="input">
                    </div>
                    <button class="btn-primary w-full py-3" data-loading-text="Saving…">Reset password</button>
                </form>
            </div>
        </div>
    </section>
@endsection
