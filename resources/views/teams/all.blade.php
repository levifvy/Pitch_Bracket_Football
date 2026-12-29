@extends('layouts.plantilla')

@section('title', 'All teams')

@section('content')
    <x-page-header title="All teams" description="Every registered team, with its category and current score.">
        @auth
            <a href="{{ route('teams.create') }}" class="btn btn-primary"><x-icon name="plus" class="size-4" />New team</a>
        @endauth
    </x-page-header>

    @if ($teams->isEmpty())
        <x-empty-state title="No teams yet">Teams will show up here once they are registered.</x-empty-state>
    @else
        @include('teams.partials.grid')
    @endif
@endsection
