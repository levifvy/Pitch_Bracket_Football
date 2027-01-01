@extends('layouts.plantilla')

@section('title', __('New event'))

@section('content')
    <x-page-header :title="__('New event')" :description="__('Set up its championships. Choose teams you already have or let new ones be created. The calendar is made for you.')" :back="route('events.index')" :back-label="__('Events')" />
    @include('events.partials.team-options')
    <form action="{{ route('events.store') }}" method="POST" x-data="championshipList({{ count($championships) }})">
        @csrf
        <div class="card grid gap-5 p-6 md:grid-cols-2">
            <x-field name="name" :label="__('Event')" required maxlength="60" placeholder="Copa de Verano {{ date('Y') }}" autofocus />
            @include('events.partials.start')
        </div>
        @error('championships')<p class="mt-4 text-sm text-danger">{{ $message }}</p>@enderror
        <div class="mt-6 grid gap-6 lg:grid-cols-3" x-ref="list">
            @foreach ($championships as $i => $championship)
                @include('events.partials.championship-card', ['index' => $i])
            @endforeach
        </div>
        <template x-ref="blank">@include('events.partials.championship-card', ['index' => 'NEW', 'championship' => $blank])</template>
        <button type="button" class="btn btn-secondary mt-6" @click="add()" x-show="count < {{ App\Http\Controllers\TournamentController::MAX_CHAMPIONSHIPS }}"><x-icon name="plus" class="size-4" />{{ __('Add championship') }}</button>
        <div class="mt-6 flex justify-end gap-2">
            <a href="{{ route('events.index') }}" class="btn btn-secondary">{{ __('Cancel') }}</a>
            <button type="submit" class="btn btn-primary">{{ __('Create event') }}</button>
        </div>
    </form>
@endsection
