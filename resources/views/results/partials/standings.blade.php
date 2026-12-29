{{-- Needs $teams with their record (Team::withRecord) and $first, the position of the first one --}}
<div class="card relative overflow-x-auto">
    <table class="data-table">
        <thead>
            <tr>
                <th scope="col" class="num w-12">#</th>
                <th scope="col">Team</th>
                <th scope="col" class="num"><abbr title="Games played" class="no-underline">P</abbr></th>
                <th scope="col" class="num max-md:hidden"><abbr title="Won" class="no-underline">W</abbr></th>
                <th scope="col" class="num max-md:hidden"><abbr title="Drawn" class="no-underline">D</abbr></th>
                <th scope="col" class="num max-md:hidden"><abbr title="Lost" class="no-underline">L</abbr></th>
                <th scope="col" class="num max-sm:hidden">Goals</th>
                <th scope="col" class="num max-md:hidden"><abbr title="Goals against" class="no-underline">Against</abbr></th>
                <th scope="col" class="num max-lg:hidden"><abbr title="Fouls committed" class="no-underline">Fouls</abbr></th>
                <th scope="col" class="num max-sm:hidden">Cards</th>
                <th scope="col" class="num">Score</th>
            </tr>
        </thead>
        <tbody>
            @foreach ($teams as $team)
                <tr>
                    <td class="num display text-xl text-accent">{{ $first + $loop->index }}</td>
                    <td>
                        <a href="{{ route('teams.show', $team) }}" class="flex items-center gap-3">
                            <x-crest :team="$team" class="max-sm:hidden" />
                            <span class="min-w-0">
                                <span class="block font-semibold text-gray-900">{{ $team->name }}</span>
                                <span class="block text-xs text-gray-600">{{ $team->category->name }}</span>
                                {{-- What the hidden columns say --}}
                                <span class="mt-0.5 block text-xs text-gray-600 md:hidden">{{ $team->wins }} W, {{ $team->draws }} D, {{ $team->losses }} L<span class="sm:hidden">, {{ $team->goals }} {{ Str::plural('goal', $team->goals) }}</span>, {{ $team->goals_against ?? '–' }} against</span>
                                <span class="mt-0.5 block text-xs text-gray-600 lg:hidden">{{ $team->fouls_commited }} {{ Str::plural('foul', $team->fouls_commited) }}<span class="ml-3 sm:hidden"><x-cards :yellow="$team->yellow_cards" :red="$team->red_cards" /></span></span>
                            </span>
                        </a>
                    </td>
                    <td class="num">{{ $team->played }}{{ $team->incomplete ? '*' : '' }}</td>
                    <td class="num max-md:hidden">{{ $team->wins }}</td>
                    <td class="num max-md:hidden">{{ $team->draws }}</td>
                    <td class="num max-md:hidden">{{ $team->losses }}</td>
                    <td class="num max-sm:hidden">{{ $team->goals }}</td>
                    <td class="num max-md:hidden">{{ $team->goals_against ?? '–' }}</td>
                    <td class="num max-lg:hidden">{{ $team->fouls_commited }}</td>
                    <td class="num whitespace-nowrap max-sm:hidden"><x-cards :yellow="$team->yellow_cards" :red="$team->red_cards" /></td>
                    <td class="num display text-2xl text-heading">{{ $team->score }}</td>
                </tr>
            @endforeach
        </tbody>
    </table>
</div>
@if ($teams->contains('incomplete', true))@include('results.partials.incomplete')@endif
