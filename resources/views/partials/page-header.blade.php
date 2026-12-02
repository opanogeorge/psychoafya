{{-- @include('partials.page-header', ['eyebrow' => '...', 'title' => '...', 'intro' => '...']) --}}
<section class="border-b border-slate-200/70 bg-gradient-to-br from-brand-50 via-sand-50 to-white">
    <div class="container-site py-16 lg:py-20">
        @isset($eyebrow)
            <p class="text-sm font-semibold uppercase tracking-wider text-brand-600">{{ $eyebrow }}</p>
        @endisset
        <h1 class="mt-3 max-w-3xl text-4xl font-medium tracking-tight sm:text-5xl">{{ $title }}</h1>
        @isset($intro)
            <p class="mt-5 max-w-2xl text-lg leading-relaxed text-slate-600">{{ $intro }}</p>
        @endisset
    </div>
</section>
