@extends('layouts.plantilla')

@section('title', 'Edit category')

@section('content')
    <div class="mx-auto max-w-lg">
        <x-page-header title="Edit category" :back="route('categories.index')" back-label="Categories" />
        <form action="{{ route('categories.update', $category->id) }}" method="POST" class="card space-y-5 p-6 sm:p-8">
            @csrf
            @method('PUT')
            <x-field name="name" label="Name" :value="$category->name" required maxlength="255" autofocus />
            <div class="flex justify-end gap-2 pt-2">
                <a href="{{ route('categories.index') }}" class="btn btn-secondary">Cancel</a>
                <button type="submit" class="btn btn-primary">Save changes</button>
            </div>
        </form>
    </div>
@endsection
