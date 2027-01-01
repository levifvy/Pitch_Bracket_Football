<div class="grid gap-6 lg:grid-cols-[1fr_2fr]">
    <div class="flex items-center gap-5 hero-panel p-6 text-white">
        <x-crest :team="$result->team" size="size-16 text-2xl" class="ring-2 ring-white/20" />
        <div>
            <p class="display text-5xl leading-none tabular-nums">{{ $result->score }}</p>
            @if ($result->outcome())<p class="mt-2 font-semibold">{{ $result->outcome() }}</p>@endif
            <p class="mt-1 text-sm text-brand-200">{{ __('points in :category', ['category' => $result->category->name]) }}</p>
        </div>
    </div>
    <dl class="card grid grid-cols-2 sm:grid-cols-3">
        <x-stat :label="__('Goals')" :value="$result->goals" />
        <x-stat :label="__('Goals against')" :value="$result->goals_against ?? '–'" />
        <x-stat :label="__('Fouls committed')" :value="$result->fouls_commited" />
        <x-stat :label="__('Fouls received')" :value="$result->fouls_received" />
        <x-stat :label="__('Yellow cards')" :value="$result->yellow_cards" booking="yellow" />
        <x-stat :label="__('Red cards')" :value="$result->red_cards" booking="red" />
    </dl>
</div>
