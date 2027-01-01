@can('manage', $game)
    <a href="{{ route('games.edit', $game) }}" class="btn-icon" title="{{ __('Edit') }}" aria-label="{{ __('Edit game') }}"><x-icon name="pencil" /></a>
    <x-delete-button :action="route('games.destroy', $game)" :message="__(':team1 vs :team2 and its result will be deleted.', ['team1' => $game->team1->name, 'team2' => $game->team2->name])" icon />
@endcan
