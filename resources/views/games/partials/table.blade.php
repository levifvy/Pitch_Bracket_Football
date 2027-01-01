{{-- Needs $games with teams, category and results. Set $actions to show the edit and delete buttons --}}
<div class="card relative overflow-x-auto">
    <table class="data-table">
        <thead>
            <tr>
                <th scope="col" class="max-md:hidden">{{ __('Date') }}</th>
                <th scope="col">{{ __('Match') }}</th>
                <th scope="col" class="text-center">{{ __('Score (match)') }}</th>
                <th scope="col" class="max-lg:hidden">{{ __('Venue') }}</th>
                <th scope="col" class="max-sm:hidden">{{ __('Status') }}</th>
                @if ($actions ?? false)<th scope="col"><span class="sr-only">{{ __('Actions') }}</span></th>@endif
            </tr>
        </thead>
        <tbody>
            @foreach ($games as $game)
                <tr>
                    <td class="whitespace-nowrap tabular-nums max-md:hidden">{{ $game->game_date->translatedFormat(__('j M Y, H:i')) }}</td>
                    <td>
                        <a href="{{ route('games.show', $game) }}" class="block">
                            <span class="block font-semibold text-gray-900">{{ __(':team1 vs :team2', ['team1' => $game->team1->name, 'team2' => $game->team2->name]) }}</span>
                            <span class="block text-xs text-gray-600">{{ $game->category->name }}<span class="md:hidden">, {{ $game->game_date->translatedFormat(__('j M Y, H:i')) }}</span></span>
                        </a>
                    </td>
                    <td class="display text-center text-xl whitespace-nowrap text-heading tabular-nums"><x-game-score :game="$game" /></td>
                    <td class="max-lg:hidden">{{ $game->venue }}</td>
                    <td class="max-sm:hidden"><x-game-status :game="$game" /></td>
                    @if ($actions ?? false)<td><div class="flex justify-end">@include('games.partials.actions')</div></td>@endif
                </tr>
            @endforeach
        </tbody>
    </table>
</div>
