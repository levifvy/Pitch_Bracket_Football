@extends('layouts.plantilla')

@section('title', __('New category'))

@section('content')
    <div class="mx-auto max-w-lg">
        <x-page-header :title="__('New category')" :back="route('categories.index')" :back-label="__('Categories')" />
        <form action="{{ route('categories.store') }}" method="POST" class="card space-y-5 p-6 sm:p-8">
            @csrf
            <x-field name="name" :label="__('Name')" required maxlength="255" autofocus />
            <div class="flex justify-end gap-2 pt-2">
                <a href="{{ route('categories.index') }}" class="btn btn-secondary">{{ __('Cancel') }}</a>
                <button type="submit" class="btn btn-primary">{{ __('Create category') }}</button>
            </div>
        </form>
    </div>
@endsection
