@extends('layouts.plantilla')

@section('title', __('Edit team'))

@section('content')
    <div class="mx-auto max-w-xl">
        <x-page-header :title="__('Edit team')" :back="route('teams.show', $team)" :back-label="$team->name" />
        <form action="{{ route('teams.update', $team) }}" method="POST" enctype="multipart/form-data" class="card space-y-5 p-6 sm:p-8">
            @method('PUT')
            @include('teams.partials.form')
            <div class="flex justify-end gap-2 pt-2">
                <a href="{{ route('teams.show', $team) }}" class="btn btn-secondary">{{ __('Cancel') }}</a>
                <button type="submit" class="btn btn-primary">{{ __('Save changes') }}</button>
            </div>
        </form>
    </div>
@endsection
