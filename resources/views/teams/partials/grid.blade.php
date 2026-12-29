{{-- Grid of team cards. Needs $teams with their category loaded --}}
<ul class="grid grid-cols-1 gap-4 sm:grid-cols-2 lg:grid-cols-3">
    @foreach ($teams as $team)
        <li>
            <a href="{{ route('teams.show', $team) }}" class="card flex h-full items-center gap-4 p-4 transition-shadow hover:shadow-md">
                <x-crest :name="$team->name" size="size-12 text-lg" />
                <span class="min-w-0 flex-1">
                    <span class="block truncate font-semibold">{{ $team->name }}</span>
                    <span class="block truncate text-sm text-gray-600">{{ $team->category->name }}</span>
                </span>
                <span class="text-right">
                    <span class="display block text-2xl leading-none text-heading tabular-nums">{{ $team->score }}</span>
                    <span class="text-xs text-gray-600">points</span>
                </span>
            </a>
        </li>
    @endforeach
</ul>
