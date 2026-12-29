<dl class="divide-y divide-gray-100">
    @foreach ([['Win', '+10'], ['Goal', '+5'], ['Draw', '0'], ['Foul committed', '−2'], ['Yellow card', '−3'], ['Red card', '−4'], ['Loss', '−10']] as [$event, $points])
        <div class="flex items-center justify-between py-2.5">
            <dt class="flex items-center gap-2 text-gray-700">
                @if (str_ends_with($event, 'card'))<span @class(['booking', 'bg-red-600' => $event === 'Red card', 'bg-yellow-400' => $event === 'Yellow card'])></span>@endif
                {{ $event }}
            </dt>
            <dd @class(['display text-xl tabular-nums', 'text-pitch-700' => $points[0] === '+', 'text-red-700' => str_starts_with($points, '−'), 'text-gray-600' => $points === '0'])>{{ $points }}</dd>
        </div>
    @endforeach
</dl>
