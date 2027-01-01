@section('title', $title)

<x-page-header :title="$event ? __(':name: results', ['name' => $event->name]) : __('Results')" :description="$description">
    <a href="{{ route('players.index') }}" class="btn btn-secondary">{{ __('Player list') }}</a>
    @if ($event)
        <a href="{{ route('events.show', $event) }}" class="btn btn-primary">{{ __('Go to the event') }}</a>
    @elseif (auth()->check())
        <a href="{{ route('games.index', ['status' => 'pending']) }}" class="btn btn-primary">{{ __('Games without result') }}</a>
    @endif
</x-page-header>

@if ($events->isNotEmpty())@include('results.partials.event-filter')@endif

<nav class="mb-6 flex gap-6 overflow-x-auto border-b border-gray-200" aria-label="{{ __('Results views') }}">
    @foreach (['results.index' => __('Overall'), 'results.categories' => $event ? __('By championship') : __('By category'), 'results.list' => __('By team'), 'results.players' => __('By player')] as $route => $label)
        <a href="{{ route($route, array_filter(['event' => $event?->id])) }}" class="tab" @if (request()->routeIs($route)) aria-current="page" @endif>{{ $label }}</a>
    @endforeach
</nav>
