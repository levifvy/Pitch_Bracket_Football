@extends('layouts.plantilla')

@section('title', $player->name . ' ' . $player->last_name)

@section('content')
    <div class="mx-auto max-w-2xl">
        <x-page-header :title="$player->name . ' ' . $player->last_name" :description="str_replace('_', ' ', $player->position)" :back="route('players.index')" back-label="Players">
            <a href="{{ route('players.edit', $player->id) }}" class="btn btn-secondary">Edit</a>
        </x-page-header>
        <div class="card">
            <a href="{{ route('teams.show', $player->team) }}" class="flex items-center gap-4 border-b border-gray-100 p-6 hover:bg-brand-50/60">
                <x-crest :name="$player->team->name" size="size-12 text-lg" />
                <span class="min-w-0">
                    <span class="block font-semibold">{{ $player->team->name }}</span>
                    <span class="block text-sm text-gray-600">{{ $player->team->category->name }}</span>
                </span>
            </a>
            <dl class="grid grid-cols-2 p-2">
                <x-stat label="Age" :value="$player->age" />
                <x-stat label="NIF" :value="$player->nif" />
            </dl>
        </div>
    </div>
@endsection
