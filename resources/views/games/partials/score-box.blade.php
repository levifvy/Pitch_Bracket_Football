{{-- What $team has done so far. Nothing can be written here: it follows the match log. Needs $game, $team and $tally --}}
@php($figures = $game->isPlayed() ? $game->results->firstWhere('team_id', $team->id) : (object) $tally['teams'][$team->id])
<section class="card min-w-0 p-5 sm:p-6" aria-label="{{ $team->name }}">
    <div class="flex items-center gap-3">
        <x-crest :team="$team" />
        <h2 class="display min-w-0 flex-1 text-2xl break-words text-heading">{{ $team->name }}</h2>
        <p class="display text-5xl leading-none text-heading tabular-nums"><span class="sr-only">{{ __('Goals') }}: </span>{{ $figures->goals }}</p>
    </div>
    <dl class="mt-4 grid grid-cols-3 border-t border-gray-100 pt-2">
        <x-stat :label="__('Fouls')" :value="$figures->fouls_commited" />
        <x-stat :label="__('Yellow cards')" :value="$figures->yellow_cards" booking="yellow" />
        <x-stat :label="__('Red cards')" :value="$figures->red_cards" booking="red" />
    </dl>
</section>
