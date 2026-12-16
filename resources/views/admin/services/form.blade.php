@extends('layouts.portal')

@section('title', $service->exists ? 'Edit service' : 'Add service')

@section('actions')
    <a href="{{ route('admin.services.index') }}" class="btn-secondary btn-sm">&larr; Back</a>
@endsection

@section('content')
    <form method="POST" enctype="multipart/form-data"
          action="{{ $service->exists ? route('admin.services.update', $service) : route('admin.services.store') }}"
          class="grid gap-6 xl:grid-cols-[1.6fr_1fr]">
        @csrf
        @if ($service->exists) @method('PUT') @endif

        <div class="card space-y-5 p-6">
            <div class="grid gap-5 sm:grid-cols-2">
                <div>
                    <label for="name" class="label">Name</label>
                    <input id="name" name="name" value="{{ old('name', $service->name) }}" required class="input @error('name') input-error @enderror">
                    @error('name') <p class="field-error">{{ $message }}</p> @enderror
                </div>
                <div>
                    <label for="slug" class="label">URL slug <span class="font-normal text-slate-400">(auto if blank)</span></label>
                    <input id="slug" name="slug" value="{{ old('slug', $service->slug) }}" class="input @error('slug') input-error @enderror">
                    @error('slug') <p class="field-error">{{ $message }}</p> @enderror
                </div>
            </div>

            <div>
                <label for="summary" class="label">Short summary <span class="font-normal text-slate-400">(shown on cards, max 300 characters)</span></label>
                <textarea id="summary" name="summary" rows="3" maxlength="300" required class="input @error('summary') input-error @enderror">{{ old('summary', $service->summary) }}</textarea>
                @error('summary') <p class="field-error">{{ $message }}</p> @enderror
            </div>

            <div>
                <label for="description" class="label">Full description <span class="font-normal text-slate-400">(leave a blank line between paragraphs)</span></label>
                <textarea id="description" name="description" rows="10" class="input @error('description') input-error @enderror">{{ old('description', $service->description) }}</textarea>
                @error('description') <p class="field-error">{{ $message }}</p> @enderror
            </div>
        </div>

        <div class="space-y-6">
            <div class="card space-y-5 p-6">
                <div>
                    <label for="icon" class="label">Icon</label>
                    <select id="icon" name="icon" class="input">
                        @foreach (\App\Models\Service::ICONS as $key => $label)
                            <option value="{{ $key }}" @selected(old('icon', $service->icon) === $key)>{{ $label }}</option>
                        @endforeach
                    </select>
                </div>
                <div class="grid grid-cols-2 gap-4">
                    <div>
                        <label for="duration_minutes" class="label">Duration (min)</label>
                        <input id="duration_minutes" type="number" min="5" max="480" name="duration_minutes" value="{{ old('duration_minutes', $service->duration_minutes) }}" class="input @error('duration_minutes') input-error @enderror">
                        @error('duration_minutes') <p class="field-error">{{ $message }}</p> @enderror
                    </div>
                    <div>
                        <label for="sort_order" class="label">Display order</label>
                        <input id="sort_order" type="number" min="0" name="sort_order" value="{{ old('sort_order', $service->sort_order ?? 0) }}" class="input">
                    </div>
                    <div class="col-span-2" data-service-forms>
                        @php
                            $CFt = \App\Support\ClerkingForms::class;
                            $defaultForm = old('clerking_form', $service->clerking_form ?? 'auto');
                            $ticked = old('clerking_forms', $service->exists ? $service->formKeys() : []);
                        @endphp
                        <p class="label">Clerking forms</p>
                        <p class="-mt-1 mb-2 text-xs text-slate-500">Tick every form doctors may use for this service. The <strong>default</strong> opens first; the others are one click away on the clerking screen.</p>
                        <div class="divide-y divide-slate-100 overflow-hidden rounded-xl border border-slate-200">
                            <label class="flex items-center gap-3 bg-slate-50 px-3 py-2.5 text-sm">
                                <span class="w-5"></span>
                                <span class="flex-1 text-slate-700">Automatic – by age (child &amp; adolescent / adult)</span>
                                <span class="flex items-center gap-1.5 text-xs text-slate-500"><input type="radio" name="clerking_form" value="auto" class="size-4 accent-brand-700" data-form-default @checked($defaultForm === 'auto')> Default</span>
                            </label>
                            @foreach ($CFt::types(true) + collect($ticked)->mapWithKeys(fn ($k) => [$k => $CFt::types()[$k] ?? $k])->all() as $k => $l)
                                <div class="flex items-center gap-3 px-3 py-2.5 text-sm has-[[data-form-tick]:checked]:bg-brand-50/60">
                                    <input type="checkbox" id="sf_{{ $k }}" name="clerking_forms[]" value="{{ $k }}" class="size-4 accent-brand-700" data-form-tick @checked(in_array($k, $ticked, true) || $defaultForm === $k)>
                                    <label for="sf_{{ $k }}" class="flex-1 cursor-pointer">
                                        <span class="text-slate-800">{{ $l }}</span>
                                        <span class="ml-1 inline-flex rounded-full px-1.5 py-0.5 align-middle text-[10px] font-medium ring-1 ring-inset {{ $CFt::style($k)[1] }}">{{ $CFt::style($k)[0] }}</span>
                                    </label>
                                    <label class="flex cursor-pointer items-center gap-1.5 text-xs text-slate-500"><input type="radio" name="clerking_form" value="{{ $k }}" class="size-4 accent-brand-700" data-form-default @checked($defaultForm === $k)> Default</label>
                                </div>
                            @endforeach
                        </div>
                        @error('clerking_form') <p class="field-error">{{ $message }}</p> @enderror
                        @error('clerking_forms.*') <p class="field-error">{{ $message }}</p> @enderror
                        <p class="mt-1 text-xs text-slate-500">e.g. Psychotherapy: <em>Initial psychotherapy clerking</em> (default) + <em>Session notes</em>. Use <em>Forensic</em> for the forensic psychiatry clinic.</p>
                    </div>

                    <div class="col-span-2">
                        <label for="consent_text" class="label">Consent form for this clinic <span class="font-normal text-slate-400">(optional)</span></label>
                        <textarea id="consent_text" name="consent_text" rows="6" class="input text-sm" placeholder="e.g. for MAT: I agree to daily observed dosing, urine drug tests…">{{ old('consent_text', $service->consent_text) }}</textarea>
                        <p class="mt-1 text-xs text-slate-500">Patients booking this clinic see the general consent form (Settings → Booking) <strong>plus</strong> this section, and must agree before booking.</p>
                    </div>
                </div>
                <div class="grid grid-cols-2 gap-4">
                    <div>
                        <label for="fee" class="label">Charge ({{ config('psychoafia.currency', 'KES') }})</label>
                        <input id="fee" type="number" min="0" step="50" name="fee" value="{{ old('fee', $service->fee !== null ? (int) $service->fee : '') }}" placeholder="Free if blank" class="input @error('fee') input-error @enderror">
                        @error('fee') <p class="field-error">{{ $message }}</p> @enderror
                    </div>
                    <div>
                        <label for="fee_note" class="label">Fee note</label>
                        <input id="fee_note" name="fee_note" value="{{ old('fee_note', $service->fee_note) }}" placeholder="e.g. Insurance accepted" class="input">
                    </div>
                </div>
                <div class="space-y-2 rounded-xl border border-amber-200 bg-amber-50/50 p-3">
                    <label class="flex items-center gap-2 text-sm font-medium text-slate-800">
                        <input type="checkbox" name="express_available" value="1" class="size-4 accent-amber-500" @checked(old('express_available', $service->exists ? $service->express_available : true))>
                        <x-icon name="zap" class="size-4 text-amber-500" /> Offer {{ config('psychoafia.express.name', 'Express') }} for this service
                    </label>
                    <div>
                        <label for="express_fee" class="sr-only">Express extra charge</label>
                        <input id="express_fee" type="number" min="0" step="50" name="express_fee" value="{{ old('express_fee', $service->express_fee !== null ? (int) $service->express_fee : '') }}"
                               placeholder="Default: {{ config('psychoafia.express.surcharge_type') === 'percent' ? config('psychoafia.express.surcharge').'% of charge' : config('psychoafia.currency').' '.number_format((float) config('psychoafia.express.surcharge')) }}" class="input">
                        <p class="mt-1 text-xs text-slate-500">Extra {{ config('psychoafia.currency') }} on top of the charge. Leave blank to use the default from Settings → Express.</p>
                    </div>
                </div>
                <label class="flex items-start gap-3 rounded-xl border border-slate-200 bg-slate-50/60 p-3 text-sm text-slate-700">
                    <input type="checkbox" name="payment_exempt" value="1" class="mt-0.5 size-4 accent-brand-700" @checked(old('payment_exempt', $service->payment_exempt))>
                    <span>Exempt from payment
                        <span class="block text-xs text-slate-500">Patients booking this service are never asked to pay, even if a fee is shown.</span></span>
                </label>
                <label class="flex items-center gap-3 text-sm text-slate-700">
                    <input type="checkbox" name="offers_telehealth" value="1" class="size-4 accent-brand-700" @checked(old('offers_telehealth', $service->offers_telehealth))>
                    Available by video (telepsychiatry)
                </label>
                <label class="flex items-center gap-3 text-sm text-slate-700">
                    <input type="checkbox" name="is_active" value="1" class="size-4 accent-brand-700" @checked(old('is_active', $service->is_active))>
                    Show on website
                </label>
            </div>

            <div class="card space-y-3 p-6">
                <label for="image" class="label">Image <span class="font-normal text-slate-400">(optional)</span></label>
                <img id="service-image-preview" src="{{ $service->image_url }}" alt="" @class(['aspect-video w-full rounded-xl object-cover', 'hidden' => ! $service->image_url])>
                @if ($service->image_url)
                    <label class="flex items-center gap-2 text-sm text-slate-600"><input type="checkbox" name="remove_image" value="1" class="size-4 accent-brand-700"> Remove image</label>
                @endif
                <input id="image" type="file" name="image" accept="image/jpeg,image/png,image/webp" data-preview="service-image-preview" class="block w-full text-sm text-slate-600 file:mr-3 file:rounded-lg file:border-0 file:bg-brand-50 file:px-3 file:py-2 file:text-sm file:font-medium file:text-brand-700">
                <p class="text-xs text-slate-500">Shown at the top of the service page. Landscape, at least 1200px wide, max 3 MB.</p>
                @error('image') <p class="field-error">{{ $message }}</p> @enderror
            </div>

            @if ($service->exists)
                @php $linked = $service->clinicSessions()->orderBy('sort_order')->get(); @endphp
                <div class="card space-y-2 p-6 text-sm">
                    <p class="font-medium text-slate-900">Clinic sessions</p>
                    @if ($linked->isEmpty())
                        <p class="text-slate-500">Bookable in every session that offers all services.</p>
                    @else
                        <p class="text-slate-500">Specifically offered in:</p>
                        <ul class="space-y-1">
                            @foreach ($linked as $ls)
                                <li class="text-slate-700">{{ $ls->name }} <span class="text-xs text-slate-500">· {{ $ls->hours }} · {{ $ls->days_label }}</span></li>
                            @endforeach
                        </ul>
                        <p class="text-xs text-slate-500">…plus any session set to “All services”.</p>
                    @endif
                    @can('schedule.manage')
                        <a href="{{ route('admin.schedule.index') }}" class="inline-block text-xs font-medium text-brand-700 hover:underline">Edit in Clinic schedule →</a>
                    @endcan
                </div>
            @endif

            <button class="btn-primary w-full">{{ $service->exists ? 'Save changes' : 'Create service' }}</button>
        </div>
    </form>
@endsection
