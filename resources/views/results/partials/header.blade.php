@section('title', $title)

<x-page-header :title="$event ? $event->name . ': results' : 'Results'" :description="$description">
    <a href="{{ route('players.index') }}" class="btn btn-secondary">Player list</a>
    @if ($event)
        <a href="{{ route('events.show', $event) }}" class="btn btn-primary">Go to the event</a>
    @elseif (auth()->check())
        <a href="{{ route('games.index', ['status' => 'pending']) }}" class="btn btn-primary">Games without result</a>
    @endif
</x-page-header>

@if ($events->isNotEmpty())@include('results.partials.event-filter')@endif

<nav class="mb-6 flex gap-6 overflow-x-auto border-b border-gray-200" aria-label="Results views">
    @foreach (['results.index' => 'Overall', 'results.categories' => $event ? 'By championship' : 'By category', 'results.list' => 'By team', 'results.players' => 'By player'] as $route => $label)
        <a href="{{ route($route, array_filter(['event' => $event?->id])) }}" class="tab" @if (request()->routeIs($route)) aria-current="page" @endif>{{ $label }}</a>
    @endforeach
</nav>
