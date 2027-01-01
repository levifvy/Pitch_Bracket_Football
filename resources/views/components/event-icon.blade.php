@props(['type'])

<span {{ $attributes->merge(['class' => 'inline-flex size-5 shrink-0 items-center justify-center']) }} aria-hidden="true">
    @switch($type)
        @case('goal') @case('penalty_goal') <x-application-logo class="size-5" /> @break
        @case('own_goal') <x-application-logo class="size-5 opacity-60 grayscale" /> @break
        @case('penalty_missed') <x-icon name="close" class="text-gray-500" /> @break
        @case('injury') <x-icon name="plus" class="text-danger" /> @break
        @case('foul') <x-icon name="flag" class="text-accent" /> @break
        @default <span @class(['booking', 'bg-yellow-400' => $type === 'yellow_card', 'bg-red-600' => $type !== 'yellow_card'])></span>
    @endswitch
</span>
