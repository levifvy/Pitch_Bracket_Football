@csrf
<div class="space-y-5" x-data="{ category: @js((string) old('category_id', $game?->category_id)), team1: @js((string) old('team1_id', $game?->team1_id)), team2: @js((string) old('team2_id', $game?->team2_id)) }">
    <x-field name="category_id" :label="__('Category')" type="select" required :hint="$categories->isEmpty() ? __('All the categories have another organiser. Create your own to add games.') : __('The categories you organise and those without an organiser.')" x-model="category" @change="team1 = ''; team2 = ''">
        <option value="" disabled>{{ __('Choose a category') }}</option>
        @foreach ($categories as $category)
            <option value="{{ $category->id }}" @selected(old('category_id', $game?->category_id) == $category->id)>{{ $category->name }}</option>
        @endforeach
    </x-field>
    <p x-cloak x-show="category && (@js($teams->flatMap->categoryIds()->countBy()->all())[category] ?? 0) < 2" class="text-sm text-gray-600">
        {{ __('This category needs at least two teams.') }} <a href="{{ route('teams.create') }}" class="link">{{ __('Create a team') }}</a>
    </p>
    <div class="grid gap-5 sm:grid-cols-2">
        @foreach (['team1' => [__('Local team'), 'team2'], 'team2' => [__('Visiting team'), 'team1']] as $side => [$label, $rival])
            <x-field :name="$side . '_id'" :label="$label" type="select" required x-model="{{ $side }}">
                <option value="" disabled>{{ __('Choose a team') }}</option>
                @foreach ($teams as $team)
                    <option value="{{ $team->id }}" @selected(old($side . '_id', $game?->{$side . '_id'}) == $team->id) :hidden="!@js($team->categoryIds()).includes(category)" :disabled="!@js($team->categoryIds()).includes(category) || {{ $rival }} === '{{ $team->id }}'">{{ $team->name }}</option>
                @endforeach
            </x-field>
        @endforeach
    </div>
    <x-field name="venue" :label="__('Venue')" :value="$game?->venue" maxlength="255" :hint="__('Optional.')" />
    <x-field name="game_date" :label="__('Date and time')" type="datetime-local" :value="($game?->game_date ?? now())->format('Y-m-d\TH:i')" required />
</div>
