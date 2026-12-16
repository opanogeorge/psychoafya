@extends('layouts.app')

@section('title', 'Forgot password')

@push('head')
    <meta name="robots" content="noindex">
@endpush

@section('content')
    <section class="bg-gradient-to-br from-brand-50 via-sand-50 to-white py-12 lg:py-14">
        <div class="container-site max-w-md">
            <div class="card p-8">
                <span class="grid size-12 place-items-center rounded-xl bg-brand-50 text-brand-700"><x-icon name="lock" /></span>
                <h1 class="mt-5 text-2xl font-medium">Forgot your password?</h1>
                <p class="mt-2 text-sm text-slate-600">Enter the email you registered with and we’ll send you a link to choose a new password.</p>

                @if (session('status'))
                    <div class="mt-5 rounded-xl bg-brand-50 p-4 text-sm text-brand-800" role="status">{{ session('status') }}</div>
                @endif

                <form method="POST" action="{{ route('password.email') }}" class="mt-6 space-y-5">
                    @csrf
                    <div>
                        <label for="email" class="label">Email</label>
                        <input id="email" type="email" name="email" value="{{ old('email') }}" required autofocus autocomplete="email" class="input @error('email') input-error @enderror">
                        @error('email') <p class="field-error">{{ $message }}</p> @enderror
                    </div>
                    <button class="btn-primary w-full py-3" data-loading-text="Sending…">Email me a reset link</button>
                </form>

                <p class="mt-6 text-center text-sm text-slate-600"><a href="{{ route('login') }}" class="font-medium text-brand-700 hover:underline">&larr; Back to log in</a></p>
            </div>
        </div>
    </section>
@endsection
