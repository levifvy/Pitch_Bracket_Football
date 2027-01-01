@props(['title', 'description' => null, 'back' => null, 'backLabel' => null])

<div class="mb-8">
    @if ($back)
        <a href="{{ $back }}" class="mb-3 inline-flex items-center gap-1.5 text-sm font-medium text-gray-600 hover:text-accent">
            <x-icon name="arrow-left" class="size-4" />{{ $backLabel ?? __('Back') }}
        </a>
    @endif
    <div class="flex flex-col gap-4 sm:flex-row sm:items-end sm:justify-between">
        <div class="min-w-0">
            <h1 class="display text-4xl text-heading break-words sm:text-5xl">{{ $title }}</h1>
            @if ($description)
                <p class="mt-2 max-w-2xl text-gray-600">{{ $description }}</p>
            @endif
        </div>
        @if ($slot->isNotEmpty())
            <div class="flex flex-wrap items-center gap-2">{{ $slot }}</div>
        @endif
    </div>
</div>
