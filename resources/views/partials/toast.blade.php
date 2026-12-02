{{-- Flash message as an auto-dismissing toast --}}
@if (session('status'))
    <div class="pointer-events-none fixed inset-x-4 top-4 z-50 flex justify-center sm:inset-x-auto sm:right-6 sm:top-6" aria-live="polite">
        <div class="pointer-events-auto flex max-w-md items-start gap-3 rounded-2xl border border-brand-200 bg-white p-4 pr-3 text-sm text-slate-800 shadow-xl shadow-brand-900/10 transition duration-300"
             role="status" data-toast>
            <span class="grid size-7 shrink-0 place-items-center rounded-full bg-brand-100 text-brand-700"><x-icon name="check" class="size-4" /></span>
            <p class="flex-1 pt-1">{{ session('status') }}</p>
            <button type="button" class="rounded-lg p-1 text-slate-400 hover:bg-slate-100 hover:text-slate-700" data-toast-close aria-label="Dismiss"><x-icon name="x" class="size-4" /></button>
        </div>
    </div>
@endif
