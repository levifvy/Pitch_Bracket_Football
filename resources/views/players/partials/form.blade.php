@csrf
<x-image-field :label="__('Photo')" :model="$player" :hint="__('Optional. JPG, PNG or WebP. Only registered users can see it.')" round />
<div class="grid gap-5 sm:grid-cols-2">
    <x-field name="name" :label="__('First name')" :value="$player?->name" required autofocus />
    <x-field name="last_name" :label="__('Last name')" :value="$player?->last_name" required />
    <x-field name="age" :label="__('Age')" type="number" :min="App\Models\Player::MIN_AGE" :max="App\Models\Player::MAX_AGE" inputmode="numeric" :value="$player?->age" required />
    <x-field name="nif" label="NIF" :value="$player?->nif" maxlength="20" :hint="__('Only whoever manages the team can see it.')" required />
    <x-field name="position" :label="__('Position')" type="select" required>
        <option value="">{{ __('Choose a position') }}</option>
        @foreach (App\Models\Player::POSITIONS as $position)
            <option value="{{ $position }}" @selected(old('position', $player?->position) === $position)>{{ App\Models\Player::positionLabel($position) }}</option>
        @endforeach
    </x-field>
    <x-field name="team_id" :label="__('Team')" type="select" required :hint="$teams->isEmpty() ? __('You need to register a team first.') : __('Only the teams you manage are listed.')">
        <option value="">{{ __('Choose a team') }}</option>
        @foreach ($teams as $team)
            <option value="{{ $team->id }}" @selected(old('team_id', $player?->team_id) == $team->id)>{{ $team->name }} ({{ $team->category->name }})</option>
        @endforeach
    </x-field>
</div>
