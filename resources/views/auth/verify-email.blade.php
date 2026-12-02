@extends('layouts.app')

@section('title', 'Activate your account')

@push('head')
    <meta name="robots" content="noindex">
@endpush

@section('content')
    <section class="bg-gradient-to-br from-brand-50 via-sand-50 to-white py-16 sm:py-24">
        <div class="container-site max-w-lg">
            <div class="card p-8 text-center sm:p-10">
                <span class="mx-auto grid size-16 place-items-center rounded-full bg-brand-100 text-brand-700">
                    <x-icon name="mail" class="size-8" />
                </span>
                <h1 class="mt-6 text-3xl font-medium">Check your email</h1>

                @if (session('status'))
                    <div class="mt-5 rounded-xl bg-brand-50 p-4 text-sm text-brand-800" role="status">{{ session('status') }}</div>
                @endif
                @error('email')
                    <div class="mt-5 rounded-xl bg-rose-50 p-4 text-sm text-rose-800" role="alert">{{ $message }}</div>
                @enderror

                @if ($user)
                    <p class="mt-4 text-slate-600">
                        We sent an activation link to <strong class="text-slate-900">{{ $user->email }}</strong>.
                        Click the button in that email to activate your account. The link is valid for {{ \App\Services\EmailVerification::hours() }} hours.
                    </p>

                    <ol class="mx-auto mt-6 max-w-sm space-y-2 text-left text-sm text-slate-600">
                        <li class="flex gap-3"><span class="grid size-6 shrink-0 place-items-center rounded-full bg-brand-700 text-xs font-semibold text-white">1</span> Open your inbox (check spam or promotions too).</li>
                        <li class="flex gap-3"><span class="grid size-6 shrink-0 place-items-center rounded-full bg-brand-700 text-xs font-semibold text-white">2</span> Find the email from {{ config('psychoafia.name') }}.</li>
                        <li class="flex gap-3"><span class="grid size-6 shrink-0 place-items-center rounded-full bg-brand-700 text-xs font-semibold text-white">3</span> Tap “Activate my account”.</li>
                    </ol>

                    <form method="POST" action="{{ route('verification.send') }}" class="mt-8">
                        @csrf
                        <button class="btn-primary w-full py-3" data-loading-text="Sending…"><x-icon name="mail" class="size-4" /> Send the link again</button>
                    </form>

                    <div class="mt-5 flex flex-wrap items-center justify-center gap-x-5 gap-y-2 text-sm">
                        <a href="{{ route('profile.edit') }}" class="font-medium text-brand-700 hover:underline" title="Only if you typed it wrongly">Wrong email address?</a>
                        <form method="POST" action="{{ route('logout') }}">
                            @csrf
                            <button class="text-slate-500 hover:text-slate-800">Log out</button>
                        </form>
                    </div>
                @else
                    <p class="mt-4 text-slate-600">Didn’t get the activation email, or the link has expired? Enter your email and we’ll send a new one.</p>

                    <form method="POST" action="{{ route('verification.resend') }}" class="mt-6 space-y-4 text-left">
                        @csrf
                        <div>
                            <label for="email" class="label">Email</label>
                            <input id="email" type="email" name="email" value="{{ old('email') }}" required autocomplete="email" class="input">
                        </div>
                        <button class="btn-primary w-full py-3" data-loading-text="Sending…">Send activation link</button>
                    </form>

                    <p class="mt-6 text-sm text-slate-600"><a href="{{ route('login') }}" class="font-medium text-brand-700 hover:underline">&larr; Back to log in</a></p>
                @endif

                <p class="mt-8 border-t border-slate-100 pt-5 text-xs text-slate-500">Still stuck? Call {{ config('psychoafia.contact.phone') }} and we’ll activate your account for you.</p>
            </div>
        </div>
    </section>
@endsection
