{{-- Needs $championship and, when there are several in the same form, $prefix, such as "championships.0." --}}
@php
$prefix ??= '';
$field = fn ($name) => $prefix === '' ? $name : preg_replace('/^(\w+)\.(\d+)\.$/', '$1[$2]', $prefix) . "[$name]";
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
    <div>
        <label for="{{ $id('teams') }}" class="label">Teams</label>
        <textarea id="{{ $id('teams') }}" name="{{ $field('teams') }}" rows="10" class="input" required aria-invalid="{{ $errors->has($prefix . 'teams') ? 'true' : 'false' }}">{{ old($prefix . 'teams', $championship['teams']) }}</textarea>
        @error($prefix . 'teams')
            <p class="mt-1.5 text-sm text-danger">{{ $message }}</p>
        @else
            <p class="mt-1.5 text-sm text-gray-500">One per line, from {{ App\Support\TournamentBuilder::MIN_TEAMS }} to {{ App\Support\TournamentBuilder::MAX_TEAMS }}. Their players are made up.</p>
        @enderror
    </div>
</div>
