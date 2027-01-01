{{-- Clinician licence: uploads awaiting verification, the verified licence, history, and upload on their behalf. --}}
@php
    $p = $doctor->doctorProfile;
    $lState = \App\Services\LicenseTracker::state($doctor);
    [$lLabel, $lClass] = \App\Services\LicenseTracker::pill($lState);
    $lDays = \App\Services\LicenseTracker::daysLeft($doctor);
    $licenses = $doctor->doctorLicenses;
    $cur = $p?->license_status === 'verified' ? $p->currentLicense : null;
    $waiting = $licenses->firstWhere('status', 'unverified');
    $canReview = auth()->user()->can('doctors.approve');
    $graceUntil = \App\Services\LicenseTracker::graceUntil($doctor);
    $needsLicence = in_array($lState, ['missing', 'rejected', 'expired', 'pending'], true);
@endphp
<section class="card mt-6 max-w-4xl p-6" id="licence">
    <div class="flex flex-wrap items-start justify-between gap-3">
        <div>
            <h2 class="flex items-center gap-2 font-sans text-base font-semibold text-slate-900"><x-icon name="shield-check" class="size-5 text-brand-600" /> Practising licence</h2>
            <p class="mt-1 text-sm text-slate-500">Every licence must be verified here. Without a verified, in-date licence the clinician can’t use the clinical panel and is hidden from booking – even if their account is approved.</p>
        </div>
        <span class="inline-flex rounded-full px-3 py-1 text-sm font-medium ring-1 ring-inset {{ $lClass }}">{{ $lLabel }}</span>
    </div>

    {{-- Two approvals at a glance --}}
    <div class="mt-5 grid gap-3 sm:grid-cols-2">
        <div @class(['flex items-center gap-3 rounded-xl border p-3 text-sm', 'border-emerald-200 bg-emerald-50' => $doctor->status === 'active', 'border-amber-200 bg-amber-50' => $doctor->status !== 'active'])>
            <span class="grid size-8 shrink-0 place-items-center rounded-full bg-white font-semibold">1</span>
            <span><span class="block font-medium">Account</span><span class="text-xs">{{ $doctor->status === 'active' ? 'Approved' : (\App\Models\User::STATUSES[$doctor->status] ?? $doctor->status) }}</span></span>
        </div>
        <div @class(['flex items-center gap-3 rounded-xl border p-3 text-sm', 'border-emerald-200 bg-emerald-50' => in_array($lState, ['valid', 'expiring'], true), 'border-amber-200 bg-amber-50' => ! in_array($lState, ['valid', 'expiring'], true)])>
            <span class="grid size-8 shrink-0 place-items-center rounded-full bg-white font-semibold">2</span>
            <span><span class="block font-medium">Licence</span><span class="text-xs">{{ in_array($lState, ['valid', 'expiring'], true) ? 'Verified – valid until '.$p->license_expires_on->format('j M Y') : $lLabel }}</span></span>
        </div>
    </div>

    {{-- Renewal allowance: keep working while renewing (ends automatically) --}}
    @if ($graceUntil)
        <div class="mt-5 rounded-2xl border-2 border-violet-200 bg-violet-50/60 p-5">
            <div class="flex flex-wrap items-start justify-between gap-3">
                <div>
                    <h3 class="flex items-center gap-2 font-medium text-violet-900"><x-icon name="clock" class="size-4" /> Allowed to work until {{ $graceUntil->format('l j F Y') }}</h3>
                    <p class="mt-1 text-sm text-violet-900/80">
                        {{ $needsLicence ? 'Their licence is '.strtolower($lLabel).', but they can see patients and be booked while they renew.' : 'Their licence is valid again – the allowance is no longer needed.' }}
                        From {{ $graceUntil->copy()->addDay()->format('j M Y') }} the usual automatic block applies again unless a renewed licence is verified.
                    </p>
                    <p class="mt-2 text-xs text-slate-500">Reason: {{ $p->license_grace_reason }} · given by {{ $p->graceGrantedBy?->name ?? '—' }} on {{ $p->license_grace_at?->format('j M Y, g:i a') }}</p>
                </div>
                @if ($canReview)
                    <form method="POST" action="{{ route('admin.doctors.license.grace.end', $doctor) }}" data-confirm="End the allowance now? If the licence is still not valid, they will be blocked immediately.">
                        @csrf @method('DELETE')
                        <button class="btn-secondary btn-sm">End now</button>
                    </form>
                @endif
            </div>
        </div>
    @elseif ($needsLicence && $canReview && $doctor->status === 'active')
        <details class="mt-5 rounded-2xl border border-violet-200 bg-violet-50/40 p-5" @if ($errors->has('grace_until') || $errors->has('grace_reason')) open @endif>
            <summary class="cursor-pointer font-medium text-violet-900">Allow to keep working while renewing</summary>
            <p class="mt-2 text-sm text-slate-600">The block is automatic. Use this when the clinician has applied for renewal and you’re satisfied they may keep practising. They’ll be able to see patients and be booked until the date you choose (at most {{ \App\Services\LicenseTracker::maxGraceDays() }} days), then the block returns by itself.</p>
            <form method="POST" action="{{ route('admin.doctors.license.grace', $doctor) }}" class="mt-4 grid gap-4 sm:grid-cols-[12rem_1fr_auto] sm:items-end">
                @csrf
                <div>
                    <label class="label" for="grace_until">Allow until</label>
                    <input id="grace_until" type="date" name="grace_until" min="{{ today()->toDateString() }}" max="{{ today()->addDays(\App\Services\LicenseTracker::maxGraceDays())->toDateString() }}" value="{{ old('grace_until', today()->addDays(14)->toDateString()) }}" required class="input @error('grace_until') input-error @enderror">
                </div>
                <div>
                    <label class="label" for="grace_reason">Reason</label>
                    <input id="grace_reason" name="grace_reason" maxlength="255" value="{{ old('grace_reason') }}" required placeholder="e.g. Renewal submitted to KMPDC, receipt seen" class="input @error('grace_reason') input-error @enderror">
                </div>
                <button class="btn-primary">Allow</button>
            </form>
            @error('grace_until') <p class="field-error">{{ $message }}</p> @enderror
            @error('grace_reason') <p class="field-error">{{ $message }}</p> @enderror
        </details>
    @endif

    {{-- Upload awaiting verification --}}
    @if ($waiting)
        @php $ai = $waiting->ai_reading; @endphp
        <div class="mt-5 rounded-2xl border-2 border-sky-200 bg-sky-50/50 p-5">
            <div class="flex flex-wrap items-center justify-between gap-2">
                <h3 class="font-medium text-sky-900">{{ $cur ? 'Renewed licence' : 'Licence' }} awaiting verification</h3>
                <span class="text-xs text-slate-500">Uploaded {{ $waiting->created_at->format('j M Y, g:i a') }} by {{ $waiting->submitter?->name ?? '—' }}</span>
            </div>
            <div class="mt-4 grid gap-4 lg:grid-cols-2">
                <div class="text-sm">
                    <dl class="grid grid-cols-2 gap-3">
                        <div><dt class="text-xs text-slate-500">Licence number</dt><dd class="font-medium">{{ $waiting->license_number ?: '—' }}</dd></div>
                        <div><dt class="text-xs text-slate-500">Activation date</dt><dd class="font-medium">{{ $waiting->issued_on->format('j M Y') }}</dd></div>
                        <div><dt class="text-xs text-slate-500">Expiry date</dt><dd class="font-medium">{{ $waiting->expires_on->format('j M Y') }}</dd></div>
                        <div><dt class="text-xs text-slate-500">Valid for</dt><dd class="font-medium">{{ max(0, (int) today()->diffInDays($waiting->expires_on, false)) }} days</dd></div>
                    </dl>
                    <a href="{{ route('admin.doctors.license.file', [$doctor, $waiting]) }}" target="_blank" class="btn-secondary btn-sm mt-4"><x-icon name="file-text" class="size-4" /> Open licence copy</a>
                </div>
                <div class="space-y-3">
                    @if ($ai)
                        @php
                            $mismatch = array_filter([
                                'Activation date' => ($ai['issued_on'] ?? null) && $ai['issued_on'] !== $waiting->issued_on->toDateString() ? $ai['issued_on'] : null,
                                'Expiry date' => ($ai['expires_on'] ?? null) && $ai['expires_on'] !== $waiting->expires_on->toDateString() ? $ai['expires_on'] : null,
                                'Number' => ($ai['license_number'] ?? null) && $waiting->license_number && mb_strtolower(preg_replace('/\W/', '', $ai['license_number'])) !== mb_strtolower(preg_replace('/\W/', '', $waiting->license_number)) ? $ai['license_number'] : null,
                            ]);
                        @endphp
                        <div @class(['rounded-xl border p-3 text-sm', 'border-amber-200 bg-amber-50' => $mismatch, 'border-emerald-200 bg-emerald-50' => ! $mismatch])>
                            <p class="font-medium {{ $mismatch ? 'text-amber-900' : 'text-emerald-900' }}"><x-icon name="sparkles" class="inline size-4" /> AI reading ({{ $ai['confidence'] ?? 'low' }} confidence)</p>
                            <p class="mt-1 text-xs text-slate-700">{{ $ai['holder_name'] ?? 'Name not read' }}{{ ! empty($ai['issuing_body']) ? ' · '.$ai['issuing_body'] : '' }}<br>No. {{ $ai['license_number'] ?? '—' }} · {{ ! empty($ai['issued_on']) ? \Illuminate\Support\Carbon::parse($ai['issued_on'])->format('j M Y') : '—' }} → {{ ! empty($ai['expires_on']) ? \Illuminate\Support\Carbon::parse($ai['expires_on'])->format('j M Y') : '—' }}</p>
                            <p class="mt-1 text-xs {{ $mismatch ? 'font-medium text-amber-900' : 'text-emerald-800' }}">{{ $mismatch ? 'Differs from what was entered: '.collect($mismatch)->map(fn ($v, $k) => $k.' ('.$v.')')->implode(', ').'. Check the copy carefully.' : 'Matches the details entered.' }}</p>
                            @if (! empty($ai['notes']))<p class="mt-1 text-xs text-slate-600">{{ $ai['notes'] }}</p>@endif
                        </div>
                    @else
                        <p class="rounded-xl bg-white p-3 text-xs text-slate-500">No AI reading – check the dates against the copy.</p>
                    @endif

                    @if ($canReview)
                        <form method="POST" action="{{ route('admin.doctors.license.review', [$doctor, $waiting]) }}" data-confirm="Verify this licence? {{ $doctor->display_name }} will be able to work until {{ $waiting->expires_on->format('j M Y') }}{{ $doctor->status === 'active' ? '' : ' once their account is also approved' }}.">
                            @csrf @method('PATCH')
                            <input type="hidden" name="status" value="verified">
                            <button class="btn-primary w-full"><x-icon name="check" class="size-4" /> Verify licence</button>
                        </form>
                        <form method="POST" action="{{ route('admin.doctors.license.review', [$doctor, $waiting]) }}" class="flex gap-2">
                            @csrf @method('PATCH')
                            <input type="hidden" name="status" value="rejected">
                            <input name="review_note" required maxlength="255" class="input py-2 text-sm" placeholder="Reason for rejecting (sent to the clinician)">
                            <button class="btn-secondary btn-sm text-rose-700">Reject</button>
                        </form>
                        @error('review_note') <p class="field-error">{{ $message }}</p> @enderror
                    @else
                        <p class="text-xs text-slate-500">You need the “Approve & suspend doctors” permission to verify licences.</p>
                    @endif
                </div>
            </div>
        </div>
    @endif

    {{-- Verified licence --}}
    @if ($cur)
        <div class="mt-5 rounded-2xl bg-slate-50 p-4 text-sm">
            <div class="flex flex-wrap items-center justify-between gap-2">
                <h3 class="font-medium text-slate-900">Verified licence {{ $waiting ? '(still in use until the renewal is verified)' : '' }}</h3>
                <a href="{{ route('admin.doctors.license.file', [$doctor, $cur]) }}" target="_blank" class="text-xs font-medium text-brand-700 hover:underline">Open copy</a>
            </div>
            <dl class="mt-3 grid grid-cols-2 gap-3 sm:grid-cols-4">
                <div><dt class="text-xs text-slate-500">Number</dt><dd class="font-medium">{{ $cur->license_number ?: '—' }}</dd></div>
                <div><dt class="text-xs text-slate-500">Activation</dt><dd class="font-medium">{{ $cur->issued_on->format('j M Y') }}</dd></div>
                <div><dt class="text-xs text-slate-500">Expiry</dt><dd @class(['font-medium', 'text-rose-700' => $lDays !== null && $lDays < 0])>{{ $cur->expires_on->format('j M Y') }}</dd></div>
                <div><dt class="text-xs text-slate-500">{{ $lDays < 0 ? 'Expired' : 'Days left' }}</dt><dd class="font-medium">{{ $lDays < 0 ? abs($lDays).' days ago' : $lDays }}</dd></div>
            </dl>
            <p class="mt-2 text-xs text-slate-500">Verified by {{ $cur->reviewer?->name ?? '—' }} on {{ $cur->reviewed_at?->format('j M Y') }}</p>
            @if ($canReview)
                <details class="mt-3">
                    <summary class="cursor-pointer text-xs font-medium text-rose-600">Revoke this licence…</summary>
                    <form method="POST" action="{{ route('admin.doctors.license.review', [$doctor, $cur]) }}" class="mt-2 flex gap-2" data-confirm="Revoke? {{ $doctor->display_name }} will be locked out until a new licence is verified.">
                        @csrf @method('PATCH')
                        <input type="hidden" name="status" value="rejected">
                        <input name="review_note" required maxlength="255" class="input py-2 text-sm" placeholder="Reason (e.g. suspended by the regulator)">
                        <button class="btn-secondary btn-sm text-rose-700">Revoke</button>
                    </form>
                </details>
            @endif
        </div>
    @elseif (! $waiting)
        <p class="mt-5 rounded-xl bg-slate-50 p-4 text-sm text-slate-600">{{ $licenses->isEmpty() ? 'No licence uploaded yet.' : 'No verified licence. The clinician has been asked to upload one.' }}</p>
    @endif

    {{-- History --}}
    @if ($licenses->isNotEmpty())
        <details class="mt-5">
            <summary class="cursor-pointer text-sm font-medium text-slate-700">Licence history ({{ $licenses->count() }})</summary>
            <table class="mt-2 w-full text-left text-sm">
                <thead class="text-xs text-slate-500"><tr><th class="py-1.5 pr-3 font-medium">Period</th><th class="py-1.5 pr-3 font-medium">Number</th><th class="py-1.5 pr-3 font-medium">Uploaded</th><th class="py-1.5 pr-3 font-medium">Status</th><th></th></tr></thead>
                <tbody class="divide-y divide-slate-100">
                    @foreach ($licenses as $l)
                        <tr>
                            <td class="py-2 pr-3">{{ $l->issued_on->format('j M Y') }} – {{ $l->expires_on->format('j M Y') }}</td>
                            <td class="py-2 pr-3">{{ $l->license_number ?: '—' }}</td>
                            <td class="py-2 pr-3 text-xs text-slate-500">{{ $l->created_at->format('j M Y') }} · {{ $l->submitter?->name ?? '—' }}</td>
                            <td class="py-2 pr-3">
                                <span class="inline-flex rounded-full px-2 py-0.5 text-[11px] font-medium ring-1 ring-inset {{ \App\Models\DoctorLicense::STATUSES[$l->status][1] }}">{{ \App\Models\DoctorLicense::STATUSES[$l->status][0] }}</span>
                                @if ($l->review_note)<span class="block text-[11px] text-slate-500">{{ $l->review_note }}</span>@endif
                            </td>
                            <td class="py-2 text-right"><a href="{{ route('admin.doctors.license.file', [$doctor, $l]) }}" target="_blank" class="text-xs font-medium text-brand-700 hover:underline">View</a></td>
                        </tr>
                    @endforeach
                </tbody>
            </table>
        </details>
    @endif

    @can('doctors.manage')
        <details class="mt-5 rounded-2xl border border-slate-200 p-4" @if ($errors->has('license_file') || $errors->has('license_expires_on') || $errors->has('license_issued_on')) open @endif>
            <summary class="cursor-pointer text-sm font-medium text-brand-700">Upload a licence for this clinician</summary>
            <form method="POST" action="{{ route('admin.doctors.license.store', $doctor) }}" enctype="multipart/form-data" class="mt-4 space-y-4">
                @csrf
                @include('partials.license-fields', ['numberValue' => $p?->registration_number])
                <p class="text-xs text-slate-500">A licence you upload yourself is recorded as verified by you.</p>
                <button class="btn-primary btn-sm" data-loading-text="Saving…">Save &amp; verify licence</button>
            </form>
        </details>
    @endcan
</section>
