@extends('layouts.plantilla')

@section('title', 'Delete result')

@section('content')
    <x-page-header title="Delete this result?" :description="$result->team->name . ' will lose this result. This can\'t be undone.'" :back="route('results.show', $result)" back-label="Back to the result" />

    @include('results.partials.summary')

    <form action="{{ route('results.destroy', $result->id) }}" method="POST" class="mt-8 flex gap-2">
        @csrf
        @method('DELETE')
        <button type="submit" class="btn btn-danger">Delete result</button>
        <a href="{{ route('results.show', $result) }}" class="btn btn-secondary">Cancel</a>
    </form>
@endsection
