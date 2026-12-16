<section class="pt-12 lg:pt-14">
    <div class="container-site">
        <div class="relative overflow-hidden rounded-[2rem] bg-brand-800 px-8 py-14 text-center sm:px-16">
            <div class="pointer-events-none absolute -left-20 -top-20 size-72 rounded-full bg-brand-600/40 blur-3xl"></div>
            <div class="pointer-events-none absolute -bottom-24 -right-10 size-72 rounded-full bg-brand-500/30 blur-3xl"></div>
            <div class="relative">
                <h2 class="mx-auto max-w-2xl text-3xl font-medium text-white sm:text-4xl">Taking the first step is often the hardest. We’re here when you’re ready.</h2>
                <div class="mt-8 flex flex-wrap justify-center gap-3">
                    <a href="{{ route('appointments.create') }}" class="btn bg-white px-6 py-3.5 text-base text-brand-800 hover:bg-brand-50">
                        Book an appointment <x-icon name="arrow-right" class="size-4" />
                    </a>
                    <a href="tel:{{ preg_replace('/\s+/', '', config('psychoafia.contact.phone')) }}" class="btn border border-white/30 px-6 py-3.5 text-base text-white hover:bg-white/10">
                        <x-icon name="phone" class="size-4" /> {{ config('psychoafia.contact.phone') }}
                    </a>
                </div>
            </div>
        </div>
    </div>
</section>
