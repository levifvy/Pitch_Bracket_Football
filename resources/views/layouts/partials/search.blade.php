<form action="{{ route('search') }}" method="GET" role="search" class="relative {{ $class }}">
    <label for="{{ $id }}" class="sr-only">{{ __('Search teams, players, games and more') }}</label>
    <x-icon name="search" class="pointer-events-none absolute top-2.5 left-3 text-brand-200" />
    <input type="search" id="{{ $id }}" name="q" maxlength="100" required placeholder="{{ __('Search') }}" value="{{ request()->routeIs('search') && is_string(request('q')) ? request('q') : '' }}"
           class="h-10 w-full rounded-lg border-white/20 bg-white/10 pl-10 text-base text-white placeholder:text-brand-200 focus:border-pitch-400 focus:ring-pitch-400 sm:text-sm">
</form>
