@props(['game'])

@if ($game->isPlayed())
    {{ $game->goalsOf($game->team1_id) }}<span class="mx-1 opacity-60">:</span>{{ $game->goalsOf($game->team2_id) }}
@else
    <span class="text-gray-500">{{ __('vs') }}</span>
@endif
