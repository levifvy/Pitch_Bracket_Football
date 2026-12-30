@csrf
<div class="grid gap-5 sm:grid-cols-2" x-data="{ category: @js((string) old('category_id', $result?->category_id)), team: @js((string) old('team_id', $result?->team_id)) }">
    <x-field name="category_id" label="Category" type="select" required :hint="$categories->isEmpty() ? 'You need to create a category first.' : 'Only the categories you organise are listed.'" x-model="category" @change="team = ''">
        <option value="" disabled>Choose a category</option>
        @foreach ($categories as $category)
            <option value="{{ $category->id }}" @selected(old('category_id', $result?->category_id) == $category->id)>{{ $category->name }}</option>
        @endforeach
    </x-field>
    <x-field name="team_id" label="Team" type="select" required x-model="team" hint="Only teams in the chosen category are listed.">
        <option value="" disabled>Choose a team</option>
        @foreach ($teams as $team)
            <option value="{{ $team->id }}" @selected(old('team_id', $result?->team_id) == $team->id) :hidden="!@js($team->categoryIds()).includes(category)" :disabled="!@js($team->categoryIds()).includes(category)">{{ $team->name }}</option>
        @endforeach
    </x-field>
</div>
<div class="grid grid-cols-2 gap-5 border-t border-gray-100 pt-5 sm:grid-cols-3">
    @foreach (['goals' => 'Goals', 'fouls_commited' => 'Fouls committed', 'fouls_received' => 'Fouls received', 'yellow_cards' => 'Yellow cards', 'red_cards' => 'Red cards'] as $field => $label)
        <x-field :name="$field" :label="$label" type="number" min="0" inputmode="numeric" :value="$result?->$field ?? 0" required />
    @endforeach
    @unless ($result?->carried_over)
        <x-field name="goals_against" label="Goals against" type="number" min="0" inputmode="numeric" :value="$result?->goals_against" hint="Decides who won." required />
    @endunless
</div>
