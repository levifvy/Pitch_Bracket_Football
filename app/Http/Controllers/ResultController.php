<?php

namespace App\Http\Controllers;

use App\Models\Category;
use App\Models\Player;
use App\Models\Result;
use App\Models\Team;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Gate;
use Illuminate\Validation\Rule;

class ResultController extends Controller
{
    /** Overall standings */
    public function index()
    {
        $teams = Team::with('category')->outsideEvents()->withRecord()->ranked()->paginate(50);

        return view('results.index', compact('teams'));
    }

    /** One table for each category */
    public function categories(Request $request)
    {
        $filters = $request->validate(['category' => 'nullable|integer']);
        $categories = Category::orderBy('name')->get();
        $tables = Category::where(fn ($query) => $query->has('teams')->orHas('entrants'))
            ->when($filters['category'] ?? null, fn ($query, $id) => $query->whereKey($id), fn ($query) => $query->outsideEvents())
            ->orderBy('name')
            ->get();
        $tables->each(fn ($category) => $category->setRelation('teams', $category->table()));

        return view('results.categories', compact('categories', 'tables'));
    }

    /** Results of one team, or of all of them */
    public function list(Request $request)
    {
        $filters = $request->validate(['team' => 'nullable|integer']);
        $results = Result::with(['team', 'category', 'game.team1', 'game.team2'])
            ->when($filters['team'] ?? null, fn ($query, $id) => $query->where('team_id', $id), fn ($query) => $query->outsideEvents())
            ->latest('id')
            ->paginate(20)
            ->withQueryString();
        $teams = Team::outsideEvents()->orWhere('id', $filters['team'] ?? 0)->orderBy('name')->get();
        $selected = isset($filters['team']) ? Team::with('category')->withRecord()->find($filters['team']) : null;

        return view('results.list', compact('results', 'teams', 'selected'));
    }

    /** Ranking of the players by merit */
    public function players(Request $request)
    {
        $filters = $request->validate(['category' => 'nullable|integer', 'position' => ['nullable', Rule::in(Player::POSITIONS)]]);
        $category = isset($filters['category']) ? Category::find($filters['category']) : null;
        $players = Player::with('team.category')
            ->withMerit($category?->tournament_id ? [$category->id] : null)->ranked()
            ->when($filters['category'] ?? null, fn ($query, $id) => $query->whereIn('players.team_id', Team::inCategories([$id])->select('id')), fn ($query) => $query->outsideEvents())
            ->when($filters['position'] ?? null, fn ($query, $position) => $query->where('position', $position))
            ->paginate(25)
            ->withQueryString();
        $categories = Category::orderBy('name')->get();

        return view('results.players', compact('players', 'categories'));
    }

    public function create(Request $request)
    {
        return view('results.create', $this->options($request));
    }

    public function store(Request $request)
    {
        $data = $this->validated($request);
        $result = DB::transaction(fn () => Result::create($data));

        return redirect()->route('results.show', $result)->with('success', 'Result created successfully.');
    }

    public function show(Result $result)
    {
        return view('results.show', compact('result'));
    }

    public function edit(Request $request, Result $result)
    {
        Gate::authorize('manage', $result);

        return $this->toGame($result) ?? view('results.edit', ['result' => $result, ...$this->options($request)]);
    }

    public function update(Request $request, Result $result)
    {
        Gate::authorize('manage', $result);
        if ($redirect = $this->toGame($result)) {
            return $redirect;
        }

        $data = $this->validated($request, $result);
        DB::transaction(fn () => $result->update($data));

        return redirect()->route('results.show', $result)->with('success', 'Result updated successfully.');
    }

    public function delete(Result $result)
    {
        Gate::authorize('manage', $result);

        return $this->toGame($result) ?? view('results.delete', compact('result'));
    }

    public function destroy(Result $result)
    {
        Gate::authorize('manage', $result);
        if ($redirect = $this->toGame($result)) {
            return $redirect;
        }

        DB::transaction(fn () => $result->delete());

        return redirect()->route('results.list')->with('success', 'Result deleted successfully.');
    }

    /** The two results of a game change together, from the page of the game */
    private function toGame(Result $result)
    {
        return $result->game_id
            ? redirect()->route('games.show', $result->game_id)->with('info', 'This result belongs to a game. Change or delete it here.')
            : null;
    }

    private function options(Request $request): array
    {
        $categories = Category::managedBy($request->user())->orderBy('name')->get();
        $teams = Team::with('championships')->inCategories($categories->modelKeys())->orderBy('name')->get();

        return compact('categories', 'teams');
    }

    private function validated(Request $request, ?Result $result = null): array
    {
        $number = 'required|integer|between:0,9999';

        return $request->validate([
            'category_id' => ['required', Rule::in(Category::managedBy($request->user())->pluck('id'))],
            // The team must belong to the selected category
            'team_id' => ['required', 'integer', Rule::in(Team::inCategories([$request->integer('category_id')])->pluck('id'))],
            'goals' => $number,
            // Without it nobody knows who won. The carried over totals add up several matches, so they never have it
            'goals_against' => $result?->carried_over ? 'exclude' : $number,
            'fouls_commited' => $number,
            'fouls_received' => $number,
            'red_cards' => $number,
            'yellow_cards' => $number,
        ], ['category_id.in' => 'Choose one of the categories you organise.']);
    }
}
