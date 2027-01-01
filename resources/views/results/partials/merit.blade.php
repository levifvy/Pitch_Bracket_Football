{{-- How the merit of a player is worked out, with the same points as PlayerStat --}}
@php
$points = App\Models\Result::POINTS;
$sign = fn ($value) => ($value > 0 ? '+' : '−') . abs($value);
$rows = [
    [__('Match won'), $sign(App\Models\PlayerStat::WIN)],
    [__('Match drawn'), $sign(App\Models\PlayerStat::DRAW)],
    [__('Goal'), $sign($points['goals'])],
    [__('Foul committed'), $sign($points['fouls_commited'])],
    [__('Yellow card'), $sign($points['yellow_cards'])],
    [__('Red card'), $sign($points['red_cards'])],
];
@endphp
<dl class="grid grid-cols-2 gap-x-8 sm:grid-cols-3">
    @foreach ($rows as [$event, $value])
        <div class="flex items-center justify-between border-b border-gray-100 py-2.5">
            <dt class="text-gray-700">{{ $event }}</dt>
            <dd @class(['display text-xl tabular-nums', 'text-success' => $value[0] === '+', 'text-danger' => $value[0] !== '+'])>{{ $value }}</dd>
        </div>
    @endforeach
</dl>
<p class="mt-3 text-sm text-gray-600">{{ __('Whoever saves the result may also rate each player from 1 to 10: every point above :average adds one, and every point below takes one away. This way defenders and goalkeepers can stand out too. Without a rating, nothing changes.', ['average' => App\Models\PlayerStat::AVERAGE_RATING]) }}</p>
