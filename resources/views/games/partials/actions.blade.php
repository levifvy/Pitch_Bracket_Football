@can('manage', $game)
    <a href="{{ route('games.edit', $game) }}" class="btn-icon" title="Edit" aria-label="Edit game"><x-icon name="pencil" /></a>
    <x-delete-button :action="route('games.destroy', $game)" message="{{ $game->team1->name }} vs {{ $game->team2->name }} and its result will be deleted." icon />
@endcan
