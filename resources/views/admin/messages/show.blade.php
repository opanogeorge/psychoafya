@extends('layouts.portal')

@section('title', 'Message')

@section('actions')
    <a href="{{ route('admin.messages.index') }}" class="btn-secondary btn-sm">&larr; All messages</a>
@endsection

@section('content')
    <div class="card max-w-3xl p-7">
        <div class="flex flex-wrap items-start justify-between gap-4 border-b border-slate-100 pb-5">
            <div>
                <h2 class="text-2xl font-medium">{{ $msg->subject ?: 'General enquiry' }}</h2>
                <p class="mt-1 text-sm text-slate-500">From <strong class="text-slate-700">{{ $msg->name }}</strong> · {{ $msg->created_at->format('j M Y, g:i a') }}</p>
            </div>
            <div class="flex gap-2">
                <a href="mailto:{{ $msg->email }}?subject={{ rawurlencode('Re: '.($msg->subject ?: 'Your enquiry')) }}" class="btn-primary btn-sm"><x-icon name="mail" class="size-4" /> Reply</a>
                @if ($msg->phone)
                    <a href="tel:{{ $msg->phone }}" class="btn-secondary btn-sm"><x-icon name="phone" class="size-4" /> Call</a>
                @endif
            </div>
        </div>

        <dl class="mt-5 grid gap-4 text-sm sm:grid-cols-2">
            <div><dt class="text-slate-500">Email</dt><dd class="font-medium text-slate-900">{{ $msg->email }}</dd></div>
            <div><dt class="text-slate-500">Phone</dt><dd class="font-medium text-slate-900">{{ $msg->phone ?: '—' }}</dd></div>
        </dl>

        <div class="mt-6 whitespace-pre-line rounded-xl bg-slate-50 p-5 leading-relaxed text-slate-800">{{ $msg->message }}</div>

        @can('messages.delete')
        <form method="POST" action="{{ route('admin.messages.destroy', $msg) }}" data-confirm="Delete this message?" class="mt-6">
            @csrf @method('DELETE')
            <button class="btn-ghost btn-sm text-rose-600 hover:bg-rose-50"><x-icon name="trash" class="size-4" /> Delete message</button>
        </form>
        @endcan
    </div>
@endsection
