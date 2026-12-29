@extends('layouts.plantilla')

@section('title', 'Results')

@section('content')
    <x-page-header title="All results" description="Every recorded result, newest first.">
        <a href="{{ route('results.index') }}" class="btn btn-secondary">Standings</a>
        @auth
            <a href="{{ route('results.create') }}" class="btn btn-primary"><x-icon name="plus" class="size-4" />New result</a>
        @endauth
    </x-page-header>

    @if ($results->isEmpty())
        <x-empty-state title="There are no results yet." />
    @else
        <div class="card overflow-x-auto">
            <table class="data-table">
                <thead>
                    <tr>
                        <th scope="col">Team</th>
                        <th scope="col" class="num max-sm:hidden">Goals</th>
                        <th scope="col" class="num">Score</th>
                        <th scope="col"><span class="sr-only">Actions</span></th>
                    </tr>
                </thead>
                <tbody>
                    @foreach ($results as $result)
                        <tr>
                            <td>
                                <a href="{{ route('results.show', $result) }}" class="block">
                                    <span class="block font-semibold text-gray-900">{{ $result->team->name }}</span>
                                    <span class="block text-xs text-gray-600">{{ $result->category->name }}</span>
                                </a>
                            </td>
                            <td class="num max-sm:hidden">{{ $result->goals }}</td>
                            <td class="num display text-xl text-brand-950">{{ $result->score }}</td>
                            <td>
                                <div class="flex justify-end">
                                    <a href="{{ route('results.show', $result) }}" class="btn-icon max-sm:hidden" title="View" aria-label="View result"><x-icon name="eye" /></a>
                                    @auth
                                        <a href="{{ route('results.edit', $result) }}" class="btn-icon" title="Edit" aria-label="Edit result"><x-icon name="pencil" /></a>
                                        <a href="{{ route('results.delete', $result) }}" class="btn-icon btn-icon-danger" title="Delete" aria-label="Delete result"><x-icon name="trash" /></a>
                                    @endauth
                                </div>
                            </td>
                        </tr>
                    @endforeach
                </tbody>
            </table>
        </div>
        <div class="mt-6">{{ $results->links() }}</div>
    @endif
@endsection
