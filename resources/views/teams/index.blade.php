@extends('layouts.plantilla')

@section('title', 'Teams')

@section('content')
    <x-page-header title="Teams" description="Every registered team, with its category and current score.">
        @auth
            <a href="{{ route('teams.create') }}" class="btn btn-primary"><x-icon name="plus" class="size-4" />New team</a>
        @endauth
    </x-page-header>

    @if ($teams->isEmpty())
        <x-empty-state title="No teams yet">Teams will show up here once they are registered.</x-empty-state>
    @else
        @include('teams.partials.grid')
        <div class="mt-8">{{ $teams->links() }}</div>
    @endif
@endsection
