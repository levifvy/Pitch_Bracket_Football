{{-- Needs $tournament from Tournament::withProgress(). With $leaders it also says who is first in each championship --}}
<a href="{{ route('events.show', $tournament) }}" class="card card-link block h-full p-5">
    <span class="display block text-2xl text-heading break-words">{{ $tournament->name }}</span>
    <span class="mt-1 block text-sm text-gray-600">{{ trans_choice(':count championship|:count championships', $tournament->categories_count) }}, {{ trans_choice(':count team|:count teams', $tournament->teams_count) }}</span>
    <span class="mt-1 block text-sm text-gray-600">{{ __(':played of :total matches played', ['played' => $tournament->played_count, 'total' => $tournament->games_count]) }}</span>
    @foreach ($leaders ?? [] as $team)
        <span class="mt-3 flex items-center gap-3 border-t border-gray-100 pt-3">
            <x-crest :team="$team" />
            <span class="min-w-0"><span class="block text-xs text-gray-600">{{ $team->category->setRelation('tournament', $tournament)->shortName() }}</span><span class="block truncate font-semibold">{{ $team->name }}</span></span>
            <span class="display ml-auto text-2xl text-heading tabular-nums">{{ $team->points }}<span class="ml-1 font-sans text-xs font-normal text-gray-600">{{ __('pts') }}</span></span>
        </span>
    @endforeach
</a>
