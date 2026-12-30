{{-- Adds teams to a championship or takes them out. Needs $category and its $teams, from Category::table() --}}
@php($room = App\Support\TournamentBuilder::MAX_TEAMS - $teams->count())
<details class="card relative mt-4">
    <summary class="cursor-pointer px-5 py-4 font-semibold">Manage teams of {{ $names[$category->id] }}</summary>
    <div class="grid gap-6 border-t border-gray-100 p-5 lg:grid-cols-2">
        <form method="POST" action="{{ route('championships.teams.store', $category) }}" class="space-y-5" x-data="teamPicker({ exclude: @js($teams->modelKeys()), max: {{ $room }} })">
            @csrf
            @if ($room > 0)
                @include('events.partials.team-picker', ['id' => "add-teams-$category->id", 'name' => 'team_ids', 'label' => 'Add teams you already have'])
                <p class="text-sm text-gray-600">There is room for {{ $room }} more. Their matches are added to the calendar, and what has been played stays.</p>
                <button type="submit" class="btn btn-primary" :disabled="! chosen.length">Add teams</button>
            @else
                <p class="text-sm text-gray-600">This championship is full: it has {{ $teams->count() }} teams.</p>
            @endif
        </form>
        <ul class="divide-y divide-gray-100">
            @foreach ($teams->sortBy('name') as $team)
                <li class="flex items-center gap-3 py-1">
                    <span class="min-w-0 flex-1 truncate text-sm font-semibold">{{ $team->name }}</span>
                    @if ($team->played || $matches->contains(fn ($game) => in_array($team->id, [$game->team1_id, $game->team2_id], true) && ($game->isPlayed() || $game->started_at)))
                        <span class="py-2.5 text-xs text-gray-600">Has played</span>
                    @else
                        <x-delete-button :action="route('championships.teams.destroy', [$category, $team])" :message="App\Support\TournamentBuilder::removalWarning($category, $team, $team->only_here)" :label="'Remove ' . $team->name" icon />
                    @endif
                </li>
            @endforeach
        </ul>
    </div>
</details>
