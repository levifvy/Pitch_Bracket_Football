{{-- Who wins a championship and why, or how to break the tie. Needs $title, an App\Support\Title, and $category --}}
@php
$criterion = fn ($key) => __(App\Support\Title::CRITERIA[$key]);
$bag = $errors->getBag("tiebreak$category->id");
$last = $matches->max('game_date');
// Points, difference and goals are in the table already
$notes = $title->table->sliding(2)->map->values()->filter(fn ($pair) => $pair->count() === 2 && $pair[0]->played && $pair[0]->points === $pair[1]->points && ! $title->contenders->contains('id', $pair[1]->id))
    ->map(fn ($pair) => [$pair[0], $pair[1], App\Support\Title::criterion(...$pair)])
    ->reject(fn ($note) => in_array($note[2], ['points', 'difference', 'goals'], true));
@endphp

@if ($title->champion)
    <div class="card mt-4 p-5">
        <p class="display text-2xl text-heading">{{ __('Champion: :team', ['team' => $title->champion->name]) }}</p>
        <p class="mt-1 text-sm text-gray-600">{{ __('Decided by: :criterion.', ['criterion' => $criterion($title->criterion)]) }}
            @if ($title->criterion === 'lots'){{ $category->lotsDrawer ? __('Drawn by :user on :date.', ['user' => $category->lotsDrawer->name, 'date' => $category->lots_at->translatedFormat(__('D j M Y, H:i'))]) : $category->lots_at->translatedFormat(__('D j M Y, H:i')) }}@endif</p>
    </div>
@elseif ($title->over && $title->contenders->count() > 1)
    <div class="card mt-4 p-5">
        <p class="display text-2xl text-heading">{{ __('Title undecided') }}</p>
        <p class="mt-1 text-sm text-gray-700">{{ __('Level on points, goals, matches between them and cards: :teams.', ['teams' => $title->contenders->pluck('name')->join(', ')]) }}</p>
        @if ($title->open->isNotEmpty())
            <p class="mt-3 text-sm font-semibold">{{ __('These matches decide it:') }}</p>
            <ul class="mt-1 text-sm">
                @foreach ($title->open as $game)
                    <li><a href="{{ route('games.show', $game) }}" class="link">{{ $title->table->firstWhere('id', $game->team1_id)->name }} – {{ $title->table->firstWhere('id', $game->team2_id)->name }}</a>, {{ $game->isPlayed() ? __('the penalties are missing') : $game->game_date->translatedFormat(__('D j M Y, H:i')) }}</li>
                @endforeach
            </ul>
        @endif
        @can('manage', $category)
            <div class="mt-5 flex flex-wrap items-end gap-x-8 gap-y-5">
                @if ($title->needsTiebreak())
                    <form method="POST" action="{{ route('championships.tiebreak', $category) }}" class="max-w-md space-y-3">
                        @csrf
                        <p class="text-sm text-gray-600">{{ __('The pairs are drawn at random. A tiebreak that ends in a draw goes to penalties.') }}</p>
                        <div>
                            <label for="tiebreak-date-{{ $category->id }}" class="label">{{ __('Date and time') }}</label>
                            <input type="datetime-local" id="tiebreak-date-{{ $category->id }}" name="game_date" value="{{ $bag->any() ? old('game_date') : $last->copy()->addDay()->format('Y-m-d\TH:i') }}" class="input" required aria-invalid="{{ $bag->any() ? 'true' : 'false' }}">
                            @foreach ($bag->all() as $error)<p class="mt-1.5 text-sm text-danger" role="alert">{{ $error }}</p>@endforeach
                        </div>
                        <label class="flex items-center gap-2 text-sm text-gray-700"><input type="checkbox" name="extra_time" value="1" class="size-5 rounded border-gray-300 text-brand-600 not-checked:bg-surface" @checked($bag->any() && old('extra_time'))>{{ __('Extra time before the penalties') }}</label>
                        <button type="submit" class="btn btn-primary max-sm:w-full">{{ __('Create tiebreak') }}</button>
                    </form>
                @endif
                <form method="POST" action="{{ route('championships.lots', $category) }}" data-confirm="{{ __('One of these teams will win the title at random: :teams. It can\'t be drawn again.', ['teams' => $title->contenders->pluck('name')->join(', ')]) }}" data-confirm-label="{{ __('Draw lots') }}">
                    @csrf
                    <p class="mb-3 text-sm text-gray-600">{{ __('Only if the tiebreak can\'t be played:') }}</p>
                    <button type="submit" class="btn btn-secondary max-sm:w-full">{{ __('Draw lots') }}</button>
                </form>
            </div>
        @endcan
    </div>
@endif
@if ($title->outdated->isNotEmpty())
    <p class="mt-3 text-sm text-danger" role="note">{{ __('The results have changed since the tiebreak was created, and some of its matches no longer count. Delete them if they aren\'t needed.') }}</p>
@endif
@if ($notes->isNotEmpty())
    <ul class="mt-3 space-y-1 text-sm text-gray-600">
        @foreach ($notes as [$first, $second, $key])
            <li>{{ $key ? __(':first is above :second. Decided by: :criterion.', ['first' => $first->name, 'second' => $second->name, 'criterion' => $criterion($key)]) : __(':first and :second are level on everything, so they are in alphabetical order.', ['first' => $first->name, 'second' => $second->name]) }}</li>
        @endforeach
    </ul>
@endif
