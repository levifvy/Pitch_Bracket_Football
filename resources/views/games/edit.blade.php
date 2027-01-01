@extends('layouts.plantilla')

@section('title', __('Edit game'))

@section('content')
    <div class="mx-auto max-w-2xl">
        <x-page-header :title="__('Edit game')" :back="route('games.show', $game)" :back-label="__('Match')" />
        <form action="{{ route('games.update', $game->id) }}" method="POST" class="card space-y-5 p-6 sm:p-8">
            @method('PUT')
            @include('games.partials.form')
            <div class="flex justify-end gap-2 pt-2">
                <a href="{{ route('games.show', $game) }}" class="btn btn-secondary">{{ __('Cancel') }}</a>
                <button type="submit" class="btn btn-primary">{{ __('Save changes') }}</button>
            </div>
        </form>
    </div>
@endsection
