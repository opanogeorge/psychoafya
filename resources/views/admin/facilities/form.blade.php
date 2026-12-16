@extends('layouts.portal')

@section('title', $facility->exists ? 'Edit '.$facility->name : 'Add facility')

@section('actions')
    <a href="{{ route('admin.facilities.index') }}" class="btn-secondary btn-sm">Back</a>
@endsection

@section('content')
    <form method="POST" action="{{ $facility->exists ? route('admin.facilities.update', $facility) : route('admin.facilities.store') }}" class="card max-w-3xl space-y-5 p-6 sm:p-8">
        @csrf @if ($facility->exists) @method('PUT') @endif
        <div class="grid gap-5 sm:grid-cols-2">
            <div class="sm:col-span-2"><label class="label" for="name">Name</label><input id="name" name="name" value="{{ old('name', $facility->name) }}" required class="input @error('name') input-error @enderror">@error('name')<p class="field-error">{{ $message }}</p>@enderror</div>
            <div>
                <label class="label" for="type">Type</label>
                <select id="type" name="type" class="input">@foreach (\App\Models\Facility::TYPES as $k => $l)<option value="{{ $k }}" @selected(old('type', $facility->type) === $k)>{{ $l }}</option>@endforeach</select>
            </div>
            <label class="flex items-center gap-3 self-end rounded-xl border border-slate-200 px-4 py-3 text-sm has-[:checked]:border-brand-500 has-[:checked]:bg-brand-50">
                <input type="checkbox" name="is_ours" value="1" class="size-4 accent-brand-700" @checked(old('is_ours', $facility->is_ours))> This is one of our clinics (shown first, with “Book”)
            </label>
            <div>
                <label class="label" for="county">County</label>
                <select id="county" name="county" class="input">@foreach ($counties as $c)<option value="{{ $c }}" @selected(old('county', $facility->county) === $c)>{{ $c }}</option>@endforeach</select>
            </div>
            <div><label class="label" for="town">Town / area</label><input id="town" name="town" value="{{ old('town', $facility->town) }}" required class="input @error('town') input-error @enderror"></div>
            <div class="sm:col-span-2"><label class="label" for="address">Street, building or landmark</label><input id="address" name="address" value="{{ old('address', $facility->address) }}" class="input"></div>
            <div><label class="label" for="latitude">Latitude <span class="font-normal text-slate-400">(optional)</span></label><input id="latitude" name="latitude" value="{{ old('latitude', $facility->latitude) }}" class="input" placeholder="-0.0917"></div>
            <div><label class="label" for="longitude">Longitude <span class="font-normal text-slate-400">(optional)</span></label><input id="longitude" name="longitude" value="{{ old('longitude', $facility->longitude) }}" class="input" placeholder="34.7680"></div>
            <p class="-mt-3 text-xs text-slate-500 sm:col-span-2">Tip: in Google Maps, long-press the place and copy the two numbers shown. With them, patients can sort by distance.</p>
            <div><label class="label" for="phone">Phone</label><input id="phone" name="phone" value="{{ old('phone', $facility->phone) }}" class="input"></div>
            <div><label class="label" for="email">Email</label><input id="email" type="email" name="email" value="{{ old('email', $facility->email) }}" class="input"></div>
            <div><label class="label" for="opening_hours">Opening hours</label><input id="opening_hours" name="opening_hours" value="{{ old('opening_hours', $facility->opening_hours) }}" class="input"></div>
            <div><label class="label" for="website">Website</label><input id="website" name="website" value="{{ old('website', $facility->website) }}" class="input">@error('website')<p class="field-error">{{ $message }}</p>@enderror</div>
            <div class="sm:col-span-2"><label class="label" for="services">Services offered</label><textarea id="services" name="services" rows="3" class="input">{{ old('services', $facility->services) }}</textarea></div>
            <div><label class="label" for="sort_order">Display order</label><input id="sort_order" type="number" name="sort_order" value="{{ old('sort_order', $facility->sort_order ?? 0) }}" class="input"></div>
        </div>
        <button class="btn-primary">{{ $facility->exists ? 'Save changes' : 'Add and list' }}</button>
    </form>
@endsection
