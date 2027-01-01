@extends('layouts.portal')

@section('title', 'Practising licence')

@section('content')
    @php
        $p = $doctor->doctorProfile;
        $cur = $p?->currentLicense;
        [$pl, $pc] = \App\Services\LicenseTracker::pill($state);
        $reason = match ($state) {
            'missing' => ['No licence on record', 'Upload a copy of your current practising licence. The clinic must verify it before you can use the clinical panel.'],
            'expired' => ['Your practising licence has expired', 'It expired on '.$p->license_expires_on->format('l j F Y').'. Upload your renewed licence with its new activation and expiry dates. The clinic must verify it before you can continue – until then you can’t see appointments or receive bookings.'],
            'rejected' => ['Your licence copy was not verified', ($latest?->review_note ? 'Reason: '.$latest->review_note.'. ' : '').'Please upload a clear copy of your current licence.'],
            'pending' => ['Your licence is awaiting verification', 'Thank you – your licence was received on '.$latest?->created_at->format('j M Y').'. Uploading alone doesn’t activate your access: the clinic must verify the licence first. You’ll get an email as soon as it is verified. You can upload a clearer copy below if needed.'],
            default => null,
        };
    @endphp

    <div class="mx-auto max-w-4xl space-y-6">
        @php $graceUntil = \App\Services\LicenseTracker::graceUntil(auth()->user()); @endphp
        @if ($graceUntil && in_array($state, ['missing', 'rejected', 'expired', 'pending'], true))
            <div class="flex items-start gap-4 rounded-2xl border border-violet-200 bg-violet-50 p-5 text-violet-900">
                <span class="grid size-11 shrink-0 place-items-center rounded-xl bg-violet-100"><x-icon name="clock" class="size-5" /></span>
                <div>
                    <p class="text-lg font-semibold">You can keep working until {{ $graceUntil->format('l j F Y') }}</p>
                    <p class="mt-1 text-sm">The clinic has allowed you to continue while your licence is renewed ({{ $reason[0] ?? 'licence not yet valid' }}). Upload your renewed licence below before then – after {{ $graceUntil->format('j M') }} your clinical panel closes automatically until a valid licence is verified.</p>
                </div>
            </div>
        @elseif ($blocked && $reason)
            <div @class(['flex items-start gap-4 rounded-2xl border p-5', 'border-sky-200 bg-sky-50 text-sky-900' => $state === 'pending', 'border-rose-200 bg-rose-50 text-rose-900' => $state !== 'pending'])>
                <span @class(['grid size-11 shrink-0 place-items-center rounded-xl', 'bg-sky-100' => $state === 'pending', 'bg-rose-100' => $state !== 'pending'])><x-icon name="{{ $state === 'pending' ? 'clock' : 'lock' }}" class="size-5" /></span>
                <div>
                    <p class="text-lg font-semibold">{{ $reason[0] }}</p>
                    <p class="mt-1 text-sm">{{ $reason[1] }}</p>
                </div>
            </div>
        @elseif ($renewal)
            <div class="flex items-start gap-4 rounded-2xl border border-sky-200 bg-sky-50 p-5 text-sky-900">
                <span class="grid size-11 shrink-0 place-items-center rounded-xl bg-sky-100"><x-icon name="clock" class="size-5" /></span>
                <div>
                    <p class="text-lg font-semibold">Renewed licence awaiting verification</p>
                    <p class="mt-1 text-sm">Uploaded {{ $renewal->created_at->format('j M Y') }} (valid {{ $renewal->issued_on->format('j M Y') }} – {{ $renewal->expires_on->format('j M Y') }}). You can keep working on your current licence until {{ $p->license_expires_on->format('j M Y') }}. If the clinic hasn’t verified the new one by then, you’ll be paused until it does.</p>
                </div>
            </div>
        @elseif ($state === 'expiring')
            <div class="flex items-start gap-4 rounded-2xl border border-amber-200 bg-amber-50 p-5 text-amber-900">
                <span class="grid size-11 shrink-0 place-items-center rounded-xl bg-amber-100"><x-icon name="calendar" class="size-5" /></span>
                <div>
                    <p class="text-lg font-semibold">Your licence expires {{ $daysLeft === 0 ? 'today' : 'in '.$daysLeft.' '.\Illuminate\Support\Str::plural('day', $daysLeft) }}</p>
                    <p class="mt-1 text-sm">Upload the renewed licence as soon as you have it so your work isn’t interrupted.</p>
                </div>
            </div>
        @endif

        <div class="grid gap-6 lg:grid-cols-[minmax(0,1fr)_300px]">
            <form method="POST" action="{{ route('doctor.license.store') }}" enctype="multipart/form-data" class="card space-y-5 p-6">
                @csrf
                <div>
                    <h2 class="font-sans text-base font-semibold text-slate-900">{{ in_array($state, ['expired', 'expiring'], true) ? 'Upload renewed licence' : 'Upload licence' }}</h2>
                    <p class="mt-1 text-sm text-slate-500">A clear PDF or photo of the whole licence, with its activation and expiry dates.</p>
                </div>
                @include('partials.license-fields', ['numberValue' => $p?->registration_number])
                <button class="btn-primary w-full sm:w-auto" data-loading-text="Uploading…"><x-icon name="file-text" class="size-4" /> Submit licence</button>
            </form>

            <aside class="space-y-4">
                <section class="card p-5 text-sm">
                    <div class="flex items-center justify-between gap-2">
                        <h3 class="font-medium text-slate-900">Verified licence</h3>
                        <span class="inline-flex rounded-full px-2 py-0.5 text-xs font-medium ring-1 ring-inset {{ $pc }}">{{ $pl }}</span>
                    </div>
                    @if ($p?->license_expires_on)
                        <dl class="mt-3 space-y-2">
                            <div class="flex justify-between gap-2"><dt class="text-slate-500">Number</dt><dd class="font-medium">{{ $p->registration_number ?: '—' }}</dd></div>
                            <div class="flex justify-between gap-2"><dt class="text-slate-500">Activated</dt><dd class="font-medium">{{ $p->license_issued_on?->format('j M Y') ?? '—' }}</dd></div>
                            <div class="flex justify-between gap-2"><dt class="text-slate-500">Expires</dt><dd @class(['font-medium', 'text-rose-700' => $daysLeft < 0, 'text-amber-700' => $daysLeft >= 0 && $state === 'expiring'])>{{ $p->license_expires_on->format('j M Y') }}</dd></div>
                            <div class="flex justify-between gap-2"><dt class="text-slate-500">{{ $daysLeft < 0 ? 'Expired' : 'Days left' }}</dt><dd class="font-semibold">{{ $daysLeft < 0 ? abs($daysLeft).' days ago' : $daysLeft }}</dd></div>
                        </dl>
                        @if ($cur)<a href="{{ route('doctor.license.file', $cur) }}" target="_blank" class="mt-4 inline-flex items-center gap-1.5 font-medium text-brand-700 hover:underline"><x-icon name="file-text" class="size-4" /> View copy</a>@endif
                    @else
                        <p class="mt-2 text-slate-500">{{ $latest ? 'No verified licence yet.' : 'Nothing uploaded yet.' }}</p>
                    @endif
                </section>

                @if ($history->isNotEmpty())
                    <section class="card p-5 text-sm">
                        <h3 class="font-medium text-slate-900">History</h3>
                        <ul class="mt-3 space-y-3">
                            @foreach ($history as $h)
                                <li class="flex items-start justify-between gap-2">
                                    <a href="{{ route('doctor.license.file', $h) }}" target="_blank" class="hover:text-brand-700"><span class="block font-medium">{{ $h->issued_on->format('M Y') }} – {{ $h->expires_on->format('M Y') }}</span><span class="block text-xs text-slate-500">Uploaded {{ $h->created_at->format('j M Y') }}</span></a>
                                    <span class="shrink-0 rounded-full px-2 py-0.5 text-[11px] font-medium ring-1 ring-inset {{ \App\Models\DoctorLicense::STATUSES[$h->status][1] }}">{{ \App\Models\DoctorLicense::STATUSES[$h->status][0] }}</span>
                                </li>
                            @endforeach
                        </ul>
                    </section>
                @endif

                @if ($blocked)
                    <form method="POST" action="{{ route('logout') }}" class="text-center">@csrf<button class="text-sm text-slate-500 hover:underline">Sign out</button></form>
                @endif
            </aside>
        </div>
    </div>
@endsection
