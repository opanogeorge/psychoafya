@extends('layouts.app')

@section('title', 'Add a facility')

@section('content')
    @include('partials.page-header', [
        'eyebrow' => 'Our clinics',
        'title' => 'Add a mental health facility',
        'intro' => 'Help others find care near them. Our team verifies every facility (by phone and licence check) before it is listed.',
    ])

    <section class="py-10 lg:py-12">
        <div class="container-site max-w-3xl">
            <form method="POST" action="{{ route('clinics.store') }}" class="card space-y-8 p-6 sm:p-8" novalidate>
                @csrf
                <fieldset class="grid gap-5 sm:grid-cols-2">
                    <legend class="mb-3 text-xl font-medium text-brand-900 sm:col-span-2">The facility</legend>
                    <div class="sm:col-span-2"><label class="label" for="name">Facility name</label><input id="name" name="name" value="{{ old('name') }}" required class="input @error('name') input-error @enderror">@error('name')<p class="field-error">{{ $message }}</p>@enderror</div>
                    <div class="sm:col-span-2">
                        <label class="label" for="type">Type</label>
                        <select id="type" name="type" required class="input @error('type') input-error @enderror">
                            <option value="">Choose…</option>
                            @foreach (\Illuminate\Support\Arr::except(\App\Models\Facility::TYPES, ['our_clinic']) as $k => $l)<option value="{{ $k }}" @selected(old('type') === $k)>{{ $l }}</option>@endforeach
                        </select>
                        @error('type')<p class="field-error">{{ $message }}</p>@enderror
                    </div>
                    <div>
                        <label class="label" for="county">County</label>
                        <select id="county" name="county" required class="input @error('county') input-error @enderror">
                            <option value="">Choose…</option>
                            @foreach ($counties as $c)<option value="{{ $c }}" @selected(old('county') === $c)>{{ $c }}</option>@endforeach
                        </select>
                        @error('county')<p class="field-error">{{ $message }}</p>@enderror
                    </div>
                    <div><label class="label" for="town">Town / area</label><input id="town" name="town" value="{{ old('town') }}" required class="input @error('town') input-error @enderror">@error('town')<p class="field-error">{{ $message }}</p>@enderror</div>
                    <div class="sm:col-span-2"><label class="label" for="address">Street, building or landmark</label><input id="address" name="address" value="{{ old('address') }}" class="input"></div>
                    <div class="sm:col-span-2 flex flex-wrap items-center gap-3 rounded-xl bg-slate-50 p-3 text-sm" data-geo-fill>
                        <button type="button" class="btn-secondary btn-sm" data-geo-btn><x-icon name="locate" class="size-4" /> I’m at the facility – use my location</button>
                        <span class="text-xs text-slate-500" data-geo-msg>{{ old('latitude') ? 'Location added.' : 'Optional – helps patients find it by distance.' }}</span>
                        <input type="hidden" name="latitude" value="{{ old('latitude') }}" data-geo-lat>
                        <input type="hidden" name="longitude" value="{{ old('longitude') }}" data-geo-lng>
                    </div>
                    <div><label class="label" for="phone">Facility phone</label><input id="phone" name="phone" value="{{ old('phone') }}" required class="input @error('phone') input-error @enderror">@error('phone')<p class="field-error">{{ $message }}</p>@enderror</div>
                    <div><label class="label" for="email">Facility email <span class="font-normal text-slate-400">(optional)</span></label><input id="email" type="email" name="email" value="{{ old('email') }}" class="input"></div>
                    <div><label class="label" for="opening_hours">Opening hours <span class="font-normal text-slate-400">(optional)</span></label><input id="opening_hours" name="opening_hours" value="{{ old('opening_hours') }}" class="input" placeholder="e.g. Mon–Fri 8am–5pm"></div>
                    <div><label class="label" for="website">Website <span class="font-normal text-slate-400">(optional)</span></label><input id="website" name="website" value="{{ old('website') }}" class="input" placeholder="https://">@error('website')<p class="field-error">{{ $message }}</p>@enderror</div>
                    <div class="sm:col-span-2"><label class="label" for="services">Mental health services offered</label><textarea id="services" name="services" rows="3" class="input" placeholder="e.g. Psychiatric outpatient clinic, counselling, MAT, admissions">{{ old('services') }}</textarea></div>
                </fieldset>

                <fieldset class="grid gap-5 border-t border-slate-200 pt-6 sm:grid-cols-2">
                    <legend class="mb-3 text-xl font-medium text-brand-900 sm:col-span-2">About you</legend>
                    <div><label class="label" for="submitted_name">Your name</label><input id="submitted_name" name="submitted_name" value="{{ old('submitted_name', auth()->user()?->name) }}" required class="input @error('submitted_name') input-error @enderror">@error('submitted_name')<p class="field-error">{{ $message }}</p>@enderror</div>
                    <div><label class="label" for="submitted_role">Your link to the facility</label><input id="submitted_role" name="submitted_role" value="{{ old('submitted_role') }}" required class="input @error('submitted_role') input-error @enderror" placeholder="e.g. Facility in-charge, staff, patient">@error('submitted_role')<p class="field-error">{{ $message }}</p>@enderror</div>
                    <div><label class="label" for="submitted_phone">Your phone</label><input id="submitted_phone" name="submitted_phone" value="{{ old('submitted_phone', auth()->user()?->phone) }}" required class="input @error('submitted_phone') input-error @enderror">@error('submitted_phone')<p class="field-error">{{ $message }}</p>@enderror</div>
                    <div><label class="label" for="submitted_email">Your email <span class="font-normal text-slate-400">(optional)</span></label><input id="submitted_email" type="email" name="submitted_email" value="{{ old('submitted_email', auth()->user()?->email) }}" class="input"></div>
                    <label class="flex items-start gap-3 text-sm text-slate-700 sm:col-span-2">
                        <input type="checkbox" name="declaration" value="1" class="mt-0.5 size-4 accent-brand-700" @checked(old('declaration'))>
                        <span>The details are correct to the best of my knowledge. I understand the clinic will verify them before listing, and may contact me or the facility.</span>
                    </label>
                    @error('declaration')<p class="field-error sm:col-span-2">{{ $message }}</p>@enderror
                </fieldset>

                <div class="flex flex-wrap items-center gap-3">
                    <button class="btn-primary">Send for verification</button>
                    <a href="{{ route('clinics.index') }}" class="btn-ghost">Cancel</a>
                </div>
            </form>
        </div>
    </section>
@endsection
