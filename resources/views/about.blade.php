@extends('layouts.plantilla')

@section('title', __('About'))

@section('content')
    <div class="grid items-center gap-10 lg:grid-cols-2 lg:gap-16">
        <div>
            <h1 class="display text-4xl text-heading sm:text-5xl">{{ __('Managing teams in your own league') }}</h1>
            <div class="mt-6 max-w-prose space-y-4 text-gray-700">
                <p>{{ __('Our platform helps individuals, schools and businesses of any size manage their football matches, wherever they play.') }}</p>
                <p>{{ __('It simplifies the whole process, from scheduling games and organising teams to tracking scores and performance, so you can focus on what really matters: enjoying the game with your team.') }}</p>
                <p>{{ __('We have long experience managing teams in different countries and cities, and we have helped hundreds of people run their events. We know that your time matters most.') }}</p>
            </div>
            <div class="mt-8 flex flex-wrap gap-3">
                <a href="{{ route('contactUs.index') }}" class="btn btn-primary">{{ __('Contact us') }}</a>
                <a href="{{ route('teams.index') }}" class="btn btn-secondary">{{ __('Browse teams') }}</a>
            </div>
        </div>
        <img src="{{ asset('img/aboutUs.jpg') }}" alt="{{ __('The team behind :app', ['app' => config('app.name')]) }}" class="aspect-4/3 w-full rounded-xl object-cover" loading="lazy">
    </div>
@endsection
