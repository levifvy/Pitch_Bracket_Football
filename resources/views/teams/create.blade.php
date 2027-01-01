@extends('layouts.plantilla')

@section('title', __('New team'))

@section('content')
    <div class="mx-auto max-w-xl">
        <x-page-header :title="__('New team')" :back="route('teams.index')" :back-label="__('Teams')" />
        <form action="{{ route('teams.store') }}" method="POST" enctype="multipart/form-data" class="card space-y-5 p-6 sm:p-8">
            @include('teams.partials.form', ['team' => null])
            @if ($championships->isNotEmpty())
                <x-field name="championship_id" :label="__('Championship')" type="select" :hint="__('Optional. It can also enter others later, from its page.')">
                    <option value="">{{ __('None for now') }}</option>
                    @foreach ($championships as $championship)
                        <option value="{{ $championship->id }}" @selected(old('championship_id') == $championship->id)>{{ $championship->name }}</option>
                    @endforeach
                </x-field>
            @endif
            <div class="flex justify-end gap-2 pt-2">
                <a href="{{ route('teams.index') }}" class="btn btn-secondary">{{ __('Cancel') }}</a>
                <button type="submit" class="btn btn-primary">{{ __('Create team') }}</button>
            </div>
        </form>
    </div>
@endsection
