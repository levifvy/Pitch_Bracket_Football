@extends('layouts.plantilla')

@section('title', 'New game')

@section('content')
    <div class="mx-auto max-w-2xl">
        <x-page-header title="New game" description="Both teams must belong to the same category." :back="route('games.index')" back-label="Games" />
        <form action="{{ route('games.store') }}" method="POST" class="card space-y-5 p-6 sm:p-8">
            @include('games.partials.form', ['game' => null])
            <div class="flex justify-end gap-2 pt-2">
                <a href="{{ route('games.index') }}" class="btn btn-secondary">Cancel</a>
                <button type="submit" class="btn btn-primary">Create game</button>
            </div>
        </form>
    </div>
@endsection
