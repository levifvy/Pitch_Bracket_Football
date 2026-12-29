@csrf
<div class="space-y-5" x-data="{ category: @js((string) old('category_id', $game?->category_id)), team1: @js((string) old('team1_id', $game?->team1_id)), team2: @js((string) old('team2_id', $game?->team2_id)) }">
    <x-field name="category_id" label="Category" type="select" required :hint="$categories->isEmpty() ? 'You need to create a category first.' : 'Only the categories you organise are listed.'" x-model="category" @change="team1 = ''; team2 = ''">
        <option value="" disabled>Choose a category</option>
        @foreach ($categories as $category)
            <option value="{{ $category->id }}" @selected(old('category_id', $game?->category_id) == $category->id)>{{ $category->name }}</option>
        @endforeach
    </x-field>
    <div class="grid gap-5 sm:grid-cols-2">
        @foreach (['team1' => ['Local team', 'team2'], 'team2' => ['Visiting team', 'team1']] as $side => [$label, $rival])
            <x-field :name="$side . '_id'" :label="$label" type="select" required x-model="{{ $side }}">
                <option value="" disabled>Choose a team</option>
                @foreach ($teams as $team)
                    <option value="{{ $team->id }}" @selected(old($side . '_id', $game?->{$side . '_id'}) == $team->id) :hidden="category !== '{{ $team->category_id }}'" :disabled="category !== '{{ $team->category_id }}' || {{ $rival }} === '{{ $team->id }}'">{{ $team->name }}</option>
                @endforeach
            </x-field>
        @endforeach
    </div>
    <x-field name="venue" label="Venue" :value="$game?->venue" maxlength="255" hint="Optional." />
    <x-field name="game_date" label="Date and time" type="datetime-local" :value="($game?->game_date ?? now())->format('Y-m-d\TH:i')" required />
</div>
