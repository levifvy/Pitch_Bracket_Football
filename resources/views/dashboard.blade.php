<x-app-layout title="Dashboard">
    <x-page-header title="Dashboard" :description="'Welcome back, ' . Auth::user()->name . '.'" />

    <dl class="card grid grid-cols-2 md:grid-cols-5">
        <x-stat label="Teams" :value="$teamsCount" />
        <x-stat label="Players" :value="$playersCount" />
        <x-stat label="Games" :value="$gamesCount" />
        <x-stat label="Categories" :value="$categoriesCount" />
        <x-stat label="Users" :value="$usersCount" />
    </dl>

    <h2 class="display mt-12 mb-4 text-3xl text-brand-950">Manage your league</h2>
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
