<?php

namespace App\Http\Controllers;

use App\Models\Category;
use App\Models\Player;
use App\Models\Result;
use App\Models\Team;
use App\Models\Tournament;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Gate;
use Illuminate\Validation\Rule;

class ResultController extends Controller
{
    /** Overall standings, of the league or of one event */
    public function index(Request $request)
    {
        $scope = $this->scope($request);
        $teams = $scope['event']?->standings() ?? Team::with('category')->outsideEvents()->withRecord()->ranked()->paginate(50);

        return view('results.index', [...$scope, 'teams' => $teams]);
    }

    /** One table for each category */
    public function categories(Request $request)
    {
        ['event' => $event, 'category' => $category, 'categories' => $categories] = $scope = $this->scope($request);
        $standings = $event?->standings()->groupBy('category_id');
        $tables = ($category ? $categories->whereIn('id', [$category->id]) : $categories)
            ->each(fn ($category) => $category->setRelation('teams', $standings ? $standings->get($category->id, collect()) : $category->table()))
            ->filter(fn ($category) => $category->teams->isNotEmpty());

        return view('results.categories', [...$scope, 'tables' => $tables]);
    }

    /** Results of one team, or of all of them */
    public function list(Request $request)
    {
        $filters = $request->validate(['team' => 'nullable|integer']);
        ['event' => $event, 'categories' => $categories] = $scope = $this->scope($request);
        $teams = ($event ? $event->teams() : Team::outsideEvents()->orWhere('id', $filters['team'] ?? 0))->orderBy('name')->get();
        $championships = $event ? $categories->modelKeys() : null;
        $selected = isset($filters['team']) && $teams->contains($filters['team'])
            ? Team::with('category')->withRecord($championships)->find($filters['team']) : null;
        if ($selected && $event) {
            // To be shown, never saved: its totals in this event
            $totals = Result::whereIn('category_id', $championships)->where('team_id', $selected->id)->withoutTiebreaks()->totals()->toBase()->first();
            foreach (Team::TOTALS as $column) {
                $selected->$column = (int) $totals?->$column;
            }
        }
        $results = Result::with(['team', 'category', 'game.team1', 'game.team2'])
            ->when($event, fn ($query) => $query->whereIn('category_id', $championships))
            ->when($selected, fn ($query) => $query->where('team_id', $selected->id), fn ($query) => $query->when(! $event, fn ($query) => $query->outsideEvents()))
            ->latest('id')
            ->paginate(20)
            ->withQueryString();

        return view('results.list', [...$scope, ...compact('results', 'teams', 'selected')]);
    }

    /** Ranking of the players by merit */
    public function players(Request $request)
    {
        $filters = $request->validate(['position' => ['nullable', Rule::in(Player::POSITIONS)]]);
        ['event' => $event, 'category' => $category, 'categories' => $categories] = $scope = $this->scope($request);
        $chosen = $category ? [$category->id] : ($event ? $categories->modelKeys() : null);
        $players = Player::with('team.category')
            ->withMerit($event ? $chosen : null)->ranked()
            ->when($chosen, fn ($query) => $query->whereIn('players.team_id', Team::inCategories($chosen)->select('id')), fn ($query) => $query->outsideEvents())
            ->when($filters['position'] ?? null, fn ($query, $position) => $query->where('position', $position))
            ->paginate(25)
            ->withQueryString();

        return view('results.players', [...$scope, 'players' => $players]);
    }

    /**
     * Whose results are shown: those of one event or, without it, those of the league. A championship
     * leads to its event, and a category from elsewhere is ignored.
     *
     * @return array{events: \Illuminate\Support\Collection, event: ?Tournament, category: ?Category, categories: \Illuminate\Support\Collection, names: \Illuminate\Support\Collection}
     */
    private function scope(Request $request): array
    {
        $filters = $request->validate(['event' => 'nullable|integer', 'category' => 'nullable|integer']);
        $category = isset($filters['category']) ? Category::findOrFail($filters['category']) : null;
        $event = isset($filters['event']) ? Tournament::findOrFail($filters['event']) : $category?->tournament;
        if ($category?->tournament_id !== $event?->id) {
            $category = null;
        }
        $categories = $event
            ? $event->categories->each->setRelation('tournament', $event)
            : Category::outsideEvents()->orderBy('name')->get();

        return [
            'events' => Tournament::latest('id')->get(['id', 'name', 'user_id']),
            'event' => $event,
            'category' => $category,
            'categories' => $categories,
            'names' => $categories->mapWithKeys(fn ($category) => [$category->id => $event ? $category->shortName() : $category->name]),
        ];
    }

    public function create(Request $request)
    {
        return view('results.create', $this->options($request));
    }

    public function store(Request $request)
    {
        $data = $this->validated($request);
        $result = DB::transaction(fn () => Result::create($data));

        return redirect()->route('results.show', $result)->with('success', __('Result created successfully.'));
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

        return redirect()->route('results.show', $result)->with('success', __('Result updated successfully.'));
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

        return redirect()->route('results.list')->with('success', __('Result deleted successfully.'));
    }

    /** The two results of a game change together, from the page of the game */
    private function toGame(Result $result)
    {
        return $result->game_id
            ? redirect()->route('games.show', $result->game_id)->with('info', __('This result belongs to a game. Change or delete it here.'))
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
        ], ['category_id.in' => __('Choose one of the categories you organise.')]);
    }
}
