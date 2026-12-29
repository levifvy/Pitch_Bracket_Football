{{-- Every figure of the standings for one $team, loaded with Team::withRecord, in the same order --}}
<dl class="card grid grid-cols-2 sm:grid-cols-3 lg:grid-cols-6">
    <x-stat label="Played" :value="$team->played . ($team->incomplete ? '*' : '')" />
    <x-stat label="Won" :value="$team->wins" />
    <x-stat label="Drawn" :value="$team->draws" />
    <x-stat label="Lost" :value="$team->losses" />
    <x-stat label="Goals" :value="$team->goals" />
    <x-stat label="Goals against" :value="$team->goals_against ?? '–'" />
    <x-stat label="Fouls committed" :value="$team->fouls_commited" />
    <x-stat label="Fouls received" :value="$team->fouls_received" />
    <x-stat label="Yellow cards" :value="$team->yellow_cards" booking="yellow" />
    <x-stat label="Red cards" :value="$team->red_cards" booking="red" />
    <x-stat label="Score" :value="$team->score" />
</dl>
@if ($team->incomplete)@include('results.partials.incomplete')@endif
