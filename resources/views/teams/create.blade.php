@extends('layouts.plantilla')

@section('title', 'New team')

@section('content')
    <div class="mx-auto max-w-xl">
        <x-page-header title="New team" :back="route('teams.index')" back-label="Teams" />
        <form action="{{ route('teams.store') }}" method="POST" enctype="multipart/form-data" class="card space-y-5 p-6 sm:p-8">
            @include('teams.partials.form', ['team' => null])
            @if ($championships->isNotEmpty())
                <x-field name="championship_id" label="Championship" type="select" hint="Optional. It can also enter others later, from its page.">
                    <option value="">None for now</option>
                    @foreach ($championships as $championship)
                        <option value="{{ $championship->id }}" @selected(old('championship_id') == $championship->id)>{{ $championship->name }}</option>
                    @endforeach
                </x-field>
            @endif
            <div class="flex justify-end gap-2 pt-2">
                <a href="{{ route('teams.index') }}" class="btn btn-secondary">Cancel</a>
                <button type="submit" class="btn btn-primary">Create team</button>
            </div>
        </form>
    </div>
@endsection
