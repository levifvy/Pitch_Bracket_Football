@extends('layouts.plantilla')

@section('title', __('Teams'))

@section('content')
    <x-page-header :title="__('Teams')" :description="__('Every registered team, with its category and current score.')">
        @auth
            <a href="{{ route('teams.create') }}" class="btn btn-primary"><x-icon name="plus" class="size-4" />{{ __('New team') }}</a>
        @endauth
    </x-page-header>

    <x-filters :clear="request()->hasAny(['q', 'category']) ? route('teams.index') : null">
        <x-filter-select name="category" :label="__('Category')" :all="__('All categories')" :options="$categories->pluck('name', 'id')" />
        <x-filter-search :label="__('Team')" />
    </x-filters>

    @if ($teams->isEmpty())
        <x-empty-state :title="__('No teams to show')">{{ __('Register a team or change the filters.') }}</x-empty-state>
    @else
        @include('teams.partials.grid')
        <div class="mt-8">{{ $teams->links() }}</div>
    @endif
@endsection
