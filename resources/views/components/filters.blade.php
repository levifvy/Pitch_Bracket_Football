@props(['clear' => null])

{{-- GET form for filtering a list. Selects apply as soon as they change --}}
<form method="GET" {{ $attributes->merge(['class' => 'mb-6 flex flex-wrap items-end gap-3']) }} onchange="if (event.target.matches('select')) this.requestSubmit()">
    {{ $slot }}
    <noscript><button type="submit" class="btn btn-secondary">{{ __('Apply') }}</button></noscript>
    @if ($clear)
        <a href="{{ $clear }}" class="btn btn-secondary">{{ __('Clear') }}</a>
    @endif
</form>
