@extends('layouts.plantilla')

@section('title', 'Edit player')

@section('content')
    <div class="mx-auto max-w-2xl">
        <x-page-header title="Edit player" :back="route('players.index')" back-label="Players" />
        <form action="{{ route('players.update', $player->id) }}" method="POST" enctype="multipart/form-data" class="card space-y-5 p-6 sm:p-8">
            @method('PUT')
            @include('players.partials.form')
            <div class="flex justify-end gap-2 pt-2">
                <a href="{{ route('players.index') }}" class="btn btn-secondary">Cancel</a>
                <button type="submit" class="btn btn-primary">Save changes</button>
            </div>
        </form>
    </div>
@endsection
