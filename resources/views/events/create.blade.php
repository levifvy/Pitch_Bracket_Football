@extends('layouts.plantilla')

@section('title', 'New event')

@section('content')
    <x-page-header title="New event" description="Set up its championships. The teams, the players and the calendar are created for you." :back="route('events.index')" back-label="Events" />
    <form action="{{ route('events.store') }}" method="POST">
        @csrf
        <div class="card grid gap-5 p-6 md:grid-cols-2">
            <x-field name="name" label="Event" required maxlength="60" placeholder="Copa de Verano {{ date('Y') }}" autofocus />
            @include('events.partials.start')
        </div>
        @error('championships')<p class="mt-4 text-sm text-danger">{{ $message }}</p>@enderror
        <div class="mt-6 grid gap-6 lg:grid-cols-3">
            @foreach ($championships as $i => $championship)
                <fieldset class="card min-w-0 p-6">
                    <legend class="sr-only">Championship {{ $i + 1 }}</legend>
                    @include('events.partials.championship', ['prefix' => "championships.$i."])
                </fieldset>
            @endforeach
        </div>
        <div class="mt-6 flex justify-end gap-2">
            <a href="{{ route('events.index') }}" class="btn btn-secondary">Cancel</a>
            <button type="submit" class="btn btn-primary">Create event</button>
        </div>
    </form>
@endsection
