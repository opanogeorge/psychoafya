{{-- Suggestions & complaints form. Used at the bottom of the home page and on /feedback. --}}
@php $fbType = old('type', request('type', 'suggestion')); @endphp
<div class="grid gap-10 lg:grid-cols-[1fr_1.35fr] lg:gap-14">
    <div>
        <p class="text-sm font-semibold uppercase tracking-wider text-brand-600">We’re listening</p>
        <h2 class="mt-3 text-3xl font-medium sm:text-4xl">Suggestions &amp; complaints</h2>
        <p class="mt-4 text-lg leading-relaxed text-slate-600">Tell us what we can do better, report a problem, or let us know what went well. Every message is read by our team.</p>
        <ul class="mt-6 space-y-3 text-slate-600">
            <li class="flex gap-3"><x-icon name="shield-check" class="mt-0.5 size-5 shrink-0 text-brand-600" /> You can send it anonymously.</li>
            <li class="flex gap-3"><x-icon name="clock" class="mt-0.5 size-5 shrink-0 text-brand-600" /> Complaints are reviewed within 2 working days.</li>
            <li class="flex gap-3"><x-icon name="message-circle" class="mt-0.5 size-5 shrink-0 text-brand-600" /> Want a reply? Leave your email or phone.</li>
        </ul>
        <p class="mt-6 rounded-xl bg-rose-50 p-4 text-sm text-rose-800">This form is not for emergencies. If you or someone else is in danger, call <a href="tel:999" class="font-semibold underline">999</a> or <a href="tel:112" class="font-semibold underline">112</a>, or Kenya Red Cross on <a href="tel:1199" class="font-semibold underline">1199</a>.</p>
    </div>

    <div class="rounded-[1.75rem] border border-slate-200 bg-white p-6 shadow-sm sm:p-8">
        @if (session('feedback_sent'))
            <div class="py-6 text-center">
                <span class="mx-auto grid size-16 place-items-center rounded-full bg-emerald-50"><x-icon name="check" class="size-8 text-emerald-600" /></span>
                <h3 class="mt-5 font-sans text-2xl font-semibold text-slate-900">Thank you</h3>
                <p class="mt-2 text-slate-600">We’ve received your message. Your reference is <strong class="font-mono text-slate-900">{{ session('feedback_sent') }}</strong>.</p>
                <a href="{{ url()->current() }}#feedback" class="mt-6 inline-block text-sm font-semibold text-brand-700 underline">Send another</a>
            </div>
        @else
            <form method="POST" action="{{ route('feedback.store') }}" class="space-y-5" data-feedback-form>
                @csrf
                <div class="hidden" aria-hidden="true"><label>Leave empty <input type="text" name="website" tabindex="-1" autocomplete="off"></label></div>

                <fieldset>
                    <legend class="label">This is a…</legend>
                    <div class="grid grid-cols-3 gap-2">
                        @foreach (['suggestion' => ['Suggestion', 'sparkles'], 'complaint' => ['Complaint', 'alert-triangle'], 'compliment' => ['Compliment', 'heart']] as $value => [$label, $icon])
                            <label class="cursor-pointer">
                                <input type="radio" name="type" value="{{ $value }}" class="peer sr-only" @checked($fbType === $value)>
                                <span class="flex flex-col items-center gap-1.5 rounded-xl border border-slate-200 px-2 py-3 text-sm font-medium text-slate-700 transition hover:border-brand-300 peer-checked:border-brand-700 peer-checked:bg-brand-50 peer-checked:text-brand-900 peer-focus-visible:ring-4 peer-focus-visible:ring-brand-100">
                                    <x-icon :name="$icon" class="size-5" /> {{ $label }}
                                </span>
                            </label>
                        @endforeach
                    </div>
                    @error('type') <p class="field-error">{{ $message }}</p> @enderror
                </fieldset>

                <div>
                    <label for="fb-about" class="label">What is it about? <span class="font-normal text-slate-400">(optional)</span></label>
                    <select id="fb-about" name="about" class="input">
                        <option value="">Choose…</option>
                        @foreach (\App\Models\Feedback::ABOUT as $k => $v)<option value="{{ $k }}" @selected(old('about') === $k)>{{ $v }}</option>@endforeach
                    </select>
                </div>

                <div>
                    <label for="fb-message" class="label">Your message</label>
                    <textarea id="fb-message" name="message" rows="5" maxlength="3000" required placeholder="What happened, or what would you like us to change?" class="input @error('message') input-error @enderror">{{ old('message') }}</textarea>
                    @error('message') <p class="field-error">{{ $message }}</p> @enderror
                </div>

                <label class="flex items-center gap-3 text-sm text-slate-700">
                    <input type="checkbox" name="anonymous" value="1" class="size-4 rounded border-slate-300 text-brand-600" @checked(old('anonymous')) data-fb-anon>
                    Send anonymously (we won’t know who you are, so we can’t reply)
                </label>

                <div class="space-y-4" data-fb-contact>
                    <label class="flex items-center gap-3 text-sm text-slate-700">
                        <input type="checkbox" name="wants_reply" value="1" class="size-4 rounded border-slate-300 text-brand-600" @checked(old('wants_reply', true))>
                        I would like a reply
                    </label>
                    <div class="grid gap-4 sm:grid-cols-3">
                        <div>
                            <label for="fb-name" class="label">Name <span class="font-normal text-slate-400">(optional)</span></label>
                            <input id="fb-name" name="name" value="{{ old('name', auth()->user()?->name) }}" autocomplete="name" class="input">
                        </div>
                        <div>
                            <label for="fb-email" class="label">Email</label>
                            <input id="fb-email" name="email" type="email" value="{{ old('email', auth()->user()?->email) }}" autocomplete="email" class="input @error('email') input-error @enderror">
                        </div>
                        <div>
                            <label for="fb-phone" class="label">Phone</label>
                            <input id="fb-phone" name="phone" type="tel" value="{{ old('phone', auth()->user()?->phone) }}" autocomplete="tel" class="input">
                        </div>
                    </div>
                    @error('email') <p class="field-error">{{ $message }}</p> @enderror
                </div>

                <button class="btn-primary w-full py-3 text-base"><x-icon name="send" class="size-4" /> Send</button>
            </form>
        @endif
    </div>
</div>
