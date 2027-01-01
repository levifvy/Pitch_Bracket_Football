@php
$links = [
    ['Results', 'results.index', 'results.*'],
    ['Teams', 'teams.index', 'teams.*'],
    ['Players', 'players.index', 'players.*'],
    ['Games', 'games.index', 'games.*'],
    ['Events', 'events.index', 'events.*'],
];
$more = [
    ['Rules', 'rules', 'rules'],
    ['About', 'about', 'about'],
    ['Contact', 'contactUs.index', 'contactUs.*'],
];
$create = [
    ['New game', 'games.create'],
    ['New result', 'results.create'],
    ['New team', 'teams.create'],
    ['New player', 'players.create'],
    ['New category', 'categories.create'],
    ['New event', 'events.create'],
];
$account = [
    ['Dashboard', 'dashboard'],
    ['Categories', 'categories.index'],
    ['Profile', 'profile.edit'],
];
@endphp

<a href="#content" class="sr-only focus:not-sr-only focus:absolute focus:z-50 focus:m-2 focus:rounded-lg focus:bg-surface focus:px-4 focus:py-2">{{ __('Skip to content') }}</a>

<header class="sticky top-0 z-40 bg-brand-900 bg-night text-white shadow-md shadow-brand-950/20" x-data="{ open: false }" @keydown.escape.window="open = false">
    <div class="shell flex h-16 items-center gap-5">
        <a href="{{ route('home') }}" class="flex shrink-0 items-center gap-2.5">
            <x-application-logo class="h-9 w-auto" />
            <span class="display text-xl leading-none sm:text-2xl">{{ config('app.name') }}</span>
        </a>

        <nav class="hidden flex-1 items-center gap-0.5 xl:flex" aria-label="{{ __('Main') }}">
            @foreach ($links as [$label, $route, $pattern])
                <a href="{{ route($route) }}" class="nav-item" @if (request()->routeIs($pattern)) aria-current="page" @endif>{{ __($label) }}</a>
            @endforeach
        </nav>

        @include('layouts.partials.search', ['id' => 'search', 'class' => 'w-52 max-xl:hidden'])

        <div class="hidden items-center gap-1 xl:flex">
            <x-language-switcher />
            <x-theme-toggle />
            @auth
                <div class="relative" x-data="{ menu: false }" @click.outside="menu = false" @keydown.escape="menu = false">
                    <button type="button" class="btn btn-accent" @click="menu = !menu" :aria-expanded="menu">
                        <x-icon name="plus" class="size-4" />{{ __('Create') }}
                    </button>
                    <div x-show="menu" x-cloak x-transition.opacity class="absolute right-0 mt-2 w-48 overflow-hidden rounded-xl border border-gray-200 bg-surface py-1 shadow-lg">
                        @foreach ($create as [$label, $route])
                            <a href="{{ route($route) }}" class="menu-item">{{ __($label) }}</a>
                        @endforeach
                    </div>
                </div>
                <div class="relative" x-data="{ menu: false }" @click.outside="menu = false" @keydown.escape="menu = false">
                    <button type="button" class="btn btn-ghost" @click="menu = !menu" :aria-expanded="menu">
                        <span class="max-w-32 truncate">{{ Auth::user()->name }}</span><x-icon name="chevron-down" class="size-4" />
                    </button>
                    <div x-show="menu" x-cloak x-transition.opacity class="absolute right-0 mt-2 w-48 overflow-hidden rounded-xl border border-gray-200 bg-surface py-1 shadow-lg">
                        @foreach ($account as [$label, $route])
                            <a href="{{ route($route) }}" class="menu-item">{{ __($label) }}</a>
                        @endforeach
                        <form method="POST" action="{{ route('logout') }}" class="mt-1 border-t border-gray-100 pt-1">
                            @csrf
                            <button type="submit" class="menu-item">{{ __('Log out') }}</button>
                        </form>
                    </div>
                </div>
            @else
                <a href="{{ route('login') }}" class="btn btn-ghost">{{ __('Log in') }}</a>
                <a href="{{ route('register') }}" class="btn btn-accent">{{ __('Register') }}</a>
            @endauth
        </div>

        <x-theme-toggle class="ml-auto xl:hidden" />
        <button type="button" class="-mr-2 -ml-5 inline-flex size-11 items-center justify-center rounded-lg hover:bg-white/10 xl:hidden" @click="open = !open" :aria-expanded="open" aria-controls="mobile-menu" aria-label="{{ __('Menu') }}">
            <x-icon name="menu" class="size-6" x-show="!open" />
            <x-icon name="close" class="size-6" x-show="open" x-cloak />
        </button>
    </div>

    <div id="mobile-menu" x-show="open" x-cloak class="max-h-[calc(100dvh-4rem)] overflow-y-auto border-t border-white/10 xl:hidden">
        <div class="shell py-4">
            @include('layouts.partials.search', ['id' => 'search-mobile', 'class' => 'mb-4'])
            <nav class="grid grid-cols-2 gap-1" aria-label="{{ __('Mobile') }}">
                @foreach ([...$links, ...$more] as [$label, $route, $pattern])
                    <a href="{{ route($route) }}" class="nav-item py-3" @if (request()->routeIs($pattern)) aria-current="page" @endif>{{ __($label) }}</a>
                @endforeach
            </nav>
            <div class="mt-4 border-t border-white/10 pt-4">
                @auth
                    <p class="px-3 pb-2 text-sm text-brand-200">{{ Auth::user()->name }}</p>
                    <div class="grid grid-cols-2 gap-1">
                        @foreach ([...$account, ...$create] as [$label, $route])
                            <a href="{{ route($route) }}" class="nav-item py-3">{{ __($label) }}</a>
                        @endforeach
                    </div>
                    <form method="POST" action="{{ route('logout') }}" class="mt-3">
                        @csrf
                        <button type="submit" class="btn w-full border-white/25 text-white hover:bg-white/10">{{ __('Log out') }}</button>
                    </form>
                @else
                    <div class="grid grid-cols-2 gap-2">
                        <a href="{{ route('login') }}" class="btn border-white/25 text-white hover:bg-white/10">{{ __('Log in') }}</a>
                        <a href="{{ route('register') }}" class="btn btn-accent">{{ __('Register') }}</a>
                    </div>
                @endauth
            </div>
            <form method="POST" action="{{ route('locale') }}" class="mt-4 border-t border-white/10 pt-4">
                @csrf
                <p class="px-3 pb-2 text-sm text-brand-200">{{ __('Language') }}</p>
                <div class="grid grid-cols-2 gap-1">
                    @foreach (config('app.locales') as $locale => $name)
                        <button type="submit" name="locale" value="{{ $locale }}" lang="{{ str_replace('_', '-', $locale) }}" class="nav-item flex py-3" @if (app()->isLocale($locale)) aria-current="true" @endif>{{ $name }}</button>
                    @endforeach
                </div>
            </form>
        </div>
    </div>
</header>
