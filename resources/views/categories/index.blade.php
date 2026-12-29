@extends('layouts.plantilla')

@section('title', 'Categories')

@section('content')
    <x-page-header title="Categories" description="Teams only play against others in their category.">
        <a href="{{ route('categories.create') }}" class="btn btn-primary"><x-icon name="plus" class="size-4" />New category</a>
    </x-page-header>

    @if ($categories->isEmpty())
        <x-empty-state title="No categories yet">Create one before registering teams.</x-empty-state>
    @else
        <ul class="card divide-y divide-gray-100">
            @foreach ($categories as $category)
                <li class="flex items-center gap-2 py-2 pr-3 pl-5">
                    <a href="{{ route('categories.show', $category) }}" class="min-w-0 flex-1 py-2">
                        <span class="block font-semibold break-words">{{ $category->name }}</span>
                        <span class="text-sm text-gray-600">{{ $category->teams_count }} {{ Str::plural('team', $category->teams_count) }}, {{ $category->games_count }} {{ Str::plural('game', $category->games_count) }}</span>
                    </a>
                    @can('manage', $category)
                    <a href="{{ route('categories.edit', $category) }}" class="btn-icon" title="Edit" aria-label="Edit {{ $category->name }}"><x-icon name="pencil" /></a>
                    <x-delete-button :action="route('categories.destroy', $category)" message="{{ $category->name }} and all its teams, games and results will be deleted. This can't be undone." icon />
                    @endcan
                </li>
            @endforeach
        </ul>
    @endif
@endsection
