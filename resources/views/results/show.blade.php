@extends('layouts.plantilla')

@section('title', $result->team->name . ' result')

@section('content')
    <x-page-header :title="$result->team->name" :back="route('results.list')" back-label="All results">
        @auth
            <a href="{{ route('results.edit', $result) }}" class="btn btn-secondary">Edit</a>
            <a href="{{ route('results.delete', $result) }}" class="btn btn-secondary text-red-700 hover:bg-red-50">Delete</a>
        @endauth
    </x-page-header>

    @include('results.partials.summary')
@endsection
