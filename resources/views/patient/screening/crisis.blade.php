{{-- Shown with any result that suggests risk. Expects $screening. --}}
<section class="rounded-2xl border-2 border-rose-200 bg-rose-50 p-6 text-rose-950" role="alert">
    <h2 class="flex items-center gap-2 font-sans text-lg font-semibold"><x-icon name="alert" class="size-5" /> Please reach out for support now</h2>
    <p class="mt-2 text-sm leading-relaxed">Some of your answers suggest you may be having thoughts of harming yourself. You deserve support, and you don’t have to go through this alone. If you feel you might act on these thoughts, or you’re not safe right now, please call one of these numbers or go to the nearest hospital emergency department.</p>
    <div class="mt-4 grid gap-2 sm:grid-cols-3">
        @foreach (config('psychoafia.crisis_lines') as $line)
            <a href="tel:{{ $line['tel'] }}" class="rounded-xl bg-white px-4 py-3 text-center shadow-sm ring-1 ring-rose-200 hover:ring-rose-400">
                <span class="block text-lg font-semibold">{{ $line['number'] }}</span>
                <span class="block text-xs text-rose-800">{{ $line['name'] }} · {{ $line['note'] }}</span>
            </a>
        @endforeach
    </div>
    @if ($screening->help_requested_at)
        <p class="mt-4 flex items-center gap-2 text-sm font-medium"><x-icon name="check" class="size-4" /> You asked the clinic to contact you on {{ $screening->help_requested_at->format('j M, g:i a') }}.</p>
    @else
        <form method="POST" action="{{ route('patient.screening.help', $screening) }}" class="mt-4">
            @csrf
            <button class="btn bg-rose-600 text-white hover:bg-rose-700" data-loading-text="Sending…"><x-icon name="phone" class="size-4" /> Ask the clinic to contact me</button>
            <p class="mt-2 text-xs text-rose-800">We’ll share this result with the clinic so a team member can call you. This isn’t an emergency service, so for immediate help use the numbers above.</p>
        </form>
    @endif
</section>
