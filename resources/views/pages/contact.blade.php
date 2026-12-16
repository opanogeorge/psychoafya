@extends('layouts.app')

@section('title', 'Contact us')

@php $c = config('psychoafia.contact'); @endphp
@section('content')
    @include('partials.page-header', [
        'eyebrow' => 'Contact',
        'title' => 'We’d like to hear from you',
        'intro' => 'Questions about our services, fees or a referral? Send us a message or call during clinic hours.',
    ])

    <section class="py-12 lg:py-14">
        <div class="container-site grid gap-12 lg:grid-cols-[1fr_1.4fr]">
            <div class="space-y-4">
                @foreach ([
                    ['phone', 'Phone', $c['phone'], 'tel:'.preg_replace('/\s+/', '', $c['phone'])],
                    ['mail', 'Email', $c['email'], 'mailto:'.$c['email']],
                    ['map-pin', 'Location', $c['address'], null],
                    ['clock', 'Clinic hours', $c['hours'], null],
                ] as [$icon, $label, $value, $href])
                    <div class="card flex gap-4 p-5">
                        <span class="grid size-11 shrink-0 place-items-center rounded-xl bg-brand-50 text-brand-700"><x-icon :name="$icon" /></span>
                        <div>
                            <p class="text-sm text-slate-500">{{ $label }}</p>
                            @if ($href)
                                <a href="{{ $href }}" class="font-medium text-slate-900 hover:text-brand-700">{{ $value }}</a>
                            @else
                                <p class="font-medium text-slate-900">{{ $value }}</p>
                            @endif
                        </div>
                    </div>
                @endforeach

                <div class="rounded-2xl border border-amber-200 bg-amber-50 p-5 text-sm text-amber-900">
                    <p class="font-semibold">Please don’t use this form in an emergency.</p>
                    <p class="mt-1">Messages are read during clinic hours. If you or someone else is at risk, call <a href="tel:999" class="font-semibold underline">999 / 112</a> or Kenya Red Cross <a href="tel:1199" class="font-semibold underline">1199</a>.</p>
                </div>
            </div>

            <div class="card p-7 sm:p-9">
                @if (session('status'))
                    <div class="mb-6 flex gap-3 rounded-xl bg-brand-50 p-4 text-brand-800" role="status">
                        <x-icon name="check" class="size-5 shrink-0" /> {{ session('status') }}
                    </div>
                @endif

                <form method="POST" action="{{ route('contact.send') }}" class="grid gap-5 sm:grid-cols-2" novalidate>
                    @csrf
                    <div class="hidden" aria-hidden="true"><input type="text" name="website" tabindex="-1" autocomplete="off"></div>

                    <div>
                        <label for="name" class="label">Your name</label>
                        <input id="name" name="name" value="{{ old('name') }}" required class="input @error('name') input-error @enderror" autocomplete="name">
                        @error('name') <p class="field-error">{{ $message }}</p> @enderror
                    </div>
                    <div>
                        <label for="email" class="label">Email</label>
                        <input id="email" type="email" name="email" value="{{ old('email') }}" required class="input @error('email') input-error @enderror" autocomplete="email">
                        @error('email') <p class="field-error">{{ $message }}</p> @enderror
                    </div>
                    <div>
                        <label for="phone" class="label">Phone <span class="font-normal text-slate-400">(optional)</span></label>
                        <input id="phone" type="tel" name="phone" value="{{ old('phone') }}" class="input @error('phone') input-error @enderror" autocomplete="tel">
                        @error('phone') <p class="field-error">{{ $message }}</p> @enderror
                    </div>
                    <div>
                        <label for="subject" class="label">Subject <span class="font-normal text-slate-400">(optional)</span></label>
                        <input id="subject" name="subject" value="{{ old('subject') }}" class="input @error('subject') input-error @enderror">
                        @error('subject') <p class="field-error">{{ $message }}</p> @enderror
                    </div>
                    <div class="sm:col-span-2">
                        <label for="message" class="label">Message</label>
                        <textarea id="message" name="message" rows="6" required class="input @error('message') input-error @enderror">{{ old('message') }}</textarea>
                        @error('message') <p class="field-error">{{ $message }}</p> @enderror
                    </div>
                    <div class="sm:col-span-2">
                        <button type="submit" class="btn-primary" data-loading-text="Sending…">Send message <x-icon name="arrow-right" class="size-4" /></button>
                    </div>
                </form>
            </div>
        </div>
    </section>

    @if (config('psychoafia.contact.map_embed'))
        <section class="pb-4">
            <div class="container-site">
                <div class="overflow-hidden rounded-[2rem] border border-slate-200 shadow-sm">
                    <iframe src="{{ config('psychoafia.contact.map_embed') }}" class="h-96 w-full" style="border:0" loading="lazy" referrerpolicy="no-referrer-when-downgrade" allowfullscreen title="Map showing our location"></iframe>
                </div>
            </div>
        </section>
    @endif
@endsection
