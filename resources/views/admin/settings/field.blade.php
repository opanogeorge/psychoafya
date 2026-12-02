{{-- One settings field. Expects $key (dot path) and $field (definition from SettingsRegistry). --}}
@php
    $input = \App\Support\SettingsRegistry::input($key);
    $current = config('psychoafia.'.$key);
    $type = $field['type'];
    $value = old($input, is_array($current) ? '' : $current);
@endphp

<div @class(['sm:col-span-2' => $field['wide'] || in_array($type, ['textarea', 'textarea-lg'])])>
    @if ($type === 'toggle')
        <label class="flex cursor-pointer items-start justify-between gap-4 rounded-xl border border-slate-200 bg-slate-50/60 p-4">
            <span>
                <span class="block text-sm font-medium text-slate-900">{{ $field['label'] }}</span>
                @if ($field['help']) <span class="mt-0.5 block text-xs text-slate-500">{{ $field['help'] }}</span> @endif
            </span>
            <input type="hidden" name="{{ $input }}" value="0">
            <input type="checkbox" name="{{ $input }}" value="1" class="peer sr-only" @checked(old($input, $current ? '1' : '0') == '1')>
            <span class="relative mt-0.5 h-6 w-11 shrink-0 rounded-full bg-slate-300 transition after:absolute after:left-0.5 after:top-0.5 after:size-5 after:rounded-full after:bg-white after:shadow after:transition peer-checked:bg-brand-600 peer-checked:after:translate-x-5 peer-focus-visible:ring-2 peer-focus-visible:ring-brand-400 peer-focus-visible:ring-offset-2"></span>
        </label>
    @else
        <label for="{{ $input }}" class="label">{{ $field['label'] }}</label>

        @switch($type)
            @case('textarea')
            @case('textarea-lg')
                <textarea id="{{ $input }}" name="{{ $input }}" rows="{{ $type === 'textarea-lg' ? 8 : 3 }}"
                          @if ($field['counter']) data-counter="{{ $input }}__count" @endif
                          class="input @error($input) input-error @enderror">{{ $value }}</textarea>
                @if ($field['counter'])
                    <p class="mt-1 text-right text-xs text-slate-400"><span id="{{ $input }}__count">{{ mb_strlen((string) $value) }}</span> characters</p>
                @endif
                @break

            @case('select')
                <select id="{{ $input }}" name="{{ $input }}" class="input @error($input) input-error @enderror">
                    @foreach ($field['options'] as $optValue => $optLabel)
                        <option value="{{ $optValue }}" @selected((string) $value === (string) $optValue)>{{ $optLabel }}</option>
                    @endforeach
                </select>
                @break

            @case('secret')
                <input id="{{ $input }}" type="password" name="{{ $input }}" autocomplete="new-password"
                       placeholder="{{ filled($current) ? '•••••••• saved – type to replace' : 'Not set' }}"
                       class="input @error($input) input-error @enderror">
                @if (filled($current))
                    <label class="mt-2 flex items-center gap-2 text-xs text-slate-500">
                        <input type="checkbox" name="{{ $input }}__clear" value="1" class="size-3.5 accent-rose-600"> Remove saved value
                    </label>
                @endif
                @break

            @case('image')
                <div class="flex flex-wrap items-center gap-4">
                    <div class="grid h-20 min-w-20 max-w-48 place-items-center overflow-hidden rounded-xl border border-dashed border-slate-300 bg-slate-50 p-2">
                        <img id="{{ $input }}__preview" src="{{ $current ? \Illuminate\Support\Facades\Storage::disk('public')->url($current) : '' }}" alt=""
                             @class(['max-h-16 w-auto object-contain', 'hidden' => ! $current])>
                        @unless ($current) <x-icon name="sparkles" class="size-6 text-slate-300" data-placeholder-for="{{ $input }}__preview" /> @endunless
                    </div>
                    <div class="flex-1">
                        <input id="{{ $input }}" type="file" name="{{ $input }}" accept="image/*" data-preview="{{ $input }}__preview"
                               class="block w-full text-sm text-slate-600 file:mr-3 file:rounded-lg file:border-0 file:bg-brand-50 file:px-3 file:py-2 file:text-sm file:font-medium file:text-brand-700 hover:file:bg-brand-100">
                        @if ($current)
                            <label class="mt-2 flex items-center gap-2 text-xs text-slate-500">
                                <input type="checkbox" name="{{ $input }}__remove" value="1" class="size-3.5 accent-rose-600"> Remove current image
                            </label>
                        @endif
                    </div>
                </div>
                @break

            @default
                <input id="{{ $input }}" name="{{ $input }}" value="{{ $value }}"
                       type="{{ ['email' => 'email', 'url' => 'url', 'number' => 'number'][$type] ?? 'text' }}"
                       class="input @error($input) input-error @enderror">
        @endswitch

        @error($input) <p class="field-error">{{ $message }}</p> @enderror
        @if ($field['help'] && $type !== 'toggle') <p class="mt-1.5 text-xs text-slate-500">{{ $field['help'] }}</p> @endif
    @endif
</div>
