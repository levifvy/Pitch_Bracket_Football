@extends('layouts.plantilla')

@section('title', 'Events')

@section('content')
    <x-page-header title="Events" description="Championships set up together, with fictional teams and simulated matches. They don't change the results of the league.">
        <a href="{{ route('events.create') }}" class="btn btn-primary"><x-icon name="plus" class="size-4" />New event</a>
    </x-page-header>

    @if ($tournaments->isEmpty())
        <x-empty-state title="No events yet"><a href="{{ route('events.create') }}" class="link">Create the first one</a></x-empty-state>
    @else
        <ul class="grid gap-4 sm:grid-cols-2 lg:grid-cols-3">
            @foreach ($tournaments as $tournament)
                <li>
                    <a href="{{ route('events.show', $tournament) }}" class="card card-link block h-full p-5">
                        <span class="display block text-2xl text-heading break-words">{{ $tournament->name }}</span>
                        <span class="mt-1 block text-sm text-gray-600">{{ $tournament->categories_count }} {{ Str::plural('championship', $tournament->categories_count) }}, {{ $tournament->teams_count }} teams</span>
                        <span class="mt-1 block text-sm text-gray-600">{{ $tournament->played_count }} of {{ $tournament->games_count }} matches played</span>
                    </a>
                </li>
            @endforeach
        </ul>
        <div class="mt-6">{{ $tournaments->links() }}</div>
    @endif
@endsection
