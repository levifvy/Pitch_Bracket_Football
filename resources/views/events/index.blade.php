@extends('layouts.plantilla')

@section('title', __('Events'))

@section('content')
    <x-page-header :title="__('Events')" :description="__('Championships set up together, with fictional teams and simulated matches. They don\'t change the results of the league.')">
        <a href="{{ route('events.create') }}" class="btn btn-primary"><x-icon name="plus" class="size-4" />{{ __('New event') }}</a>
    </x-page-header>

    @if ($tournaments->isEmpty())
        <x-empty-state :title="__('No events yet')"><a href="{{ route('events.create') }}" class="link">{{ __('Create the first one') }}</a></x-empty-state>
    @else
        <ul class="grid gap-4 sm:grid-cols-2 lg:grid-cols-3">
            @foreach ($tournaments as $tournament)
                <li>
                    @include('events.partials.card')
                </li>
            @endforeach
        </ul>
        <div class="mt-6">{{ $tournaments->links() }}</div>
    @endif
@endsection
