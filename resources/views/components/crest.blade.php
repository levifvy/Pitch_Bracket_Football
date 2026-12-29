@props(['team', 'size' => 'size-10 text-sm'])

{{-- The team's crest, or its initials on a colour that depends only on its name --}}
@if ($url = $team->imageUrl())
    <img src="{{ $url }}" alt="" loading="lazy" {{ $attributes->merge(['class' => "inline-block shrink-0 rounded-lg bg-white object-contain p-0.5 $size"]) }}>
@else
    @php
    $colors = ['from-brand-500 to-brand-800', 'from-pitch-600 to-teal-900', 'from-sky-600 to-indigo-900', 'from-rose-600 to-fuchsia-950', 'from-amber-700 to-red-900', 'from-slate-500 to-slate-800'];
    $color = $colors[crc32($team->name) % count($colors)];
    $initials = Str::of($team->name)->explode(' ')->filter()->take(2)->map(fn ($word) => Str::upper(Str::substr($word, 0, 1)))->implode('');
    @endphp
    <span {{ $attributes->merge(['class' => "display inline-flex shrink-0 items-center justify-center rounded-lg bg-linear-to-br text-white $size $color"]) }} aria-hidden="true">{{ $initials }}</span>
@endif
