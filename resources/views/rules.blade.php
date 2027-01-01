@extends('layouts.plantilla')

@section('title', __('Rules'))

@section('content')
    <x-page-header :title="__('Rules of the game')" :description="__('How matches are played and how each team earns its place in the table.')" />

    <div class="grid gap-8 lg:grid-cols-2">
        <section class="card p-6 sm:p-8">
            <h2 class="display text-2xl text-heading">{{ __('Points') }}</h2>
            <div class="mt-3">@include('results.partials.points')</div>
        </section>
        <section class="space-y-6">
            <div class="card p-6 sm:p-8">
                <h2 class="display text-2xl text-heading">{{ __('Matches') }}</h2>
                <ul class="mt-4 list-disc space-y-3 pl-5 text-gray-700 marker:text-pitch-600">
                    <li>{{ __('Teams can only play against teams in the same category.') }}</li>
                    <li>{{ __('The winner gets :points points and the loser loses the same.', ['points' => App\Models\Result::POINTS['match_results']]) }}</li>
                    <li>{{ __('If the match is a draw, nobody gets points for the outcome.') }}</li>
                    <li>{{ __('Goals, fouls and cards count in every match, whatever the outcome.') }}</li>
                    <li>{{ __('Teams with the same score are ordered by goals.') }}</li>
                    <li>{{ __('What the referee annuls stays in the match log, but doesn\'t count.') }}</li>
                    <li>{{ __('The second yellow card of a player is also a red card.') }}</li>
                    <li>{{ __('A team that doesn\'t turn up loses at least :goals-0.', ['goals' => App\Models\Game::FORFEIT_GOALS]) }}</li>
                    <li>{{ __('Any other kind of foul is treated like a yellow card.') }}</li>
                </ul>
            </div>
            <div class="hero-panel p-6 text-white sm:p-8">
                <h2 class="display text-2xl">{{ __('Ranking') }}</h2>
                <p class="mt-2 text-brand-100">{{ __('Every team is ranked by its score. There is also a table for each category.') }}</p>
                <a href="{{ route('results.index') }}" class="btn btn-accent mt-5">{{ __('See the standings') }}</a>
            </div>
        </section>
        <section class="card p-6 sm:p-8 lg:col-span-2">
            <h2 class="display text-2xl text-heading">{{ __('Ties in the championships of an event') }}</h2>
            <ul class="mt-4 list-disc space-y-3 pl-5 text-gray-700 marker:text-pitch-600">
                <li>{{ __('Teams with the same points are ordered by goal difference, goals scored, the matches between them and fewer cards.') }}</li>
                <li>{{ __('If the first ones are still level, they play a tiebreak. It gives no points and its goals don\'t count in the table.') }}</li>
                <li>{{ __('A tiebreak that ends in a draw goes to penalties, after extra time if the organiser chose it.') }}</li>
                <li>{{ __('If it can\'t be played, the organiser draws lots, and everybody can see when it was done.') }}</li>
            </ul>
        </section>
        <section class="card p-6 sm:p-8 lg:col-span-2">
            <h2 class="display text-2xl text-heading">{{ __('Merit of the players') }}</h2>
            <p class="mt-2 mb-3 text-gray-700">{{ __('Each player is ranked by what they do in the matches they take part in.') }}</p>
            @include('results.partials.merit')
        </section>
    </div>
@endsection
