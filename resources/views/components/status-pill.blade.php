@props(['appointment'])

<span {{ $attributes->merge(['class' => 'inline-flex rounded-full px-2.5 py-1 text-xs font-medium ring-1 ring-inset '.$appointment->status_classes]) }}>{{ $appointment->status_label }}</span>
