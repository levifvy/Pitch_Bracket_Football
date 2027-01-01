{{-- Search box and chosen teams. Goes inside an x-data="teamPicker(...)". Needs $id, $name (of the field, without []) and $label --}}
<div class="relative" @click.outside="open = false" @keydown.escape="open = false">
    <label for="{{ $id }}" class="label">{{ $label }}</label>
    <input type="search" id="{{ $id }}" class="input" autocomplete="off" placeholder="{{ __('Search by name') }}" x-model="query" @focus="open = true" @input="open = true" @keydown.enter.prevent="matches[0] && add(matches[0])">
    <ul x-show="open" x-cloak class="absolute z-10 mt-1 max-h-72 w-full overflow-y-auto rounded-xl border border-gray-200 bg-surface py-1 shadow-lg">
        <template x-for="team in matches" :key="team.id">
            <li><button type="button" class="menu-item" @click="add(team)"><span class="min-w-0"><span class="block truncate font-semibold" x-text="team.name"></span><span class="block truncate text-xs text-gray-600" x-text="team.detail"></span></span></button></li>
        </template>
        <li x-show="! matches.length" class="px-4 py-2.5 text-sm text-gray-600">{{ __('No teams to show') }}</li>
    </ul>
    <ul x-show="chosen.length" x-cloak class="mt-2 flex flex-wrap gap-2">
        <template x-for="team in chosen" :key="team.id">
            <li class="badge gap-1 text-sm">
                <input type="hidden" name="{{ $name }}[]" :value="team.id">
                <span x-text="team.name"></span>
                <button type="button" class="inline-flex size-7 items-center justify-center rounded-lg hover:bg-black/5" @click="remove(team)" :aria-label="@js(__('Remove :name')).replace(':name', team.name)"><x-icon name="close" class="size-4" /></button>
            </li>
        </template>
    </ul>
</div>
