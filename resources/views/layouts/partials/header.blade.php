@php
$links = [
    ['Standings', 'results.index', 'results.*'],
    ['Teams', 'teams.index', 'teams.*'],
    ['Games', 'games.index', 'games.*'],
    ['News', 'news.index', 'news.*'],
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
];
$account = [
    ['Dashboard', 'dashboard'],
    ['Players', 'players.index'],
    ['Categories', 'categories.index'],
    ['Profile', 'profile.edit'],
];
@endphp

<a href="#content" class="sr-only focus:not-sr-only focus:absolute focus:z-50 focus:m-2 focus:rounded-lg focus:bg-white focus:px-4 focus:py-2">Skip to content</a>

<header class="sticky top-0 z-40 bg-brand-950 text-white" x-data="{ open: false }" @keydown.escape.window="open = false">
    <div class="shell flex h-16 items-center gap-6">
        <a href="{{ route('home') }}" class="flex shrink-0 items-center gap-2.5">
            <x-application-logo class="h-9 w-auto" />
            <span class="display text-xl leading-none sm:text-2xl">Manager Football Teams</span>
        </a>

        <nav class="hidden flex-1 items-center gap-0.5 xl:flex" aria-label="Main">
            @foreach ($links as [$label, $route, $pattern])
                <a href="{{ route($route) }}" class="nav-item" @if (request()->routeIs($pattern)) aria-current="page" @endif>{{ $label }}</a>
            @endforeach
        </nav>

        <div class="hidden items-center gap-2 xl:flex">
            @auth
                <div class="relative" x-data="{ menu: false }" @click.outside="menu = false" @keydown.escape="menu = false">
                    <button type="button" class="btn btn-accent" @click="menu = !menu" :aria-expanded="menu">
                        <x-icon name="plus" class="size-4" />Create
                    </button>
                    <div x-show="menu" x-cloak x-transition.opacity class="absolute right-0 mt-2 w-48 overflow-hidden rounded-xl border border-gray-200 bg-white py-1 shadow-lg">
                        @foreach ($create as [$label, $route])
                            <a href="{{ route($route) }}" class="menu-item">{{ $label }}</a>
                        @endforeach
                    </div>
                </div>
                <div class="relative" x-data="{ menu: false }" @click.outside="menu = false" @keydown.escape="menu = false">
                    <button type="button" class="btn btn-ghost" @click="menu = !menu" :aria-expanded="menu">
                        <span class="max-w-32 truncate">{{ Auth::user()->name }}</span><x-icon name="chevron-down" class="size-4" />
                    </button>
                    <div x-show="menu" x-cloak x-transition.opacity class="absolute right-0 mt-2 w-48 overflow-hidden rounded-xl border border-gray-200 bg-white py-1 shadow-lg">
                        @foreach ($account as [$label, $route])
                            <a href="{{ route($route) }}" class="menu-item">{{ $label }}</a>
                        @endforeach
                        <form method="POST" action="{{ route('logout') }}" class="mt-1 border-t border-gray-100 pt-1">
                            @csrf
                            <button type="submit" class="menu-item">Log out</button>
                        </form>
                    </div>
                </div>
            @else
                <a href="{{ route('login') }}" class="btn btn-ghost">Log in</a>
                <a href="{{ route('register') }}" class="btn btn-accent">Register</a>
            @endauth
        </div>

        <button type="button" class="-mr-2 ml-auto inline-flex size-11 items-center justify-center rounded-lg hover:bg-white/10 xl:hidden" @click="open = !open" :aria-expanded="open" aria-controls="mobile-menu" aria-label="Menu">
            <x-icon name="menu" class="size-6" x-show="!open" />
            <x-icon name="close" class="size-6" x-show="open" x-cloak />
        </button>
    </div>

    <div id="mobile-menu" x-show="open" x-cloak class="max-h-[calc(100dvh-4rem)] overflow-y-auto border-t border-white/10 xl:hidden">
        <div class="shell py-4">
            <nav class="grid grid-cols-2 gap-1" aria-label="Mobile">
                @foreach ($links as [$label, $route, $pattern])
                    <a href="{{ route($route) }}" class="nav-item py-3" @if (request()->routeIs($pattern)) aria-current="page" @endif>{{ $label }}</a>
                @endforeach
            </nav>
            <div class="mt-4 border-t border-white/10 pt-4">
                @auth
                    <p class="px-3 pb-2 text-sm text-brand-200">{{ Auth::user()->name }}</p>
                    <div class="grid grid-cols-2 gap-1">
                        @foreach ([...$account, ...$create] as [$label, $route])
                            <a href="{{ route($route) }}" class="nav-item py-3">{{ $label }}</a>
                        @endforeach
                    </div>
                    <form method="POST" action="{{ route('logout') }}" class="mt-3">
                        @csrf
                        <button type="submit" class="btn w-full border-white/25 text-white hover:bg-white/10">Log out</button>
                    </form>
                @else
                    <div class="grid grid-cols-2 gap-2">
                        <a href="{{ route('login') }}" class="btn border-white/25 text-white hover:bg-white/10">Log in</a>
                        <a href="{{ route('register') }}" class="btn btn-accent">Register</a>
                    </div>
                @endauth
            </div>
        </div>
    </div>
</header>
