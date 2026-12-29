@props(['name', 'size' => 'size-10 text-sm'])

{{-- Initials badge whose colour depends only on the team name --}}
@php
$colors = ['bg-brand-700', 'bg-pitch-700', 'bg-sky-800', 'bg-rose-800', 'bg-amber-800', 'bg-slate-700'];
$color = $colors[crc32($name) % count($colors)];
$initials = Str::of($name)->explode(' ')->filter()->take(2)->map(fn ($word) => Str::upper(Str::substr($word, 0, 1)))->implode('');
@endphp

<span {{ $attributes->merge(['class' => "display inline-flex shrink-0 items-center justify-center rounded-lg text-white $size $color"]) }} aria-hidden="true">{{ $initials }}</span>
