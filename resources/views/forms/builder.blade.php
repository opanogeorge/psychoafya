@extends('layouts.portal')

@section('title', $form->exists ? 'Edit form: '.$form->name : 'New clerking form')
@section('subtitle', 'Sections and fields – saved forms appear in the clerking page, previews and blank prints')

@section('actions')
    <a href="{{ route('admin.forms.index') }}" class="btn-secondary btn-sm">&larr; All forms</a>
    @if ($form->exists)
        <a href="{{ route('admin.forms.show', $form->key) }}" target="_blank" class="btn-secondary btn-sm"><x-icon name="file-text" class="size-4" /> Preview</a>
    @endif
@endsection

@section('content')
    @php $CF = \App\Support\ClerkingForms::class; @endphp

    <form method="POST" action="{{ $form->exists ? route('admin.forms.update', $form) : route('admin.forms.store') }}" class="grid gap-6 xl:grid-cols-[minmax(0,1fr)_300px]" data-builder-form>
        @csrf
        @if ($form->exists) @method('PUT') @endif
        <input type="hidden" name="definition" value="" data-builder-output>

        <div class="min-w-0 space-y-5">
            @if ($errors->has('definition'))
                <div class="rounded-2xl border border-rose-200 bg-rose-50 p-4 text-sm text-rose-800">
                    <p class="font-medium">Please fix these before saving:</p>
                    <ul class="mt-1 list-disc pl-5">@foreach ($errors->get('definition') as $e)<li>{{ $e }}</li>@endforeach</ul>
                </div>
            @endif
            @if ($usage)
                <p class="rounded-2xl border border-sky-200 bg-sky-50 px-4 py-3 text-sm text-sky-900">This form is used by {{ $usage }} record(s) / service(s). Edits apply to new and draft clerkings; renaming a field keeps its saved answers. Removing a field hides it from the screen and printouts, but old answers stay in the database.</p>
            @endif

            <div class="space-y-4" data-builder></div>

            <button type="button" class="flex w-full items-center justify-center gap-2 rounded-2xl border-2 border-dashed border-slate-300 py-4 text-sm font-semibold text-slate-600 transition hover:border-brand-400 hover:bg-brand-50 hover:text-brand-800" data-add-section>
                <x-icon name="plus" class="size-5" /> Add section
            </button>
        </div>

        <aside class="space-y-5 self-start xl:sticky xl:top-24">
            <section class="card space-y-4 p-5">
                <h2 class="font-sans text-base font-semibold text-slate-900">Form details</h2>
                <div>
                    <label for="name" class="label">Form name <span class="text-rose-600">*</span></label>
                    <input id="name" name="name" value="{{ old('name', $form->name) }}" required maxlength="120" class="input @error('name') input-error @enderror" placeholder="e.g. Addiction psychiatry clerking">
                    @error('name') <p class="field-error">{{ $message }}</p> @enderror
                </div>
                <div>
                    <label for="short_name" class="label">Short name</label>
                    <input id="short_name" name="short_name" value="{{ old('short_name', $form->short_name) }}" maxlength="40" class="input" placeholder="e.g. Addiction">
                </div>
                <div>
                    <label for="description" class="label">Description</label>
                    <textarea id="description" name="description" rows="2" maxlength="255" class="input" placeholder="Which clinic it is for">{{ old('description', $form->description) }}</textarea>
                </div>
                <div>
                    <span class="label">Colour</span>
                    <div class="flex flex-wrap gap-2">
                        @foreach ($CF::PALETTE as $color => [$pill])
                            <label class="cursor-pointer">
                                <input type="radio" name="color" value="{{ $color }}" class="peer sr-only" @checked(old('color', $form->color ?? 'emerald') === $color)>
                                <span class="pill {{ $pill }} capitalize peer-checked:ring-2 peer-checked:ring-slate-900">{{ $color }}</span>
                            </label>
                        @endforeach
                    </div>
                </div>
                <label class="flex items-start gap-2 text-sm text-slate-700">
                    <input type="checkbox" name="is_active" value="1" class="mt-0.5 size-4" @checked(old('is_active', $form->is_active ?? true))>
                    <span>Available to doctors and services</span>
                </label>
            </section>

            <section class="card space-y-2 p-5">
                <button name="after" value="edit" class="btn-primary w-full" data-loading-text="Saving…"><x-icon name="check" class="size-4" /> Save form</button>
                <button name="after" value="preview" class="btn-secondary w-full">Save &amp; preview</button>
                <p class="pt-1 text-xs text-slate-500"><span data-builder-count></span>. Tip: link the main fields to standard fields (presenting complaint, medications…) so summaries and history keep working.</p>
            </section>
        </aside>
    </form>

    @php
        $oldDefinition = old('definition');
        $builderData = [
            'definition' => $editor,
            'types' => \App\Services\FormBuilder::TYPES,
            'columns' => $CF::COLUMNS,
            'blocks' => $CF::BLOCKS,
            'old' => $oldDefinition ? json_decode($oldDefinition, true) : null,
        ];
    @endphp
    <script type="application/json" id="builder-data">{!! json_encode($builderData, JSON_HEX_TAG | JSON_HEX_AMP | JSON_HEX_APOS | JSON_HEX_QUOT | JSON_UNESCAPED_UNICODE) !!}</script>
@endsection
