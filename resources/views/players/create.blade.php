@extends('layouts.plantilla')

@section('title', __('New player'))

@section('content')
    <div class="mx-auto max-w-2xl">
        <x-page-header :title="__('New player')" :back="route('players.index')" :back-label="__('Players')" />
        <form action="{{ route('players.store') }}" method="POST" enctype="multipart/form-data" class="card space-y-5 p-6 sm:p-8">
            @include('players.partials.form', ['player' => null])
            <div class="flex justify-end gap-2 pt-2">
                <a href="{{ route('players.index') }}" class="btn btn-secondary">{{ __('Cancel') }}</a>
                <button type="submit" class="btn btn-primary">{{ __('Create player') }}</button>
            </div>
        </form>
    </div>
@endsection
