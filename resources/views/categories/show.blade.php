@extends('layouts.plantilla')

@section('title', $category->name)

@section('content')
    <x-page-header :title="$category->name" :description="'Created on ' . ($category->created_at?->format('j M Y') ?? 'an unknown date') . '.'" :back="route('categories.index')" back-label="Categories">
        <a href="{{ route('categories.edit', $category) }}" class="btn btn-secondary">Edit</a>
    </x-page-header>

    @php($teams = $category->teams->each->setRelation('category', $category))

    @if ($teams->isEmpty())
        <x-empty-state title="No teams in this category"><a href="{{ route('teams.create') }}" class="link">Register a team</a></x-empty-state>
    @else
        @include('teams.partials.grid')
    @endif
@endsection
