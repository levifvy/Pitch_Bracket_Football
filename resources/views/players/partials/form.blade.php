@csrf
<x-image-field label="Photo" :model="$player" hint="Optional. JPG, PNG or WebP. Only registered users can see it." round />
<div class="grid gap-5 sm:grid-cols-2">
    <x-field name="name" label="First name" :value="$player?->name" required autofocus />
    <x-field name="last_name" label="Last name" :value="$player?->last_name" required />
    <x-field name="age" label="Age" type="number" :min="App\Models\Player::MIN_AGE" :max="App\Models\Player::MAX_AGE" inputmode="numeric" :value="$player?->age" required />
    <x-field name="nif" label="NIF" :value="$player?->nif" maxlength="20" hint="Only whoever manages the team can see it." required />
    <x-field name="position" label="Position" type="select" required>
        <option value="">Choose a position</option>
        @foreach (App\Models\Player::POSITIONS as $position)
            <option value="{{ $position }}" @selected(old('position', $player?->position) === $position)>{{ str_replace('_', ' ', $position) }}</option>
        @endforeach
    </x-field>
    <x-field name="team_id" label="Team" type="select" required :hint="$teams->isEmpty() ? 'You need to register a team first.' : 'Only the teams you manage are listed.'">
        <option value="">Choose a team</option>
        @foreach ($teams as $team)
            <option value="{{ $team->id }}" @selected(old('team_id', $player?->team_id) == $team->id)>{{ $team->name }} ({{ $team->category->name }})</option>
        @endforeach
    </x-field>
</div>
