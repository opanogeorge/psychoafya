@extends('layouts.portal')

@section('title', 'Suggestions & complaints')
@section('subtitle', 'Sent from the website')

@section('actions')
    <a href="{{ route('feedback.create') }}" target="_blank" class="btn-secondary"><x-icon name="external" class="size-4" /> View the form</a>
@endsection

@section('content')
    <div class="mx-auto max-w-[96rem] space-y-6">
        <div class="grid gap-5 sm:grid-cols-3">
            @foreach ([['bell', 'New', $counts['new'], 'bg-brand-50 text-brand-700', ['status' => 'new']], ['alert-triangle', 'Open complaints', $counts['complaints_open'], 'bg-rose-50 text-rose-600', ['type' => 'complaint']], ['calendar', 'This month', $counts['month'], 'bg-sky-50 text-sky-600', ['status' => 'all']]] as [$icon, $label, $value, $tone, $q])
                <a href="{{ route('admin.feedback.index', $q) }}" class="rounded-2xl border border-slate-200 bg-white p-6 transition hover:shadow-md">
                    <div class="flex items-center gap-3">
                        <span class="grid size-11 place-items-center rounded-xl {{ $tone }}"><x-icon :name="$icon" class="size-[22px]" /></span>
                        <span class="font-medium text-slate-700">{{ $label }}</span>
                    </div>
                    <p class="mt-4 text-3xl font-bold tracking-tight text-slate-900">{{ number_format($value) }}</p>
                </a>
            @endforeach
        </div>

        <form method="GET" class="flex flex-wrap items-end gap-3 rounded-2xl border border-slate-200 bg-white p-4">
            <div class="min-w-56 flex-1">
                <label class="label" for="f-q">Search</label>
                <input id="f-q" name="q" value="{{ request('q') }}" placeholder="Words, reference, name, email or phone" class="input">
            </div>
            <div>
                <label class="label" for="f-type">Type</label>
                <select id="f-type" name="type" class="input">
                    <option value="">All types</option>
                    @foreach (\App\Models\Feedback::TYPES as $k => $v)<option value="{{ $k }}" @selected(request('type') === $k)>{{ $v }}</option>@endforeach
                </select>
            </div>
            <div>
                <label class="label" for="f-status">Status</label>
                <select id="f-status" name="status" class="input">
                    <option value="open" @selected(request('status', 'open') === 'open')>Not resolved</option>
                    @foreach (\App\Models\Feedback::STATUSES as $k => $v)<option value="{{ $k }}" @selected(request('status') === $k)>{{ $v }}</option>@endforeach
                    <option value="all" @selected(request('status') === 'all')>All</option>
                </select>
            </div>
            <button class="btn-primary">Filter</button>
        </form>

        <section class="overflow-hidden rounded-2xl border border-slate-200 bg-white">
            <ul class="divide-y divide-slate-100">
                @forelse ($items as $f)
                    <li>
                        <a href="{{ route('admin.feedback.show', $f) }}" class="flex flex-wrap items-start gap-4 px-6 py-4 hover:bg-slate-50">
                            <span class="w-28 shrink-0 text-sm text-slate-500">{{ $f->created_at->format('j M Y') }}<span class="block text-xs text-slate-400">{{ $f->created_at->format('g:i a') }}</span></span>
                            <span class="min-w-0 flex-1">
                                <span class="flex flex-wrap items-center gap-2">
                                    <span class="rounded-full px-2.5 py-0.5 text-xs font-medium ring-1 ring-inset {{ $f->type_classes }}">{{ \App\Models\Feedback::TYPES[$f->type] }}</span>
                                    @if ($f->about)<span class="text-xs text-slate-500">{{ \App\Models\Feedback::ABOUT[$f->about] ?? $f->about }}</span>@endif
                                    <span class="font-mono text-xs text-slate-400">{{ $f->reference }}</span>
                                </span>
                                <span class="mt-1.5 line-clamp-2 block text-slate-800">{{ $f->message }}</span>
                                <span class="mt-1 block text-xs text-slate-500">{{ $f->from_label }}@if ($f->wants_reply) · wants a reply @endif</span>
                            </span>
                            <span class="shrink-0 rounded-full px-2.5 py-1 text-xs font-medium ring-1 ring-inset {{ $f->status_classes }}">{{ \App\Models\Feedback::STATUSES[$f->status] }}</span>
                        </a>
                    </li>
                @empty
                    <li class="px-6 py-14 text-center text-sm text-slate-500">Nothing here.</li>
                @endforelse
            </ul>
            @if ($items->hasPages())<div class="border-t border-slate-100 px-6 py-4">{{ $items->links() }}</div>@endif
        </section>
    </div>
@endsection
