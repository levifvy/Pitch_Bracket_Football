@extends('layouts.plantilla')

@section('template_title')
    {{ __('edit') }} Result
@endsection

@section('content')
    <h1>Edit Result</h1>

    <form action="{{ route('results.update', $result->id) }}" method="POST">
        @csrf
        @method('PUT')

        @if ($errors->any())
            <ul class="text-red-600">
                @foreach ($errors->all() as $error)
                    <li>{{ $error }}</li>
                @endforeach
            </ul>
        @endif

        <div class="form-group">
            <label for="category_id">Category</label>
            <select name="category_id" id="category_id" class="form-control">
                @foreach ($categories as $category)
                    <option value="{{ $category->id }}" {{ old('category_id', $result->category_id) == $category->id ? 'selected' : '' }}>
                        {{ $category->name }}
                    </option>
                @endforeach
            </select>
        </div>

        <div class="form-group">
            <label for="team_id">Team</label>
            <select name="team_id" id="team_id" class="form-control">
                @foreach ($teams as $team)
                    <option value="{{ $team->id }}" {{ old('team_id', $result->team_id) == $team->id ? 'selected' : '' }}>
                        {{ $team->name }} -> {{ $team->category->name }}
                    </option>
                @endforeach
            </select>
        </div>

        <div class="form-group">
            <label for="goals">Goals</label>
            <input type="number" name="goals" id="goals" class="form-control" value="{{ old('goals', $result->goals) }}" min="0">
        </div>

        <div class="form-group">
            <label for="fouls_commited">Fouls Committed</label>
            <input type="number" name="fouls_commited" id="fouls_commited" class="form-control" value="{{ old('fouls_commited', $result->fouls_commited) }}" min="0">
        </div>

        <div class="form-group">
            <label for="fouls_received">Fouls Received</label>
            <input type="number" name="fouls_received" id="fouls_received" class="form-control" value="{{ old('fouls_received', $result->fouls_received) }}" min="0">
        </div>

        <div class="form-group">
            <label for="red_cards">Red Cards</label>
            <input type="number" name="red_cards" id="red_cards" class="form-control" value="{{ old('red_cards', $result->red_cards) }}" min="0">
        </div>

        <div class="form-group">
            <label for="yellow_cards">Yellow Cards</label>
            <input type="number" name="yellow_cards" id="yellow_cards" class="form-control" value="{{ old('yellow_cards', $result->yellow_cards) }}" min="0">
        </div>

        <button type="submit" class="btn btn-primary">Update</button>
        <a href="{{ route('results.show', $result) }}" class="btn btn-secondary">Cancel</a>
    </form>
@endsection
