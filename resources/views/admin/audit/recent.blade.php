{{-- "Who accessed this record" – last entries for one patient or appointment. Params: $filter (query for the full trail), $where (closure on the query) --}}
@can('audit.view')
    @php $recentAccess = \App\Models\RecordAccessLog::query()->where($where)->latest('created_at')->latest('id')->limit(8)->get(); @endphp
    <section class="card overflow-hidden">
        <div class="flex items-center justify-between gap-3 border-b border-slate-100 px-5 py-4">
            <h3 class="flex items-center gap-2 font-sans text-sm font-semibold text-slate-900"><x-icon name="eye" class="size-4 text-slate-400" /> Who accessed this record</h3>
            <a href="{{ route('admin.audit.index', $filter) }}" class="text-xs font-medium text-brand-700 hover:underline">Full audit trail</a>
        </div>
        <ul class="divide-y divide-slate-100 text-sm">
            @forelse ($recentAccess as $l)
                <li class="flex flex-wrap items-center justify-between gap-x-3 gap-y-0.5 px-5 py-2.5">
                    <span><span class="font-medium text-slate-900">{{ $l->user_name ?? 'Deleted user' }}</span> <span class="text-slate-500">{{ strtolower($l->action_label) }} {{ strtolower($l->area) }}</span></span>
                    <span class="text-xs text-slate-500" title="{{ $l->created_at->format('l j F Y, g:i:s a') }}">{{ $l->created_at->format('D j M, g:i a') }}</span>
                </li>
            @empty
                <li class="px-5 py-6 text-center text-xs text-slate-500">No access recorded yet.</li>
            @endforelse
        </ul>
    </section>
@endcan
