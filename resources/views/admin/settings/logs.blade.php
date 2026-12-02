@extends('layouts.portal')

@section('title', 'Notification log')

@section('actions')
    <a href="{{ route('admin.settings.edit', 'notifications') }}" class="btn-secondary btn-sm">Notification settings</a>
@endsection

@section('content')
    <form method="GET" class="card mb-5 flex flex-wrap gap-3 p-4">
        <select name="channel" class="input w-auto">
            <option value="">Email &amp; SMS</option>
            <option value="email" @selected(request('channel') === 'email')>Email only</option>
            <option value="sms" @selected(request('channel') === 'sms')>SMS only</option>
        </select>
        <select name="status" class="input w-auto">
            <option value="">Any status</option>
            <option value="sent" @selected(request('status') === 'sent')>Sent</option>
            <option value="failed" @selected(request('status') === 'failed')>Failed</option>
            <option value="logged" @selected(request('status') === 'logged')>Logged (test mode)</option>
        </select>
        <button class="btn-primary">Filter</button>
    </form>

    <div class="card overflow-hidden">
        <div class="overflow-x-auto">
            <table class="min-w-full divide-y divide-slate-200 text-sm">
                <thead class="bg-slate-50 text-left text-xs font-semibold uppercase tracking-wider text-slate-500">
                    <tr>
                        <th class="px-5 py-3">When</th>
                        <th class="px-5 py-3">Channel</th>
                        <th class="px-5 py-3">To</th>
                        <th class="px-5 py-3">Message</th>
                        <th class="px-5 py-3">Status</th>
                    </tr>
                </thead>
                <tbody class="divide-y divide-slate-100 bg-white">
                    @forelse ($logs as $log)
                        <tr class="align-top">
                            <td class="whitespace-nowrap px-5 py-4 text-slate-600">{{ $log->created_at->format('j M, g:i a') }}</td>
                            <td class="px-5 py-4">
                                <span class="inline-flex items-center gap-1.5 text-slate-700"><x-icon :name="$log->channel === 'sms' ? 'message-circle' : 'mail'" class="size-4 text-slate-400" /> {{ strtoupper($log->channel) }}</span>
                                <p class="text-xs text-slate-400">{{ str_replace('_', ' ', $log->event) }}</p>
                            </td>
                            <td class="px-5 py-4 text-slate-700">
                                {{ $log->recipient }}
                                @if ($log->appointment)
                                    <a href="{{ route('admin.appointments.show', $log->appointment_id) }}" class="block font-mono text-xs text-brand-700 hover:underline">{{ $log->appointment->reference }}</a>
                                @endif
                            </td>
                            <td class="max-w-md px-5 py-4 text-slate-600">
                                @if ($log->subject) <p class="font-medium text-slate-800">{{ $log->subject }}</p> @endif
                                <p class="line-clamp-2">{{ $log->message }}</p>
                                @if ($log->error) <p class="mt-1 text-xs text-rose-600">{{ \Illuminate\Support\Str::limit($log->error, 200) }}</p> @endif
                            </td>
                            <td class="px-5 py-4">
                                <span @class([
                                    'inline-flex rounded-full px-2.5 py-1 text-xs font-medium ring-1 ring-inset',
                                    'bg-brand-50 text-brand-800 ring-brand-200' => $log->status === 'sent',
                                    'bg-rose-50 text-rose-700 ring-rose-200' => $log->status === 'failed',
                                    'bg-slate-100 text-slate-600 ring-slate-200' => $log->status === 'logged',
                                ])>{{ ucfirst($log->status) }}</span>
                            </td>
                        </tr>
                    @empty
                        <tr><td colspan="5" class="px-5 py-14 text-center text-slate-500">Nothing sent yet. Emails and SMS will appear here as they go out.</td></tr>
                    @endforelse
                </tbody>
            </table>
        </div>
    </div>

    <div class="mt-5">{{ $logs->links() }}</div>
@endsection
