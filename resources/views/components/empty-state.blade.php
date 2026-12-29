@props(['title'])

<div class="card px-6 py-14 text-center">
    <p class="display text-2xl text-brand-950">{{ $title }}</p>
    @if ($slot->isNotEmpty())
        <div class="mt-3 text-gray-600">{{ $slot }}</div>
    @endif
</div>
