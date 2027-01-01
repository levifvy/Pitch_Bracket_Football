@extends('layouts.plantilla')

@section('title', __('Edit result'))

@section('content')
    <div class="mx-auto max-w-2xl">
        <x-page-header :title="__('Edit result')" :back="route('results.show', $result)" :back-label="__('Back to the result')" />
        <form action="{{ route('results.update', $result->id) }}" method="POST" class="card space-y-5 p-6 sm:p-8">
            @method('PUT')
            @include('results.partials.form')
            <div class="flex justify-end gap-2 pt-2">
                <a href="{{ route('results.show', $result) }}" class="btn btn-secondary">{{ __('Cancel') }}</a>
                <button type="submit" class="btn btn-primary">{{ __('Save changes') }}</button>
            </div>
        </form>
    </div>
@endsection
