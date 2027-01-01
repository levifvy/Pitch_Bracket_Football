<dl class="divide-y divide-gray-100">
    {{-- The same points that are used to work out the score --}}
    @php($values = App\Models\Result::POINTS)
    @foreach (['Win' => $values['match_results'], 'Goal' => $values['goals'], 'Draw' => 0, 'Foul committed' => $values['fouls_commited'], 'Yellow card' => $values['yellow_cards'], 'Red card' => $values['red_cards'], 'Loss' => -$values['match_results']] as $event => $value)
        @php($points = ($value > 0 ? '+' : ($value < 0 ? '−' : '')) . abs($value))
        <div class="flex items-center justify-between py-2.5">
            <dt class="flex items-center gap-2 text-gray-700">
                @if (str_ends_with($event, 'card'))<span @class(['booking', 'bg-red-600' => $event === 'Red card', 'bg-yellow-400' => $event === 'Yellow card'])></span>@endif
                {{ __($event) }}
            </dt>
            <dd @class(['display text-xl tabular-nums', 'text-success' => $points[0] === '+', 'text-danger' => str_starts_with($points, '−'), 'text-gray-600' => $points === '0'])>{{ $points }}</dd>
        </div>
    @endforeach
</dl>
