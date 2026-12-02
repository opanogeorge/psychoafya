@extends('layouts.portal')

@section('title', 'Messages')

@section('content')
    <div class="card overflow-hidden">
        <ul class="divide-y divide-slate-100">
            @forelse ($messages as $msg)
                <li>
                    <a href="{{ route('admin.messages.show', $msg) }}" class="flex items-start gap-4 px-6 py-4 hover:bg-slate-50">
                        <span @class(['mt-2 size-2 shrink-0 rounded-full', 'bg-brand-600' => ! $msg->read_at, 'bg-transparent' => $msg->read_at])></span>
                        <span class="min-w-0 flex-1">
                            <span class="flex items-center justify-between gap-4">
                                <span @class(['truncate text-slate-900', 'font-semibold' => ! $msg->read_at, 'font-medium' => $msg->read_at])>{{ $msg->name }}</span>
                                <span class="shrink-0 text-xs text-slate-500">{{ $msg->created_at->diffForHumans() }}</span>
                            </span>
                            <span class="block truncate text-sm text-slate-700">{{ $msg->subject ?: 'General enquiry' }}</span>
                            <span class="block truncate text-sm text-slate-500">{{ \Illuminate\Support\Str::limit($msg->message, 120) }}</span>
                        </span>
                    </a>
                </li>
            @empty
                <li class="px-6 py-14 text-center text-slate-500">No messages yet.</li>
            @endforelse
        </ul>
    </div>

    <div class="mt-5">{{ $messages->links() }}</div>
@endsection
