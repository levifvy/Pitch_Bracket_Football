@extends('layouts.plantilla')

@section('title', __('New game'))

@section('content')
    <div class="mx-auto max-w-2xl">
        <x-page-header :title="__('New game')" :description="__('Both teams must belong to the same category.')" :back="route('games.index')" :back-label="__('Games')" />
        <form action="{{ route('games.store') }}" method="POST" class="card space-y-5 p-6 sm:p-8">
            @include('games.partials.form', ['game' => null])
            <div class="flex justify-end gap-2 pt-2">
                <a href="{{ route('games.index') }}" class="btn btn-secondary">{{ __('Cancel') }}</a>
                <button type="submit" class="btn btn-primary">{{ __('Create game') }}</button>
            </div>
        </form>
    </div>
@endsection
