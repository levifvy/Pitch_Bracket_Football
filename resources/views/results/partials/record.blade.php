{{-- Every figure of the standings for one $team, loaded with Team::withRecord, in the same order --}}
<dl class="card grid grid-cols-2 sm:grid-cols-3 lg:grid-cols-6">
    <x-stat :label="__('Played')" :value="$team->played . ($team->incomplete ? '*' : '')" />
    <x-stat :label="__('Won')" :value="$team->wins" />
    <x-stat :label="__('Drawn')" :value="$team->draws" />
    <x-stat :label="__('Lost')" :value="$team->losses" />
    <x-stat :label="__('Goals')" :value="$team->goals" />
    <x-stat :label="__('Goals against')" :value="$team->goals_against ?? '–'" />
    <x-stat :label="__('Fouls committed')" :value="$team->fouls_commited" />
    <x-stat :label="__('Fouls received')" :value="$team->fouls_received" />
    <x-stat :label="__('Yellow cards')" :value="$team->yellow_cards" booking="yellow" />
    <x-stat :label="__('Red cards')" :value="$team->red_cards" booking="red" />
    <x-stat :label="__('Score')" :value="$team->score" />
</dl>
@if ($team->incomplete)@include('results.partials.incomplete')@endif
