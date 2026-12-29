{{-- Searchable grid of team cards. Needs $teams with their category loaded --}}
<div x-data="{ query: '', matches(name) { return name.includes(this.query.trim().toLowerCase()) } }">
    <div class="relative mb-6 max-w-md">
        <label for="team-search" class="sr-only">Search teams</label>
        <x-icon name="search" class="pointer-events-none absolute top-3 left-3 size-5 text-gray-500" />
        <input type="search" id="team-search" x-model="query" class="input pl-10" placeholder="Search by team or category">
    </div>
    <ul class="grid gap-4 sm:grid-cols-2 lg:grid-cols-3">
        @foreach ($teams as $team)
            <li x-show="matches($el.dataset.name)" data-name="{{ Str::lower($team->name . ' ' . $team->category->name) }}">
                <a href="{{ route('teams.show', $team) }}" class="card flex h-full items-center gap-4 p-4 transition-shadow hover:shadow-md">
                    <x-crest :name="$team->name" size="size-12 text-lg" />
                    <span class="min-w-0 flex-1">
                        <span class="block truncate font-semibold">{{ $team->name }}</span>
                        <span class="block truncate text-sm text-gray-600">{{ $team->category->name }}</span>
                    </span>
                    <span class="text-right">
                        <span class="display block text-2xl leading-none text-brand-950 tabular-nums">{{ $team->score }}</span>
                        <span class="text-xs text-gray-600">points</span>
                    </span>
                </a>
            </li>
        @endforeach
    </ul>
    <p x-cloak x-show="query && ![...$root.querySelectorAll('li')].some(item => matches(item.dataset.name))" class="py-10 text-center text-gray-600">No teams match your search.</p>
</div>
