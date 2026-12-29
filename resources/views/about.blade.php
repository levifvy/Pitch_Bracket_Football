@extends('layouts.plantilla')

@section('title', 'About')

@section('content')
    <div class="grid items-center gap-10 lg:grid-cols-2 lg:gap-16">
        <div>
            <h1 class="display text-4xl text-brand-950 sm:text-5xl">Managing teams in your own league</h1>
            <div class="mt-6 max-w-prose space-y-4 text-gray-700">
                <p>Our platform helps individuals, schools and businesses of any size manage their football matches, wherever they play.</p>
                <p>It simplifies the whole process, from scheduling games and organising teams to tracking scores and performance, so you can focus on what really matters: enjoying the game with your team.</p>
                <p>We have long experience managing teams in different countries and cities, and we have helped hundreds of people run their events. We know that your time matters most.</p>
            </div>
            <div class="mt-8 flex flex-wrap gap-3">
                <a href="{{ route('contactUs.index') }}" class="btn btn-primary">Contact us</a>
                <a href="{{ route('teams.index') }}" class="btn btn-secondary">Browse teams</a>
            </div>
        </div>
        <img src="{{ asset('img/aboutUs.jpg') }}" alt="The team behind Manager Football Teams" class="aspect-4/3 w-full rounded-xl object-cover" loading="lazy">
    </div>
@endsection
