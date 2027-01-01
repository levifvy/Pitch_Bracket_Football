{{-- Needs $teams from Tournament::standings(). With $overall it also says the championship of each team --}}
@php
$overall ??= false;
$uneven = $overall && $teams->pluck('played')->unique()->count() > 1;
@endphp
<div class="card relative overflow-x-auto">
    <table class="data-table">
        <caption class="sr-only">{{ $caption }}</caption>
        <thead>
            <tr>
                <th scope="col" class="num w-12">#</th>
                <th scope="col">{{ __('Team') }}</th>
                @foreach ([['P', 'Games played', ''], ['W', 'Won', 'max-md:hidden'], ['D', 'Drawn', 'max-md:hidden'], ['L', 'Lost', 'max-md:hidden'], ['GF', 'Goals for', 'max-md:hidden'], ['GA', 'Goals against', 'max-md:hidden'], ['GD', 'Goal difference', 'max-sm:hidden'], ['Fouls', 'Fouls committed', 'max-lg:hidden'], ['Cards', 'Yellow and red cards', 'max-lg:hidden'], ...($uneven ? [['Avg', 'Points per game', 'max-sm:hidden']] : []), ['Pts', 'Points', '']] as [$label, $title, $class])
                    <th scope="col" class="num {{ $class }}"><abbr title="{{ __($title) }}" class="no-underline">{{ __($label) }}</abbr></th>
                @endforeach
            </tr>
        </thead>
        <tbody>
            @foreach ($teams as $team)
                <tr>
                    <td class="num display text-xl text-accent">{{ $loop->iteration }}</td>
                    <td>
                        <a href="{{ route('teams.show', $team) }}" class="flex items-center gap-3">
                            <x-crest :team="$team" class="max-sm:hidden" />
                            <span class="min-w-0">
                                <span class="block font-semibold text-gray-900">{{ $team->name }}</span>
                                @if ($overall)<span class="block text-xs text-gray-600">{{ $names[$team->category_id] }}</span>@endif
                                <span class="mt-0.5 block text-xs text-gray-600 md:hidden">{{ __(':wins W, :draws D, :losses L', ['wins' => $team->wins, 'draws' => $team->draws, 'losses' => $team->losses]) }}, {{ __('goals :for–:against', ['for' => $team->goals, 'against' => $team->goals_against ?? 0]) }}</span>
                                <span class="mt-0.5 block text-xs text-gray-600 lg:hidden">{{ trans_choice(':count foul|:count fouls', $team->fouls_commited) }}<span class="ml-3"><x-cards :yellow="$team->yellow_cards" :red="$team->red_cards" /></span></span>
                            </span>
                        </a>
                    </td>
                    <td class="num">{{ $team->played }}</td>
                    <td class="num max-md:hidden">{{ $team->wins }}</td>
                    <td class="num max-md:hidden">{{ $team->draws }}</td>
                    <td class="num max-md:hidden">{{ $team->losses }}</td>
                    <td class="num max-md:hidden">{{ $team->goals }}</td>
                    <td class="num max-md:hidden">{{ $team->goals_against ?? 0 }}</td>
                    <td class="num max-sm:hidden">{{ $team->difference > 0 ? '+' : '' }}{{ $team->difference }}</td>
                    <td class="num max-lg:hidden">{{ $team->fouls_commited }}</td>
                    <td class="num whitespace-nowrap max-lg:hidden"><x-cards :yellow="$team->yellow_cards" :red="$team->red_cards" /></td>
                    @if ($uneven)<td class="num max-sm:hidden">{{ number_format($team->average, 2) }}</td>@endif
                    <td class="num display text-2xl text-heading">{{ $team->points }}</td>
                </tr>
            @endforeach
        </tbody>
    </table>
</div>
@if ($uneven)<p class="mt-3 text-sm text-gray-600">{{ __('Not every team has played the same number of games, so this table is ordered by points per game.') }}</p>@endif
