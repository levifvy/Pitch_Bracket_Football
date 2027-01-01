{{-- Who played, once the match has finished. The figures come from the match log. Needs $game, $editable, $squads and $stats --}}
@php($shown = collect($squads)->map(fn ($squad) => $editable ? $squad : $squad->whereIn('id', $stats->keys())))
@if ($shown->flatten(1)->isNotEmpty())
    <form method="POST" action="{{ route('games.result.update', $game) }}" class="card mt-6 p-5 sm:p-6" data-result-form>
        @csrf
        @method('PUT')
        <h2 class="display text-2xl text-heading">{{ __('Players') }}</h2>
        @if ($editable)<p class="mt-1 text-sm text-gray-600">{{ __('Mark who played. The rating, from 1 to 10, is optional and counts for the player ranking.') }}</p>@endif
        <div class="mt-4 grid grid-cols-1 gap-6 lg:grid-cols-2">
            @foreach ([$game->team1, $game->team2] as $team)
                <div class="relative min-w-0 overflow-x-auto">
                    <table class="data-table">
                        <caption class="sr-only">{{ __('Players of :team', ['team' => $team->name]) }}</caption>
                        <thead>
                            <tr>
                                <th scope="col">{{ $team->name }}</th>
                                <th scope="col" class="num">{{ __('Goals') }}</th>
                                <th scope="col" class="num">{{ __('Fouls') }}</th>
                                <th scope="col" class="num">{{ __('Cards') }}</th>
                                <th scope="col" class="num">{{ __('Rating') }}</th>
                            </tr>
                        </thead>
                        <tbody>
                            @forelse ($shown[$team->id] as $player)
                                @php($stat = $stats->get($player->id))
                                <tr>
                                    <td>
                                        @if ($editable)
                                            <label class="flex items-center gap-2 font-medium sm:gap-2.5">
                                                <input type="checkbox" name="players[{{ $player->id }}][played]" value="1" class="size-5 rounded border-gray-300 text-brand-600 not-checked:bg-surface" @checked($errors->any() ? old("players.$player->id.played") : $stat)>
                                                {{ $player->full_name }}
                                            </label>
                                        @else
                                            <a href="{{ route('players.show', $player) }}" class="font-medium">{{ $player->full_name }}</a>
                                        @endif
                                    </td>
                                    <td class="num">{{ $stat?->goals ?? 0 }}</td>
                                    <td class="num">{{ $stat?->fouls_commited ?? 0 }}</td>
                                    <td class="num whitespace-nowrap"><x-cards :yellow="$stat?->yellow_cards ?? 0" :red="$stat?->red_cards ?? 0" /></td>
                                    <td class="num">
                                        @if ($editable)
                                            <input type="number" name="players[{{ $player->id }}][rating]" min="1" max="10" inputmode="numeric" class="input ml-auto !w-12 !px-0.5 text-center" aria-label="{{ __('Rating') }}, {{ $player->full_name }}" value="{{ old("players.$player->id.rating", $stat?->rating) }}">
                                        @else
                                            {{ $stat?->rating ?? '–' }}
                                        @endif
                                    </td>
                                </tr>
                            @empty
                                <tr><td colspan="5" class="text-gray-600">{{ __('No players to show.') }}</td></tr>
                            @endforelse
                        </tbody>
                    </table>
                </div>
            @endforeach
        </div>
        @if ($editable)
            <div class="mt-6 flex justify-end"><button type="submit" class="btn btn-primary max-sm:w-full">{{ __('Save players') }}</button></div>
        @endif
    </form>
@endif
