@props(['player', 'size' => 'size-10 text-sm'])

{{-- The player's photo, or their initials --}}
@if ($url = $player->imageUrl())
    <img src="{{ $url }}" alt="" loading="lazy" {{ $attributes->merge(['class' => "shrink-0 rounded-full bg-tint object-cover $size"]) }}>
@else
    <span {{ $attributes->merge(['class' => "display inline-flex shrink-0 items-center justify-center rounded-full bg-linear-to-br from-brand-200 to-pitch-100 text-brand-900 $size"]) }} aria-hidden="true">{{ Str::upper(Str::substr($player->name, 0, 1) . Str::substr($player->last_name, 0, 1)) }}</span>
@endif
