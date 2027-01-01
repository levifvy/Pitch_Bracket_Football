{{-- Chooses the event whose results are shown. The other filters belong to each event, so they start again. Needs $event and $events --}}
@php([$own, $others] = $events->partition(fn ($option) => auth()->check() && $option->user_id === auth()->id()))
<x-filters class="card p-4">
    <div class="w-full sm:w-80">
        <label for="filter-event" class="label">{{ __('Show the results of') }}</label>
        <select id="filter-event" name="event" class="input">
            <option value="">{{ __('The league, without events') }}</option>
            @foreach ([[$own, __('My events')], [$others, $own->isEmpty() ? __('Events') : __('Other events')]] as [$group, $label])
                @if ($group->isNotEmpty())
                    <optgroup label="{{ $label }}">
                        @foreach ($group as $option)
                            <option value="{{ $option->id }}" @selected($event?->is($option))>{{ $option->name }}</option>
                        @endforeach
                    </optgroup>
                @endif
            @endforeach
        </select>
    </div>
</x-filters>
