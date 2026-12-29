<?php

namespace App\Http\Controllers;

use App\Models\Category;
use App\Models\Game;
use App\Models\Player;
use App\Models\Team;
use Illuminate\Http\Request;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\Cookie;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Gate;
use Illuminate\Validation\Rule;
use Illuminate\Validation\ValidationException;

class GameController extends Controller
{
    /** Hours that must pass between two games of the same team */
    private const HOURS_BETWEEN_GAMES = 2;

    public function index(Request $request)
    {
        $filters = $request->validate([
            'category' => 'nullable|integer',
            'status' => 'nullable|in:upcoming,pending,played',
            'view' => 'nullable|in:grid,list',
        ]);

        // The chosen view is remembered for the next visit
        $view = $filters['view'] ?? ($request->cookie('games_view') === 'list' ? 'list' : 'grid');
        Cookie::queue('games_view', $view, 60 * 24 * 365);

        $games = Game::with(['team1', 'team2', 'category', 'results'])
            ->status($filters['status'] ?? null)
            ->when($filters['category'] ?? null, fn ($query, $id) => $query->where('category_id', $id))
            ->orderBy('game_date', ($filters['status'] ?? null) === 'upcoming' ? 'asc' : 'desc')
            ->paginate(20)
            ->withQueryString();
        $categories = Category::orderBy('name')->get();

        return view('games.index', compact('games', 'categories', 'view'));
    }

    public function create(Request $request)
    {
        return view('games.create', $this->options($request));
    }

    public function store(Request $request)
    {
        $game = Game::create($this->validated($request));

        return redirect()->route('games.show', $game)->with('success', 'Game created successfully.');
    }

    public function show(Game $game)
    {
        $game->load(['team1', 'team2', 'category', 'results', 'playerStats']);
        $stats = $game->playerStats->keyBy('player_id');

        // Whoever played keeps their place in that match, even if they have changed team since
        $squads = collect([$game->team1_id, $game->team2_id])->mapWithKeys(fn ($teamId) => [
            $teamId => Player::where(fn ($query) => $query->where('team_id', $teamId)->whereNotIn('id', $stats->keys()))
                ->orWhereIn('id', $stats->where('team_id', $teamId)->keys())
                ->orderBy('name')->orderBy('last_name')->get(),
        ]);

        return view('games.show', compact('game', 'stats', 'squads'));
    }

    public function edit(Request $request, Game $game)
    {
        Gate::authorize('manage', $game);

        return view('games.edit', ['game' => $game, ...$this->options($request)]);
    }

    public function update(Request $request, Game $game)
    {
        Gate::authorize('manage', $game);
        $game->fill($this->validated($request, $game));

        if ($game->isPlayed() && $game->isDirty(['category_id', 'team1_id', 'team2_id'])) {
            throw ValidationException::withMessages(['category_id' => 'This game already has a result. Delete the result before changing its category or teams.']);
        }
        if ($game->isPlayed() && ! $game->hasStarted()) {
            throw ValidationException::withMessages(['game_date' => 'This game already has a result, so it can\'t be moved to the future.']);
        }

        $game->save();

        return redirect()->route('games.show', $game)->with('success', 'Game updated successfully.');
    }

    /** Brings an upcoming game forward to now, so that its result can be saved */
    public function start(Game $game)
    {
        Gate::authorize('manage', $game);

        if (! $game->hasStarted()) {
            $game->update(['game_date' => now()->startOfMinute()]);
        }

        return redirect()->route('games.show', $game)->with('success', 'The game has started. You can save its result now.');
    }

    public function destroy(Game $game)
    {
        Gate::authorize('manage', $game);
        DB::transaction(fn () => $game->delete());

        return redirect()->route('games.index')->with('success', 'Game deleted successfully.');
    }

    private function options(Request $request): array
    {
        $categories = Category::managedBy($request->user())->orderBy('name')->get();
        $teams = Team::whereIn('category_id', $categories->modelKeys())->orderBy('name')->get();

        return compact('categories', 'teams');
    }

    private function validated(Request $request, ?Game $game = null): array
    {
        $team = Rule::exists('teams', 'id')->where('category_id', $request->integer('category_id'));
        $data = $request->validate([
            'category_id' => ['required', Rule::in(Category::managedBy($request->user())->pluck('id'))],
            'team1_id' => ['required', 'integer', $team],
            'team2_id' => ['required', 'integer', 'different:team1_id', $team],
            'game_date' => 'required|date|after:2000-01-01|before:2100-01-01',
            'venue' => 'nullable|string|max:255',
        ], [
            'category_id.in' => 'Choose one of the categories you organise.',
            'team1_id.exists' => 'The local team must belong to the category.',
            'team2_id.exists' => 'The visiting team must belong to the category.',
            'team2_id.different' => 'A team can\'t play against itself.',
        ]);

        $date = Carbon::parse($data['game_date']);
        $teams = [$data['team1_id'], $data['team2_id']];
        $clash = Game::whereKeyNot($game?->id)
            ->where('game_date', '>', $date->copy()->subHours(self::HOURS_BETWEEN_GAMES))
            ->where('game_date', '<', $date->copy()->addHours(self::HOURS_BETWEEN_GAMES))
            ->where(fn ($query) => $query->whereIn('team1_id', $teams)->orWhereIn('team2_id', $teams))
            ->exists();
        if ($clash) {
            throw ValidationException::withMessages(['game_date' => 'One of the teams has another game less than ' . self::HOURS_BETWEEN_GAMES . ' hours apart.']);
        }

        return $data;
    }
}
