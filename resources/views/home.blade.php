@extends('layouts.plantilla')

@section('title', __('Home'))

@section('full')
    <section class="relative isolate overflow-hidden bg-brand-950 text-white">
        <img src="{{ asset('img/cancha3.jpg') }}" alt="" class="absolute inset-0 -z-10 size-full object-cover opacity-80">
        <div class="absolute inset-0 -z-10 bg-linear-to-t from-brand-950 via-brand-950/50 to-transparent"></div>
        <div class="shell flex min-h-[26rem] flex-col justify-end pt-24 pb-14 sm:min-h-[34rem] sm:pb-20">
            <h1 class="display max-w-3xl text-5xl leading-[0.95] sm:text-7xl">{{ __('Your league, from kick-off to final table') }}</h1>
            <p class="mt-5 max-w-xl text-lg text-brand-100">{{ __('Organise teams and players, play your matches and follow the score of every category.') }}</p>
            <div class="mt-8 flex flex-wrap gap-3">
                <a href="{{ route('results.index') }}" class="btn btn-accent min-h-12 px-6 text-base">{{ __('See the standings') }}</a>
                <a href="{{ route('teams.index') }}" class="btn min-h-12 border-white/40 px-6 text-base text-white hover:bg-white/10">{{ __('Browse teams') }}</a>
            </div>
        </div>
    </section>

    @if ($tournaments->isNotEmpty() || Auth::check())
        <section class="shell pt-14 lg:pt-20">
            <div class="mb-4 flex items-end justify-between gap-4">
                <h2 class="display text-3xl text-heading">{{ __('Events') }}</h2>
                <a href="{{ route('events.index') }}" class="link text-sm">{{ __('All events') }}</a>
            </div>
            @if ($tournaments->isEmpty())
                <x-empty-state :title="__('No events yet')"><a href="{{ route('events.create') }}" class="link">{{ __('Create one and simulate its matches') }}</a></x-empty-state>
            @else
                <ul class="grid gap-4 md:grid-cols-2 lg:grid-cols-3">
                    @foreach ($tournaments as $tournament)
                        <li class="min-w-0">@include('events.partials.card', ['leaders' => $tournament->leaders()])</li>
                    @endforeach
                </ul>
            @endif
        </section>
    @endif

    <div class="shell grid grid-cols-1 gap-12 py-14 lg:grid-cols-[3fr_2fr] lg:py-20">
        <section>
            <div class="mb-4 flex items-end justify-between gap-4">
                <h2 class="display text-3xl text-heading">{{ __('Top teams') }}</h2>
                <a href="{{ route('results.index') }}" class="link text-sm">{{ __('Full standings') }}</a>
            </div>
            @if ($topTeams->isEmpty())
                <x-empty-state :title="__('No teams yet')">{{ __('Teams will show up here once they are registered.') }}</x-empty-state>
            @else
                <ol class="card divide-y divide-gray-100">
                    @foreach ($topTeams as $team)
                        <li>
                            <a href="{{ route('teams.show', $team) }}" class="flex items-center gap-4 px-4 py-3.5 hover:bg-tint sm:px-5">
                                <span class="display w-6 text-2xl text-brand-300 tabular-nums">{{ $loop->iteration }}</span>
                                <x-crest :team="$team" />
                                <span class="min-w-0 flex-1">
                                    <span class="block truncate font-semibold">{{ $team->name }}</span>
                                    <span class="block truncate text-sm text-gray-600">{{ $team->category->name }}</span>
                                </span>
                                <span class="display text-2xl text-heading tabular-nums">{{ $team->score }}</span>
                            </a>
                        </li>
                    @endforeach
                </ol>
            @endif
        </section>

        <section>
            <h2 class="display mb-4 text-3xl text-heading">{{ __('How scoring works') }}</h2>
            <div class="card px-5 py-2">
                @include('results.partials.points')
            </div>
            <a href="{{ route('rules') }}" class="link mt-4 inline-block text-sm">{{ __('Read all the rules') }}</a>
        </section>
    </div>
@endsection
