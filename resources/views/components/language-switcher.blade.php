@props(['button' => 'btn-ghost'])
{{-- Each language is written in its own language, so it can be found by whoever reads it --}}
<div {{ $attributes->merge(['class' => 'relative']) }} x-data="{ menu: false }" @click.outside="menu = false" @keydown.escape="menu = false">
    <button type="button" class="btn {{ $button }}" @click="menu = !menu" :aria-expanded="menu" title="{{ __('Language') }}" aria-label="{{ __('Language') }}: {{ config('app.locales')[app()->getLocale()] }}">
        <x-icon name="globe" /><span class="uppercase">{{ Str::before(app()->getLocale(), '_') }}</span>
    </button>
    <form method="POST" action="{{ route('locale') }}" x-show="menu" x-cloak x-transition.opacity class="absolute right-0 z-50 mt-2 w-48 overflow-hidden rounded-xl border border-gray-200 bg-surface py-1 shadow-lg">
        @csrf
        @foreach (config('app.locales') as $locale => $name)
            <button type="submit" name="locale" value="{{ $locale }}" lang="{{ str_replace('_', '-', $locale) }}" class="menu-item" @if (app()->isLocale($locale)) aria-current="true" @endif>
                <span class="flex-1">{{ $name }}</span>
                @if (app()->isLocale($locale))
                    <x-icon name="check" class="size-4" />
                @endif
            </button>
        @endforeach
    </form>
</div>
