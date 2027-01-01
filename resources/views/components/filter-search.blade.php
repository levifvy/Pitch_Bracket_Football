@props(['label'])

<div class="relative w-full sm:w-72">
    <label for="filter-q" class="label">{{ $label }}</label>
    <x-icon name="search" class="pointer-events-none absolute bottom-3 left-3 text-gray-500" />
    <input type="search" id="filter-q" name="q" value="{{ request('q') }}" maxlength="100" class="input pl-10" placeholder="{{ __('Name') }}">
</div>
<button type="submit" class="btn btn-secondary min-h-11">{{ __('Search') }}</button>
