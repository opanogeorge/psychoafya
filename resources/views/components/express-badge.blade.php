@props(['appointment' => null, 'size' => 'sm'])

@if (! $appointment || $appointment->is_express)
    <span {{ $attributes->merge(['class' => 'inline-flex items-center gap-1 rounded-full bg-gradient-to-r from-amber-400 to-amber-500 font-semibold text-amber-950 shadow-sm '.($size === 'lg' ? 'px-3 py-1 text-sm' : 'px-2 py-0.5 text-[11px]')]) }} title="Priority booking">
        <x-icon name="zap" class="{{ $size === 'lg' ? 'size-4' : 'size-3' }}" /> {{ config('psychoafia.express.name', 'Express') }}
    </span>
@endif
