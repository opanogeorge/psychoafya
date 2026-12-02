{{-- Payment status + staff actions for an appointment. Expects $appointment. --}}
@can('payments.view')
    @if ($appointment->amount_due !== null || $appointment->payments->isNotEmpty())
        <section class="card overflow-hidden">
            <div class="flex items-center justify-between gap-3 border-b border-slate-100 px-6 py-4">
                <h3 class="flex items-center gap-2 font-sans text-base font-semibold text-slate-900"><x-icon name="wallet" class="size-5 text-brand-600" /> Payment</h3>
                <span class="inline-flex rounded-full px-2.5 py-1 text-xs font-medium ring-1 ring-inset {{ $appointment->payment_classes }}">{{ $appointment->payment_label }}</span>
            </div>
            <div class="space-y-4 p-6 text-sm">
                <div class="flex items-baseline justify-between">
                    <span class="text-slate-500">Amount due</span>
                    <span class="text-lg font-semibold text-slate-900">{{ $appointment->amount_label ?? '—' }}</span>
                </div>

                @if ($appointment->payments->isNotEmpty())
                    <ul class="divide-y divide-slate-100 rounded-xl border border-slate-100">
                        @foreach ($appointment->payments as $p)
                            <li class="flex items-center justify-between gap-3 px-3 py-2.5">
                                <span>
                                    <span class="font-medium text-slate-800">{{ $p->method === 'mpesa' ? 'M-Pesa' : 'Cash' }} · {{ $p->amount_label }}</span>
                                    <span class="block text-xs text-slate-500">{{ $p->created_at->format('j M, g:i a') }}{{ $p->mpesa_receipt ? ' · '.$p->mpesa_receipt : '' }}{{ $p->status === 'failed' ? ' · '.\App\Services\Mpesa::explain($p->result_code, $p->result_desc) : '' }}</span>
                                </span>
                                <span class="text-xs font-semibold {{ ['paid' => 'text-emerald-700', 'pending' => 'text-amber-700', 'failed' => 'text-rose-600'][$p->status] ?? 'text-slate-400' }}">{{ ucfirst($p->status === 'cancelled' ? 'replaced' : $p->status) }}</span>
                            </li>
                        @endforeach
                    </ul>
                @endif

                @if (session('pay_link'))
                    <div class="rounded-xl bg-brand-50 p-3">
                        <p class="text-xs font-medium text-brand-900">Payment link (valid 3 days)</p>
                        <p class="mt-1 break-all font-mono text-[11px] text-brand-800">{{ session('pay_link') }}</p>
                        <button type="button" class="btn-ghost btn-sm mt-1 px-0" data-copy="{{ session('pay_link') }}">Copy link</button>
                    </div>
                @endif

                @can('payments.manage')
                    @if (! in_array($appointment->payment_status, ['paid', 'waived'], true) && (float) $appointment->amount_due > 0)
                        <details class="rounded-xl border border-slate-200 p-3" @if ($errors->has('amount') || $errors->has('mpesa_receipt')) open @endif>
                            <summary class="cursor-pointer font-medium text-slate-800">Record a payment received</summary>
                            <form method="POST" action="{{ route('admin.payments.record', $appointment) }}" class="mt-3 space-y-3">
                                @csrf
                                <div class="grid grid-cols-2 gap-2">
                                    <select name="method" class="input" aria-label="Method">
                                        <option value="cash">Cash</option>
                                        <option value="mpesa">M-Pesa (paid directly)</option>
                                    </select>
                                    <input name="amount" type="number" min="1" step="1" value="{{ old('amount', (int) $appointment->amount_due) }}" class="input" aria-label="Amount">
                                </div>
                                <input name="mpesa_receipt" value="{{ old('mpesa_receipt') }}" placeholder="M-Pesa receipt (if M-Pesa)" class="input @error('mpesa_receipt') input-error @enderror">
                                @error('mpesa_receipt') <p class="field-error">{{ $message }}</p> @enderror
                                <button class="btn-primary btn-sm w-full" data-loading-text="Saving…">Mark as paid</button>
                            </form>
                        </details>

                        @if (\App\Services\Mpesa::configured())
                            <form method="POST" action="{{ route('admin.payments.mpesa', $appointment) }}" class="flex gap-2">
                                @csrf
                                <input name="phone" value="{{ $appointment->phone }}" class="input" aria-label="Phone for M-Pesa prompt">
                                <button class="btn-secondary btn-sm shrink-0" data-loading-text="Sending…"><x-icon name="smartphone" class="size-4" /> Send prompt</button>
                            </form>
                        @endif

                        <div class="flex flex-wrap gap-2">
                            <form method="POST" action="{{ route('admin.payments.link', $appointment) }}">
                                @csrf
                                <button class="btn-ghost btn-sm">Get payment link</button>
                            </form>
                            <form method="POST" action="{{ route('admin.payments.adjust', $appointment) }}" data-confirm="Waive the charge for {{ $appointment->reference }}?">
                                @csrf
                                <input type="hidden" name="action" value="waive">
                                <button class="btn-ghost btn-sm text-rose-600 hover:bg-rose-50">Waive charge</button>
                            </form>
                        </div>
                    @endif
                @endcan
            </div>
        </section>
    @endif
@endcan
