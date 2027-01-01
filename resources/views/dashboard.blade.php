<x-app-layout :title="__('Dashboard')">
    <x-page-header :title="__('Dashboard')" :description="__('Welcome back, :name.', ['name' => Auth::user()->name])" />

    <dl class="card grid grid-cols-2 md:grid-cols-5">
        <x-stat :label="__('Teams')" :value="$teamsCount" />
        <x-stat :label="__('Players')" :value="$playersCount" />
        <x-stat :label="__('Games')" :value="$gamesCount" />
        <x-stat :label="__('Categories')" :value="$categoriesCount" />
        <x-stat :label="__('Users')" :value="$usersCount" />
    </dl>

    @if ($topPlayers->isNotEmpty())
        <div class="mt-12 mb-4 flex items-end justify-between gap-4">
            <h2 class="display text-3xl text-heading">{{ __('Best players') }}</h2>
            <a href="{{ route('results.players') }}" class="link text-sm">{{ __('Player ranking') }}</a>
        </div>
        <ol class="grid gap-4 sm:grid-cols-2 lg:grid-cols-5">
            @foreach ($topPlayers as $player)
                <li>
                    <a href="{{ route('players.show', $player) }}" class="card card-link flex h-full items-center gap-4 p-4 lg:flex-col lg:text-center">
                        <x-avatar :player="$player" size="size-14 text-xl lg:size-20 lg:text-2xl" />
                        <span class="min-w-0 flex-1">
                            <span class="block font-semibold">{{ $loop->iteration }}. {{ $player->full_name }}</span>
                            <span class="block text-sm text-gray-600">{{ $player->team->name }}</span>
                        </span>
                        <span class="display text-2xl text-heading tabular-nums">{{ $player->merit }}<span class="ml-1 font-sans text-xs font-normal text-gray-600">{{ __('merit') }}</span></span>
                    </a>
                </li>
            @endforeach
        </ol>
    @endif

    <h2 class="display mt-12 mb-4 text-3xl text-heading">{{ __('Manage your league') }}</h2>
    <ul class="card divide-y divide-gray-100">
        @foreach ([['Games', 'Schedule matches and save their results', 'games', 'New game'], ['Teams', 'Register teams and edit their details', 'teams', 'New team'], ['Players', 'Keep the squads up to date', 'players', 'New player'], ['Categories', 'Group teams that play each other', 'categories', 'New category'], ['Results', 'Check the standings or record a result', 'results', 'New result']] as [$label, $text, $section, $new])
            <li class="flex items-center gap-4 px-5 py-4">
                <a href="{{ route("$section.index") }}" class="min-w-0 flex-1">
                    <span class="block font-semibold">{{ __($label) }}</span>
                    <span class="block text-sm text-gray-600">{{ __($text) }}</span>
                </a>
                <a href="{{ route("$section.create") }}" class="btn btn-secondary" aria-label="{{ __($new) }}"><x-icon name="plus" class="size-4" />{{ __('New') }}</a>
            </li>
        @endforeach
    </ul>
</x-app-layout>
