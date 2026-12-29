@extends('layouts.plantilla')

@section('content')
    @include('results.partials.header', ['title' => 'Results by category', 'description' => 'Each category has its own table.'])

    <x-filters>
        <x-filter-select name="category" label="Category" all="All categories" :options="$categories->pluck('name', 'id')" />
    </x-filters>

    @forelse ($tables as $category)
        <section class="mb-10">
            <h2 class="display mb-3 text-3xl text-heading">{{ $category->name }}</h2>
            @include('results.partials.standings', ['teams' => $category->teams->each->setRelation('category', $category), 'first' => 1])
        </section>
    @empty
        <x-empty-state title="No teams to show">Teams will show up here once they are registered in a category.</x-empty-state>
    @endforelse
@endsection
