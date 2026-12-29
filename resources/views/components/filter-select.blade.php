@props(['name', 'label', 'options', 'all'])

<div class="w-full sm:w-56">
    <label for="filter-{{ $name }}" class="label">{{ $label }}</label>
    <select id="filter-{{ $name }}" name="{{ $name }}" class="input">
        <option value="">{{ $all }}</option>
        @foreach ($options as $value => $text)
            <option value="{{ $value }}" @selected((string) request($name) === (string) $value)>{{ $text }}</option>
        @endforeach
    </select>
</div>
