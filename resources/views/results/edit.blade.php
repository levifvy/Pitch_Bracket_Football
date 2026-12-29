@extends('layouts.plantilla')

@section('title', 'Edit result')

@section('content')
    <div class="mx-auto max-w-2xl">
        <x-page-header title="Edit result" :back="route('results.show', $result)" back-label="Back to the result" />
        <form action="{{ route('results.update', $result->id) }}" method="POST" class="card space-y-5 p-6 sm:p-8">
            @method('PUT')
            @include('results.partials.form')
            <div class="flex justify-end gap-2 pt-2">
                <a href="{{ route('results.show', $result) }}" class="btn btn-secondary">Cancel</a>
                <button type="submit" class="btn btn-primary">Save changes</button>
            </div>
        </form>
    </div>
@endsection
