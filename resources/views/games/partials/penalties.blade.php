{{-- The shoot-out of a tiebreak that ended in a draw. Needs $game and $editable --}}
@php($bag = $errors->getBag('penalties'))
@if ($editable)
    <form id="penalties" method="POST" action="{{ route('games.penalties', $game) }}" class="card mt-6 scroll-mt-24 p-5 sm:p-6">
        @csrf
        <h2 class="display text-2xl text-heading">{{ __('Penalty shoot-out') }}</h2>
        <p class="mt-1 text-sm text-gray-600">{{ __('Penalties scored by each team. They decide who wins, but don\'t count as goals.') }}</p>
        @if ($bag->any())
            <ul class="mt-3 text-sm text-danger" role="alert">@foreach ($bag->all() as $error)<li>{{ $error }}</li>@endforeach</ul>
        @endif
        <div class="mt-4 grid max-w-xl grid-cols-2 items-end gap-3">
            @foreach (['penalties1' => $game->team1, 'penalties2' => $game->team2] as $field => $team)
                <div>
                    <label for="{{ $field }}" class="label break-words">{{ $team->name }}</label>
                    <input type="number" id="{{ $field }}" name="{{ $field }}" min="0" max="99" inputmode="numeric" class="input" required value="{{ old($field, $game->$field) }}">
                </div>
            @endforeach
        </div>
        <button type="submit" class="btn btn-primary mt-4 max-sm:w-full">{{ __('Save penalties') }}</button>
    </form>
@endif
