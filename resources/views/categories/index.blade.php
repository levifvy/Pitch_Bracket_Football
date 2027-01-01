@extends('layouts.plantilla')

@section('title', __('Categories'))

@section('content')
    <x-page-header :title="__('Categories')" :description="__('Teams only play against others in their category.')">
        <a href="{{ route('categories.create') }}" class="btn btn-primary"><x-icon name="plus" class="size-4" />{{ __('New category') }}</a>
    </x-page-header>

    @if ($categories->isEmpty())
        <x-empty-state :title="__('No categories yet')">{{ __('Create one before registering teams.') }}</x-empty-state>
    @else
        <ul class="card divide-y divide-gray-100">
            @foreach ($categories as $category)
                <li class="flex items-center gap-2 py-2 pr-3 pl-5">
                    <a href="{{ route('categories.show', $category) }}" class="min-w-0 flex-1 py-2">
                        <span class="block font-semibold break-words">{{ $category->name }}</span>
                        <span class="text-sm text-gray-600">{{ trans_choice(':count team|:count teams', $category->teams_count) }}, {{ trans_choice(':count game|:count games', $category->games_count) }}</span>
                    </a>
                    @can('manage', $category)
                    <a href="{{ route('categories.edit', $category) }}" class="btn-icon" title="{{ __('Edit') }}" aria-label="{{ __('Edit :name', ['name' => $category->name]) }}"><x-icon name="pencil" /></a>
                    <x-delete-button :action="route('categories.destroy', $category)" :message="__(':name and all its teams, games and results will be deleted. This can\'t be undone.', ['name' => $category->name])" icon />
                    @endcan
                </li>
            @endforeach
        </ul>
    @endif
@endsection
