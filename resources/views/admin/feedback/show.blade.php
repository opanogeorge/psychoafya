@extends('layouts.portal')

@section('title', \App\Models\Feedback::TYPES[$feedback->type].' '.$feedback->reference)
@section('subtitle', 'Received '.$feedback->created_at->format('l j F Y, g:i a').' ('.$feedback->created_at->diffForHumans().')')

@section('actions')
    <a href="{{ route('admin.feedback.index') }}" class="btn-secondary">← All feedback</a>
@endsection

@section('content')
    <div class="mx-auto grid max-w-6xl gap-6 lg:grid-cols-[1.4fr_1fr]">
        <div class="space-y-6">
            <section class="rounded-2xl border border-slate-200 bg-white p-6">
                <div class="flex flex-wrap items-center gap-2">
                    <span class="rounded-full px-2.5 py-0.5 text-xs font-medium ring-1 ring-inset {{ $feedback->type_classes }}">{{ \App\Models\Feedback::TYPES[$feedback->type] }}</span>
                    @if ($feedback->about)<span class="text-sm text-slate-500">About: {{ \App\Models\Feedback::ABOUT[$feedback->about] ?? $feedback->about }}</span>@endif
                </div>
                <p class="mt-4 whitespace-pre-line text-[15px] leading-relaxed text-slate-800">{{ $feedback->message }}</p>
            </section>

            <section class="rounded-2xl border border-slate-200 bg-white p-6">
                <h2 class="font-sans text-base font-semibold text-slate-900">From</h2>
                @if ($feedback->anonymous)
                    <p class="mt-2 text-sm text-slate-600">Sent anonymously – no contact details.</p>
                @else
                    <dl class="mt-3 grid gap-3 text-sm sm:grid-cols-3">
                        <div><dt class="text-slate-500">Name</dt><dd class="font-medium text-slate-900">{{ $feedback->name ?: '—' }}</dd></div>
                        <div><dt class="text-slate-500">Email</dt><dd class="font-medium text-slate-900">@if ($feedback->email)<a href="mailto:{{ $feedback->email }}" class="text-brand-700 hover:underline">{{ $feedback->email }}</a>@else — @endif</dd></div>
                        <div><dt class="text-slate-500">Phone</dt><dd class="font-medium text-slate-900">@if ($feedback->phone)<a href="tel:{{ $feedback->phone }}" class="text-brand-700 hover:underline">{{ $feedback->phone }}</a>@else — @endif</dd></div>
                    </dl>
                    <p class="mt-3 text-sm {{ $feedback->wants_reply ? 'font-medium text-amber-700' : 'text-slate-500' }}">{{ $feedback->wants_reply ? 'Would like a reply.' : 'Did not ask for a reply.' }}</p>
                @endif
            </section>

            @if ($feedback->response)
                <section class="rounded-2xl border border-emerald-200 bg-emerald-50/60 p-6">
                    <h2 class="font-sans text-base font-semibold text-emerald-900">Reply sent {{ $feedback->responded_at?->format('j M Y, g:i a') }}</h2>
                    <p class="mt-2 whitespace-pre-line text-sm text-emerald-900">{{ $feedback->response }}</p>
                </section>
            @endif
        </div>

        <aside>
            <form method="POST" action="{{ route('admin.feedback.update', $feedback) }}" class="space-y-5 rounded-2xl border border-slate-200 bg-white p-6">
                @csrf @method('PUT')
                <div>
                    <label class="label" for="fb-status">Status</label>
                    <select id="fb-status" name="status" class="input" @cannot('feedback.manage') disabled @endcannot>
                        @foreach (\App\Models\Feedback::STATUSES as $k => $v)<option value="{{ $k }}" @selected(old('status', $feedback->status === 'new' ? 'in_progress' : $feedback->status) === $k)>{{ $v }}</option>@endforeach
                    </select>
                    @if ($feedback->handler)<p class="mt-1.5 text-xs text-slate-500">Last handled by {{ $feedback->handler->name }}@if ($feedback->resolved_at) · resolved {{ $feedback->resolved_at->format('j M Y') }}@endif</p>@endif
                </div>
                <div>
                    <label class="label" for="fb-note">Internal note <span class="font-normal text-slate-400">(staff only)</span></label>
                    <textarea id="fb-note" name="internal_note" rows="4" class="input" placeholder="What was done, who followed up…">{{ old('internal_note', $feedback->internal_note) }}</textarea>
                </div>
                @if (! $feedback->anonymous && ($feedback->email || $feedback->phone))
                    <div>
                        <label class="label" for="fb-response">Reply to the person</label>
                        <textarea id="fb-response" name="response" rows="5" maxlength="2000" class="input" placeholder="Thank you for telling us…">{{ old('response') }}</textarea>
                        <label class="mt-2 flex items-center gap-2 text-sm text-slate-700">
                            <input type="checkbox" name="send_response" value="1" class="rounded border-slate-300 text-brand-600" @checked(old('send_response'))>
                            Send this reply by {{ collect([$feedback->email ? 'email' : null, $feedback->phone ? 'SMS' : null])->filter()->implode(' and ') }}
                        </label>
                    </div>
                @endif
                @can('feedback.manage')
                    <button class="btn-primary w-full">Save</button>
                @endcan
            </form>
        </aside>
    </div>
@endsection
