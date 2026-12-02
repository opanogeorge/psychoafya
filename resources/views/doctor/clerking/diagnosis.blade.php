{{-- Shared: ICD-11 diagnosis search and chosen diagnoses --}}
            {{-- Diagnosis --}}
            <section id="sec-diagnosis" class="card scroll-mt-20 p-6">
                <div class="flex flex-wrap items-center justify-between gap-3">
                    <h3 class="text-lg font-medium text-slate-900">Diagnosis <span class="text-rose-600">*</span></h3>
                    <span class="text-xs text-slate-500">ICD-11 · Mental, behavioural &amp; neurodevelopmental</span>
                </div>
                @error('diagnoses') <p class="field-error">{{ $message }}</p> @enderror

                <script type="application/json" id="icd11-data">@json(\App\Support\Clinical::icd11ForSearch())</script>

                {{-- Search --}}
                <div class="relative mt-4" data-icd-search>
                    <label for="icd-search" class="sr-only">Search ICD-11</label>
                    <div class="relative">
                        <x-icon name="search" class="pointer-events-none absolute left-3.5 top-1/2 size-5 -translate-y-1/2 text-slate-400" />
                        <input id="icd-search" type="search" autocomplete="off" spellcheck="false"
                               class="input pl-11 pr-24" placeholder="Search by name or code — e.g. depression, PTSD, 6A70"
                               role="combobox" aria-expanded="false" aria-controls="icd-results" aria-autocomplete="list" data-icd-input>
                        <kbd class="pointer-events-none absolute right-3 top-1/2 hidden -translate-y-1/2 rounded-md border border-slate-200 bg-slate-50 px-1.5 py-0.5 text-[11px] text-slate-500 sm:block">↑↓ Enter</kbd>
                    </div>
                    <div id="icd-results" role="listbox"
                         class="absolute inset-x-0 top-full z-30 mt-2 hidden max-h-80 overflow-y-auto rounded-2xl border border-slate-200 bg-white p-1.5 shadow-xl shadow-slate-900/10"
                         data-icd-results></div>
                    <p class="mt-1.5 text-xs text-slate-500">Start typing to filter. Pick a result to add it, or add your own wording if it isn’t listed.</p>
                </div>

                {{-- Chosen diagnoses --}}
                <div class="mt-5 space-y-2" data-dx-list>
                    @foreach ($diagnoses as $i => $d)
                        @include('doctor.clerking.dx-row', ['i' => $i, 'd' => $d])
                    @endforeach
                </div>
                <p @class(['rounded-xl border border-dashed border-slate-300 p-5 text-center text-sm text-slate-500', 'hidden' => ! empty($diagnoses)]) data-dx-empty>
                    No diagnosis added yet. Search above to add one — it can be provisional.
                </p>
                <template data-dx-template>
                    @include('doctor.clerking.dx-row', ['i' => '__i__', 'd' => ['code' => '', 'name' => '', 'type' => 'secondary', 'certainty' => 'provisional']])
                </template>
            </section>

