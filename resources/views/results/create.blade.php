@extends('layouts.plantilla')

@section('title', __('New result'))

@section('content')
    <div class="mx-auto max-w-2xl">
        <x-page-header :title="__('Manual result')" :description="__('Only for matches that aren\'t in Games. If the match is there, save its result from its own page.')" :back="route('results.index')" :back-label="__('Standings')" />
        <form action="{{ route('results.store') }}" method="POST" class="card space-y-5 p-6 sm:p-8">
            @include('results.partials.form', ['result' => null])
            <div class="flex justify-end gap-2 pt-2">
                <a href="{{ route('results.index') }}" class="btn btn-secondary">{{ __('Cancel') }}</a>
                <button type="submit" class="btn btn-primary">{{ __('Create result') }}</button>
            </div>
        </form>
    </div>
@endsection
