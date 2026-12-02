{{-- Email activation status + actions for a doctor/patient. Expects $account (User) and $permission. --}}
<div class="card p-6">
    <h3 class="font-sans text-base font-semibold text-slate-900">Email activation</h3>
    @if ($account->email_verified_at)
        <p class="mt-2 flex items-center gap-2 text-sm text-brand-700"><x-icon name="check" class="size-4" /> Confirmed {{ $account->email_verified_at->format('j M Y') }}</p>
    @else
        <p class="mt-2 flex items-center gap-2 text-sm text-amber-700"><x-icon name="alert" class="size-4" /> Not confirmed yet</p>
        @if (! \App\Services\EmailVerification::required($account))
            <p class="mt-1 text-xs text-slate-500">Activation is switched off for this account type, so this doesn’t block them.</p>
        @endif
        @can($permission)
            <div class="mt-4 flex flex-wrap gap-2">
                <form method="POST" action="{{ route('admin.accounts.send-activation', $account) }}">
                    @csrf
                    <button class="btn-secondary btn-sm" data-loading-text="Sending…"><x-icon name="mail" class="size-4" /> Resend link</button>
                </form>
                <form method="POST" action="{{ route('admin.accounts.mark-verified', $account) }}" data-confirm="Mark {{ $account->name }}’s email as confirmed without them clicking the link?">
                    @csrf
                    <button class="btn-ghost btn-sm">Mark as confirmed</button>
                </form>
            </div>
        @endcan
    @endif
</div>
