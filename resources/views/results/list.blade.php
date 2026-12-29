@extends('layouts.plantilla')

@section('title', 'Results')

@section('content')
<div class="container mx-auto py-6 px-4">
    <div class="flex justify-between mb-4">
        <h1 class="text-xl font-bold">All results</h1>
        <div class="flex gap-4 text-purple-700 font-bold">
            <a href="{{ route('results.index') }}">Standings</a>
            @auth
                <a href="{{ route('results.create') }}">New Result</a>
            @endauth
        </div>
    </div>

    <div class="overflow-x-auto">
        <table class="w-full table-auto bg-white shadow-md rounded-lg text-gray-600 text-sm">
            <thead>
                <tr class="bg-gray-200 uppercase">
                    <th class="py-3 px-6 text-left">Team</th>
                    <th class="py-3 px-6 text-left">Category</th>
                    <th class="py-3 px-6">Goals</th>
                    <th class="py-3 px-6">Score</th>
                    <th class="py-3 px-6">Actions</th>
                </tr>
            </thead>
            <tbody>
                @forelse ($results as $result)
                    <tr class="border-b border-gray-200 hover:bg-gray-100 text-center">
                        <td class="py-3 px-6 text-left font-medium">{{ $result->team->name }}</td>
                        <td class="py-3 px-6 text-left">{{ $result->category->name }}</td>
                        <td class="py-3 px-6">{{ $result->goals }}</td>
                        <td class="py-3 px-6">{{ $result->score }}</td>
                        <td class="py-3 px-6">
                            <a href="{{ route('results.show', $result) }}" class="text-purple-700">View</a>
                            @auth
                                <a href="{{ route('results.edit', $result) }}" class="ml-3 text-purple-700">Edit</a>
                                <a href="{{ route('results.delete', $result) }}" class="ml-3 text-red-600">Delete</a>
                            @endauth
                        </td>
                    </tr>
                @empty
                    <tr>
                        <td colspan="5" class="py-6 text-center">There are no results yet.</td>
                    </tr>
                @endforelse
            </tbody>
        </table>
    </div>

    <div class="mt-4">{{ $results->links() }}</div>
</div>
@endsection
