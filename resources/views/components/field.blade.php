@props(['name', 'label', 'type' => 'text', 'value' => null, 'hint' => null])

{{-- Pass a slot of <option>s with type="select" --}}
@php
$invalid = $errors->has($name);
$shared = $attributes->merge([
    'id' => $name,
    'name' => $name,
    'class' => 'input',
    'aria-invalid' => $invalid ? 'true' : 'false',
    'aria-describedby' => $invalid ? "$name-error" : null,
]);
@endphp

<div>
    <label for="{{ $attributes->get('id', $name) }}" class="label">{{ $label }}</label>
    @if ($type === 'select')
        <select {{ $shared }}>{{ $slot }}</select>
    @elseif ($type === 'textarea')
        <textarea {{ $shared->merge(['rows' => 5]) }}>{{ old($name, $value) }}</textarea>
    @else
        <input type="{{ $type }}" value="{{ old($name, $value) }}" {{ $shared }}>
    @endif
    @if ($hint)
        <p class="mt-1.5 text-sm text-gray-500">{{ $hint }}</p>
    @endif
    @error($name)
        <p id="{{ $name }}-error" class="mt-1.5 text-sm text-red-700">{{ $message }}</p>
    @enderror
</div>
