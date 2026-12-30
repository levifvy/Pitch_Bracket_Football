@extends('layouts.plantilla')

@section('title', 'New championship')

@section('content')
    @include('events.partials.team-options')
    <div class="mx-auto max-w-2xl">
        <x-page-header title="New championship" :back="route('events.show', $tournament)" :back-label="$tournament->name" />
        <form action="{{ route('events.championships.store', $tournament) }}" method="POST" class="card space-y-5 p-6 sm:p-8">
            @csrf
            @include('events.partials.championship')
            @include('events.partials.start')
            <div class="flex justify-end gap-2 pt-2">
                <a href="{{ route('events.show', $tournament) }}" class="btn btn-secondary">Cancel</a>
                <button type="submit" class="btn btn-primary">Add championship</button>
            </div>
        </form>
    </div>
@endsection
