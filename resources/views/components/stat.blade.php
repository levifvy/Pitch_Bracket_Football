@props(['label', 'value', 'booking' => null])

<div class="px-4 py-4">
    <dt class="flex items-center gap-1.5 text-sm text-gray-600">
        @if ($booking)<span @class(['booking', 'bg-red-600' => $booking === 'red', 'bg-yellow-400' => $booking === 'yellow'])></span>@endif
        {{ $label }}
    </dt>
    <dd class="display mt-1 text-3xl text-brand-950 tabular-nums">{{ $value }}</dd>
</div>
