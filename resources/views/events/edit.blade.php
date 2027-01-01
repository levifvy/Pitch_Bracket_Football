@extends('layouts.plantilla')

@section('title', __('Edit event'))

@section('content')
    <div class="mx-auto max-w-lg">
        <x-page-header :title="__('Edit event')" :back="route('events.show', $tournament)" :back-label="$tournament->name" />
        <form action="{{ route('events.update', $tournament) }}" method="POST" class="card space-y-5 p-6 sm:p-8">
            @csrf
            @method('PUT')
            <x-field name="name" :label="__('Event')" :value="$tournament->name" required maxlength="60" />
            <div class="flex justify-end gap-2 pt-2">
                <a href="{{ route('events.show', $tournament) }}" class="btn btn-secondary">{{ __('Cancel') }}</a>
                <button type="submit" class="btn btn-primary">{{ __('Save changes') }}</button>
            </div>
        </form>
    </div>
@endsection
