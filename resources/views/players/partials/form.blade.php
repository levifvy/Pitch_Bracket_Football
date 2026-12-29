@csrf
@php
$positions = ['Goalkeeper_(GK)', 'Center-back_(CB)', 'Full-back_left_(LB)', 'Full-back_right_(RB)', 'Defensive midfielder_(CDM)', 'Central midfielder_(CM)', 'Attacking midfielder_(CAM)', 'Winger_left_(LW)', 'Winger_right_(RW)', 'Striker_(ST)', 'Striker_(CF)'];
@endphp
<div class="grid gap-5 sm:grid-cols-2">
    <x-field name="name" label="First name" :value="$player?->name" required autofocus />
    <x-field name="last_name" label="Last name" :value="$player?->last_name" required />
    <x-field name="age" label="Age" type="number" min="0" inputmode="numeric" :value="$player?->age" required />
    <x-field name="nif" label="NIF" :value="$player?->nif" required />
    <x-field name="position" label="Position" type="select" required>
        <option value="">Choose a position</option>
        @foreach ($positions as $position)
            <option value="{{ $position }}" @selected(old('position', $player?->position) === $position)>{{ str_replace('_', ' ', $position) }}</option>
        @endforeach
    </x-field>
    <x-field name="team_id" label="Team" type="select" required>
        <option value="">Choose a team</option>
        @foreach ($teams as $team)
            <option value="{{ $team->id }}" @selected(old('team_id', $player?->team_id) == $team->id)>{{ $team->name }} ({{ $team->category->name }})</option>
        @endforeach
    </x-field>
</div>
