@extends('layouts.plantilla')

@section('title', __('Delete result'))

@section('content')
    <x-page-header :title="__('Delete this result?')" :description="__(':name will lose this result. This can\'t be undone.', ['name' => $result->team->name])" :back="route('results.show', $result)" :back-label="__('Back to the result')" />

    @include('results.partials.summary')

    <form action="{{ route('results.destroy', $result->id) }}" method="POST" class="mt-8 flex gap-2">
        @csrf
        @method('DELETE')
        <button type="submit" class="btn btn-danger">{{ __('Delete result') }}</button>
        <a href="{{ route('results.show', $result) }}" class="btn btn-secondary">{{ __('Cancel') }}</a>
    </form>
@endsection
