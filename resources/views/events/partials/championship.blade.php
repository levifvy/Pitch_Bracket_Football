{{-- Needs $championship, $teamOptions in the page (events.partials.team-options) and, when there are several in the same form, $prefix, such as "championships.0." --}}
@php
$prefix ??= '';
$field = fn ($name) => $prefix === '' ? $name : preg_replace('/^(\w+)\.(\w+)\.$/', '$1[$2]', $prefix) . "[$name]";
$fields = [
    ['players_per_team', 'Players per team', collect(App\Http\Controllers\TournamentController::SIZES)->mapWithKeys(fn ($size) => [$size => "$size players"])],
    ['legs', 'Format', [1 => 'One match against each team', 2 => 'Home and away']],
];
$id = fn ($name) => str_replace('.', '-', $prefix . $name);
@endphp

<div class="space-y-5">
    <div>
        <label for="{{ $id('name') }}" class="label">Championship</label>
        <input type="text" id="{{ $id('name') }}" name="{{ $field('name') }}" value="{{ old($prefix . 'name', $championship['name']) }}" class="input" maxlength="40" required aria-invalid="{{ $errors->has($prefix . 'name') ? 'true' : 'false' }}">
        @error($prefix . 'name')<p class="mt-1.5 text-sm text-danger">{{ $message }}</p>@enderror
    </div>
    @foreach ($fields as [$name, $label, $options])
        <div>
            <label for="{{ $id($name) }}" class="label">{{ $label }}</label>
            <select id="{{ $id($name) }}" name="{{ $field($name) }}" class="input" required>
                @foreach ($options as $value => $text)
                    <option value="{{ $value }}" @selected((int) old($prefix . $name, $championship[$name]) === $value)>{{ $text }}</option>
                @endforeach
            </select>
            @error($prefix . $name)<p class="mt-1.5 text-sm text-danger">{{ $message }}</p>@enderror
        </div>
    @endforeach
    <fieldset>
        <legend class="label">Ages of the made-up players</legend>
        <div class="grid grid-cols-2 gap-3">
            @foreach (['age_from' => 'From', 'age_to' => 'To'] as $name => $label)
                <label for="{{ $id($name) }}" class="flex items-center gap-2 text-sm">{{ $label }}
                    <input type="number" id="{{ $id($name) }}" name="{{ $field($name) }}" value="{{ old($prefix . $name, $championship[$name]) }}" min="{{ App\Models\Player::MIN_AGE }}" max="{{ App\Models\Player::MAX_AGE }}" inputmode="numeric" class="input min-w-0" aria-invalid="{{ $errors->has($prefix . $name) ? 'true' : 'false' }}">
                </label>
            @endforeach
        </div>
        @foreach (['age_from', 'age_to'] as $name)
            @error($prefix . $name)<p class="mt-1.5 text-sm text-danger">{{ $message }}</p>@enderror
        @endforeach
    </fieldset>
    <div class="space-y-5" x-data="teamPicker({ selected: @js(array_map(intval(...), (array) old($prefix . 'team_ids', []))), names: @js(old($prefix . 'teams', $championship['teams']) ?? ''), replace: @js(! session()->hasOldInput()) })">
        @include('events.partials.team-picker', ['id' => $id('team_ids'), 'name' => $field('team_ids'), 'label' => 'Teams you already have'])
        <div>
            <label for="{{ $id('teams') }}" class="label">New teams</label>
            <textarea id="{{ $id('teams') }}" name="{{ $field('teams') }}" rows="7" class="input" x-model="names" aria-invalid="{{ $errors->has($prefix . 'teams') ? 'true' : 'false' }}">{{ old($prefix . 'teams', $championship['teams']) }}</textarea>
            @foreach ([$prefix . 'teams', $prefix . 'team_ids', $prefix . 'team_ids.*'] as $key)
                @error($key)<p class="mt-1.5 text-sm text-danger">{{ $message }}</p>@enderror
            @endforeach
            <p class="mt-1.5 text-sm text-gray-500">One per line. Their players are made up.</p>
            <p class="mt-1.5 text-sm font-medium" :class="total < {{ App\Support\TournamentBuilder::MIN_TEAMS }} || total > {{ App\Support\TournamentBuilder::MAX_TEAMS }} ? 'text-danger' : 'text-success'"><span x-text="total"></span> teams in total, from {{ App\Support\TournamentBuilder::MIN_TEAMS }} to {{ App\Support\TournamentBuilder::MAX_TEAMS }}</p>
        </div>
    </div>
</div>
