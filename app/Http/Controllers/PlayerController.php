<?php

namespace App\Http\Controllers;

use App\Models\Player;
use App\Models\Team;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Gate;
use Illuminate\Validation\Rule;

class PlayerController extends Controller
{
    public function index(Request $request)
    {
        $filters = $request->validate(['q' => 'nullable|string|max:100', 'team' => 'nullable|integer']);
        $players = Player::with('team.category')
            ->search($filters['q'] ?? null)
            ->when($filters['team'] ?? null, fn ($query, $id) => $query->where('team_id', $id), fn ($query) => $query->outsideEvents())
            ->orderBy('name')->orderBy('last_name')
            ->paginate(25)
            ->withQueryString();
        $teams = Team::outsideEvents()->orWhere('id', $filters['team'] ?? 0)->orderBy('name')->get();

        return view('players.index', compact('players', 'teams'));
    }

    public function create(Request $request)
    {
        return view('players.create', ['teams' => $this->teams($request)]);
    }

    public function store(Request $request)
    {
        $player = Player::create($this->validated($request));
        $player->saveImage($request);

        return redirect()->route('players.show', $player)->with('success', __('Player created successfully.'));
    }

    public function show(Player $player)
    {
        $player = Player::withMerit()->with('team.category')->findOrFail($player->id);
        $stats = $player->stats()->with(['game.team1', 'game.team2', 'game.results', 'game.category', 'team'])->latest('game_id')->get();

        $events = $player->events()->counted()->orderBy('happened_at')->get()->groupBy('game_id');

        return view('players.show', compact('player', 'stats', 'events'));
    }

    public function edit(Request $request, Player $player)
    {
        Gate::authorize('manage', $player);

        return view('players.edit', ['player' => $player, 'teams' => $this->teams($request)]);
    }

    public function update(Request $request, Player $player)
    {
        Gate::authorize('manage', $player);
        $player->update($this->validated($request, $player));
        $player->saveImage($request);

        return redirect()->route('players.show', $player)->with('success', __('Player updated successfully.'));
    }

    public function destroy(Player $player)
    {
        Gate::authorize('manage', $player);
        $player->delete();

        return redirect()->route('players.index')->with('success', __('Player deleted successfully.'));
    }

    private function teams(Request $request)
    {
        return Team::managedBy($request->user())->with('category')->orderBy('name')->get();
    }

    private function validated(Request $request, ?Player $player = null): array
    {
        $request->merge(['nif' => is_string($request->nif) ? strtoupper($request->nif) : $request->nif]);

        return $request->validate([
            'name' => 'required|string|max:255',
            'last_name' => 'required|string|max:255',
            'age' => 'required|integer|between:' . Player::MIN_AGE . ',' . Player::MAX_AGE,
            'position' => ['required', Rule::in(Player::POSITIONS)],
            'nif' => ['required', 'string', 'max:20', Rule::unique('players')->ignore($player)],
            'team_id' => ['required', Rule::in($this->teams($request)->modelKeys())],
            ...Player::imageRules(),
        ], ['team_id.in' => __('Choose one of the teams you manage.')]);
    }
}
