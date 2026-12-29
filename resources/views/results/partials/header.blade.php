@section('title', $title)

<x-page-header title="Results" :description="$description">
    <a href="{{ route('players.index') }}" class="btn btn-secondary">Player list</a>
    @auth
        <a href="{{ route('games.index', ['status' => 'pending']) }}" class="btn btn-primary">Games without result</a>
    @endauth
</x-page-header>

<nav class="mb-6 flex gap-6 overflow-x-auto border-b border-gray-200" aria-label="Results views">
    @foreach (['results.index' => 'Overall', 'results.categories' => 'By category', 'results.list' => 'By team', 'results.players' => 'By player'] as $route => $label)
        <a href="{{ route($route) }}" class="tab" @if (request()->routeIs($route)) aria-current="page" @endif>{{ $label }}</a>
    @endforeach
</nav>
