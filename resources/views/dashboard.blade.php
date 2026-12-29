<x-app-layout title="Dashboard">
    <x-page-header title="Dashboard" :description="'Welcome back, ' . Auth::user()->name . '.'" />

    <dl class="card grid grid-cols-2 md:grid-cols-5">
        <x-stat label="Teams" :value="$teamsCount" />
        <x-stat label="Players" :value="$playersCount" />
        <x-stat label="Games" :value="$gamesCount" />
        <x-stat label="Categories" :value="$categoriesCount" />
        <x-stat label="Users" :value="$usersCount" />
    </dl>

    @if ($topPlayers->isNotEmpty())
        <div class="mt-12 mb-4 flex items-end justify-between gap-4">
            <h2 class="display text-3xl text-heading">Best players</h2>
            <a href="{{ route('results.players') }}" class="link text-sm">Player ranking</a>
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
                        <span class="display text-2xl text-heading tabular-nums">{{ $player->merit }}<span class="ml-1 font-sans text-xs font-normal text-gray-600">merit</span></span>
                    </a>
                </li>
            @endforeach
        </ol>
    @endif

    <h2 class="display mt-12 mb-4 text-3xl text-heading">Manage your league</h2>
    <ul class="card divide-y divide-gray-100">
        @foreach ([['Games', 'Schedule matches and save their results', 'games'], ['Teams', 'Register teams and edit their details', 'teams'], ['Players', 'Keep the squads up to date', 'players'], ['Categories', 'Group teams that play each other', 'categories'], ['Results', 'Check the standings or record a result', 'results']] as [$label, $text, $section])
            <li class="flex items-center gap-4 px-5 py-4">
                <a href="{{ route("$section.index") }}" class="min-w-0 flex-1">
                    <span class="block font-semibold">{{ $label }}</span>
                    <span class="block text-sm text-gray-600">{{ $text }}</span>
                </a>
                <a href="{{ route("$section.create") }}" class="btn btn-secondary" aria-label="New {{ Str::lower(Str::singular($label)) }}"><x-icon name="plus" class="size-4" />New</a>
            </li>
        @endforeach
    </ul>
</x-app-layout>
