@extends('layouts.portal')

@section('title', 'Settings · '.$definition['label'])

@section('content')
    <div class="grid gap-6 xl:grid-cols-[15rem_1fr]">
        {{-- Settings navigation --}}
        <nav class="flex gap-2 overflow-x-auto pb-1 xl:flex-col xl:overflow-visible" aria-label="Settings sections">
            @foreach ($tabs as $key => $t)
                <a href="{{ route('admin.settings.edit', $key) }}"
                   @class([
                       'flex shrink-0 items-center gap-3 rounded-xl px-4 py-2.5 text-sm font-medium transition',
                       'bg-white text-brand-800 shadow-sm ring-1 ring-slate-200' => $tab === $key,
                       'text-slate-600 hover:bg-white/70 hover:text-slate-900' => $tab !== $key,
                   ])>
                    <x-icon :name="$t['icon']" class="size-4" /> {{ $t['label'] }}
                </a>
            @endforeach
            @can('settings.messaging')
            <a href="{{ route('admin.settings.logs') }}" class="flex shrink-0 items-center gap-3 rounded-xl px-4 py-2.5 text-sm font-medium text-slate-600 hover:bg-white/70 hover:text-slate-900">
                <x-icon name="clipboard-check" class="size-4" /> Notification log
            </a>
            @endcan
        </nav>

        <div class="min-w-0 max-w-4xl space-y-6">
            <div>
                <h2 class="text-2xl font-medium">{{ $definition['label'] }}</h2>
                <p class="mt-1 text-sm text-slate-500">{{ $definition['intro'] }}</p>
            </div>

            @if ($tab === 'booking' && ! \App\Services\MailSettings::isLive())
                <div class="flex gap-3 rounded-xl border border-amber-200 bg-amber-50 p-4 text-sm text-amber-900">
                    <x-icon name="alert" class="size-5 shrink-0" />
                    <p>Email sending isn’t switched on yet, so activation emails will only be written to the log. Set up
                        @can('settings.messaging') <a href="{{ route('admin.settings.edit', 'email') }}" class="font-semibold underline">Email settings</a> @else Email settings @endcan
                        before you turn on account activation.</p>
                </div>
            @endif

            @if (session('test_error'))
                <div class="rounded-xl border border-rose-200 bg-rose-50 p-4 text-sm text-rose-800 break-words">{{ session('test_error') }}</div>
            @endif

            @if ($errors->any())
                <div class="rounded-xl border border-rose-200 bg-rose-50 p-4 text-sm text-rose-800">Please fix the highlighted fields below.</div>
            @endif

            <form method="POST" action="{{ route('admin.settings.update', $tab) }}" enctype="multipart/form-data" class="space-y-6">
                @csrf @method('PUT')

                @foreach ($definition['sections'] as $section => $fields)
                    <section class="card p-6 sm:p-8">
                        <h3 class="font-sans text-base font-semibold text-slate-900">{{ $section }}</h3>
                        <div class="mt-5 grid gap-5 sm:grid-cols-2">
                            @foreach ($fields as $key => $field)
                                @include('admin.settings.field', ['key' => $key, 'field' => $field])
                            @endforeach
                        </div>
                    </section>
                @endforeach

                @if (! empty($definition['crisis']))
                    <section class="card p-6 sm:p-8">
                        <h3 class="font-sans text-base font-semibold text-slate-900">Crisis &amp; emergency numbers</h3>
                        <p class="mt-1 text-sm text-slate-500">Shown at the top of every page, in the footer and on the booking page. Check them regularly. Leave a row empty to remove it.</p>
                        <div class="mt-5 space-y-3">
                            <div class="hidden grid-cols-[1.3fr_1fr_1fr] gap-3 text-xs font-semibold uppercase tracking-wider text-slate-500 sm:grid">
                                <span>Service name</span><span>Number</span><span>Note</span>
                            </div>
                            @foreach (old('crisis', $crisisLines) as $i => $line)
                                <div class="grid gap-3 sm:grid-cols-[1.3fr_1fr_1fr]">
                                    <input name="crisis[{{ $i }}][name]" value="{{ $line['name'] ?? '' }}" placeholder="e.g. Kenya Red Cross" class="input" aria-label="Service name">
                                    <input name="crisis[{{ $i }}][number]" value="{{ $line['number'] ?? '' }}" placeholder="e.g. 1199" class="input" aria-label="Number">
                                    <input name="crisis[{{ $i }}][note]" value="{{ $line['note'] ?? '' }}" placeholder="e.g. Toll-free, 24/7" class="input" aria-label="Note">
                                </div>
                            @endforeach
                        </div>
                    </section>
                @endif

                <div class="sticky bottom-4 z-10 flex justify-end">
                    <button class="btn-primary px-8 shadow-lg shadow-brand-900/20" data-loading-text="Saving…">Save {{ strtolower($definition['label']) }}</button>
                </div>
            </form>

            {{-- Test tools --}}
            @if (($definition['test'] ?? null) === 'email')
                <form method="POST" action="{{ route('admin.settings.test-email') }}" class="card flex flex-wrap items-end gap-4 border-dashed p-6">
                    @csrf
                    <div class="min-w-64 flex-1">
                        <label for="test_email" class="label">Send a test email to</label>
                        <input id="test_email" type="email" name="test_email" value="{{ old('test_email', auth()->user()->email) }}" class="input @error('test_email') input-error @enderror">
                        @error('test_email') <p class="field-error">{{ $message }}</p> @enderror
                    </div>
                    <button class="btn-secondary" data-loading-text="Sending…"><x-icon name="mail" class="size-4" /> Send test</button>
                    <p class="w-full text-xs text-slate-500">Save your settings first. The test uses the saved values.</p>
                </form>
            @endif

            @if (($definition['test'] ?? null) === 'mpesa')
                <div class="card space-y-4 border-dashed p-6 text-sm text-slate-600">
                    <div class="flex flex-wrap items-center justify-between gap-4">
                        <div>
                            <p class="font-semibold text-slate-900">Test the Daraja connection</p>
                            <p class="mt-1">Save first. This signs in to Daraja with your consumer key and secret.</p>
                        </div>
                        <form method="POST" action="{{ route('admin.settings.test-mpesa') }}">
                            @csrf
                            <button class="btn-secondary" data-loading-text="Connecting…"><x-icon name="smartphone" class="size-4" /> Test M-Pesa</button>
                        </form>
                    </div>
                    <div class="rounded-xl bg-slate-50 p-4">
                        <p class="font-medium text-slate-800">Callback URL that Safaricom will call</p>
                        <p class="mt-1 break-all font-mono text-xs text-slate-600">{{ \App\Services\Mpesa::callbackUrl() }}</p>
                        <p class="mt-2 text-xs">It must be reachable over HTTPS from the internet. On XAMPP, run a tunnel (e.g. <code>ngrok http 8000</code>) and put its https:// address in “Public website address for callbacks”. If callbacks can’t reach you, the site also checks the payment status with Daraja after about 25 seconds.</p>
                    </div>
                    <details class="rounded-xl bg-slate-50 p-4">
                        <summary class="cursor-pointer font-medium text-slate-800">How to get Daraja credentials</summary>
                        <ol class="mt-3 list-decimal space-y-1.5 pl-5">
                            <li>Create an account at <strong>developer.safaricom.co.ke</strong> and create an app with <strong>M-Pesa Express</strong> enabled.</li>
                            <li>Copy the app’s <strong>Consumer Key</strong> and <strong>Consumer Secret</strong>.</li>
                            <li>For testing, use Sandbox with shortcode <strong>174379</strong> and the test passkey shown under M-Pesa Express → Simulate.</li>
                            <li>To go live, apply for <strong>Go Live</strong> on the portal with your Paybill or Till. Safaricom emails the live passkey. Then switch Environment to Live.</li>
                        </ol>
                    </details>
                </div>
            @endif

            @if (($definition['test'] ?? null) === 'mpesa')
                <div class="card space-y-4 border-dashed p-6 text-sm text-slate-600">
                    <div class="flex flex-wrap items-center justify-between gap-4">
                        <div>
                            <p class="font-semibold text-slate-900">Test the Pesapal connection (card & bank)</p>
                            <p class="mt-1">Save first. This signs in to Pesapal and registers the notification address.</p>
                        </div>
                        <form method="POST" action="{{ route('admin.settings.test-pesapal') }}">
                            @csrf
                            <button class="btn-secondary" data-loading-text="Connecting…"><x-icon name="credit-card" class="size-4" /> Test Pesapal</button>
                        </form>
                    </div>
                    <div class="rounded-xl bg-slate-50 p-4">
                        <p class="font-medium text-slate-800">Notification (IPN) address Pesapal will call</p>
                        <p class="mt-1 break-all font-mono text-xs text-slate-600">{{ \App\Services\Pesapal::ipnUrl() }}</p>
                        <p class="mt-2 text-xs">Registered with Pesapal automatically. It must be reachable over HTTPS. If it can’t be reached (e.g. on XAMPP), payments are still confirmed when the customer returns from Pesapal.</p>
                    </div>
                    <details class="rounded-xl bg-slate-50 p-4">
                        <summary class="cursor-pointer font-medium text-slate-800">How to get Pesapal keys</summary>
                        <ol class="mt-3 list-decimal space-y-1.5 pl-5">
                            <li>Open a business (merchant) account at <strong>pesapal.com</strong> and complete their verification.</li>
                            <li>Pesapal emails your <strong>Consumer Key</strong> and <strong>Consumer Secret</strong>. Paste them above and choose <strong>Live</strong>.</li>
                            <li>For testing, use Sandbox with Pesapal’s demo keys from <strong>developer.pesapal.com</strong>.</li>
                            <li>Turn on <strong>Offer card or bank (Pesapal)</strong> above, and in Settings → Donations.</li>
                        </ol>
                    </details>
                </div>
            @endif

            @if (($definition['test'] ?? null) === 'ai')
                <form method="POST" action="{{ route('admin.settings.test-ai') }}" class="card flex flex-wrap items-center justify-between gap-4 border-dashed p-6 text-sm text-slate-600">
                    @csrf
                    <div>
                        <p class="font-semibold text-slate-900">Test the AI connection</p>
                        <p class="mt-1">Save first. Sends a short test message (no patient data).</p>
                    </div>
                    <button class="btn-secondary" data-loading-text="Testing…"><x-icon name="sparkles" class="size-4" /> Test AI</button>
                </form>
            @endif

            @if (($definition['test'] ?? null) === 'zoom')
                <div class="card space-y-4 border-dashed p-6 text-sm text-slate-600">
                    <div class="flex flex-wrap items-center justify-between gap-4">
                        <div>
                            <p class="font-semibold text-slate-900">Test your Zoom connection</p>
                            <p class="mt-1">Save first. This signs in to Zoom, looks up the default host, and creates and deletes a test meeting.</p>
                        </div>
                        <form method="POST" action="{{ route('admin.settings.test-zoom') }}">
                            @csrf
                            <button class="btn-secondary" data-loading-text="Connecting…"><x-icon name="video" class="size-4" /> Test Zoom</button>
                        </form>
                    </div>
                    <details class="rounded-xl bg-slate-50 p-4">
                        <summary class="cursor-pointer font-medium text-slate-800">How to get your Zoom credentials</summary>
                        <ol class="mt-3 list-decimal space-y-1.5 pl-5">
                            <li>Sign in at <strong>marketplace.zoom.us</strong> with your Zoom account (a paid plan is recommended for meetings longer than 40 minutes).</li>
                            <li>Choose <strong>Develop → Build App → Server-to-Server OAuth</strong> and give it a name.</li>
                            <li>Copy the <strong>Account ID</strong>, <strong>Client ID</strong> and <strong>Client secret</strong> into the fields above.</li>
                            <li>Under <strong>Scopes</strong>, add: <code>meeting:write:meeting:admin</code>, <code>meeting:read:meeting:admin</code>, <code>meeting:update:meeting:admin</code>, <code>meeting:delete:meeting:admin</code> and <code>user:read:user:admin</code>.</li>
                            <li><strong>Activate</strong> the app, then enter the email of the Zoom user who should host meetings.</li>
                            <li>Set “How are video links created?” to <strong>Automatically with Zoom</strong>, save, then press Test Zoom.</li>
                        </ol>
                    </details>
                </div>
            @endif

            @if (($definition['test'] ?? null) === 'sms')
                <form method="POST" action="{{ route('admin.settings.test-sms') }}" class="card flex flex-wrap items-end gap-4 border-dashed p-6">
                    @csrf
                    <div class="min-w-64 flex-1">
                        <label for="test_phone" class="label">Send a test SMS to</label>
                        <input id="test_phone" type="tel" name="test_phone" value="{{ old('test_phone', auth()->user()->phone) }}" placeholder="07xx xxx xxx" class="input @error('test_phone') input-error @enderror">
                        @error('test_phone') <p class="field-error">{{ $message }}</p> @enderror
                    </div>
                    <button class="btn-secondary" data-loading-text="Sending…"><x-icon name="message-circle" class="size-4" /> Send test</button>
                    <p class="w-full text-xs text-slate-500">Save your settings first. Each test uses one SMS credit.</p>
                </form>
            @endif
        </div>
    </div>
@endsection
