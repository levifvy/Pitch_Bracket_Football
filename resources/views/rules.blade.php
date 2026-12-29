@extends('layouts.plantilla')

@section('title', 'Rules')

@section('content')
    <x-page-header title="Rules of the game" description="How matches are played and how each team earns its place in the table." />

    <div class="grid gap-8 lg:grid-cols-2">
        <section class="card p-6 sm:p-8">
            <h2 class="display text-2xl text-heading">Points</h2>
            <div class="mt-3">@include('results.partials.points')</div>
        </section>
        <section class="space-y-6">
            <div class="card p-6 sm:p-8">
                <h2 class="display text-2xl text-heading">Matches</h2>
                <ul class="mt-4 list-disc space-y-3 pl-5 text-gray-700 marker:text-pitch-600">
                    <li>Teams can only play against teams in the same category.</li>
                    <li>The winner gets {{ App\Models\Result::POINTS['match_results'] }} points and the loser loses the same.</li>
                    <li>If the match is a draw, nobody gets points for the outcome.</li>
                    <li>Goals, fouls and cards count in every match, whatever the outcome.</li>
                    <li>Teams with the same score are ordered by goals.</li>
                    <li>Any other kind of foul is treated like a yellow card.</li>
                </ul>
            </div>
            <div class="hero-panel p-6 text-white sm:p-8">
                <h2 class="display text-2xl">Ranking</h2>
                <p class="mt-2 text-brand-100">Every team is ranked by its score. There is also a table for each category.</p>
                <a href="{{ route('results.index') }}" class="btn btn-accent mt-5">See the standings</a>
            </div>
        </section>
        <section class="card p-6 sm:p-8 lg:col-span-2">
            <h2 class="display text-2xl text-heading">Merit of the players</h2>
            <p class="mt-2 mb-3 text-gray-700">Each player is ranked by what they do in the matches they take part in.</p>
            @include('results.partials.merit')
        </section>
    </div>
@endsection
