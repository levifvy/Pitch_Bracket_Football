@props(['game'])

@if ($game->isPlayed())
    {{ $game->goalsOf($game->team1_id) }}<span class="mx-1 opacity-60">:</span>{{ $game->goalsOf($game->team2_id) }}@if ($game->hasPenalties()) <span class="font-sans text-xs font-normal">({{ $game->penalties1 }}–{{ $game->penalties2 }} {{ __('pen.') }})</span>@endif
@else
    <span class="text-gray-500">{{ __('vs') }}</span>
@endif
