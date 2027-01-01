@extends('layouts.plantilla')

@section('title', __('Explore'))

@section('content')
    <x-page-header :title="__('Explore')" :description="__('Everything you can do in :app.', ['app' => config('app.name')])" />

    @php
    $cards = [
        ['Teams', 'Find your team by category', 'teams.index', 'cancha6.jpg'],
        ['Matches', 'Check the schedule and play', 'games.index', 'cancha5.jpg'],
        ['Results', 'Standings and scores, always available', 'results.index', 'champions.jpg'],
        ['About us', 'Who we are', 'about', 'aboutUs.jpg'],
        ['Contact us', 'Send us your message', 'contactUs.index', 'contactUs.jpg'],
        ['Join a team', 'Write to us if you don\'t have one yet', 'contactUs.index', 'celebration.jpg'],
    ];
    @endphp

    <ul class="grid gap-6 sm:grid-cols-2 lg:grid-cols-3">
        @foreach ($cards as [$title, $text, $route, $image])
            <li>
                <a href="{{ route($route) }}" class="card group block h-full overflow-hidden card-link">
                    <img src="{{ asset("img/$image") }}" alt="" class="aspect-video w-full object-cover" loading="lazy">
                    <div class="p-5">
                        <h2 class="display text-2xl text-heading group-hover:text-accent">{{ __($title) }}</h2>
                        <p class="mt-1 text-gray-600">{{ __($text) }}</p>
                    </div>
                </a>
            </li>
        @endforeach
    </ul>
@endsection
