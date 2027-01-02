<?php

namespace App\Http\Controllers;

use App\Models\Category;
use App\Models\Game;
use App\Models\Player;
use App\Models\Team;
use App\Models\Tournament;
use Illuminate\Http\Request;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\Cookie;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Gate;
use Illuminate\Validation\Rule;
use Illuminate\Validation\ValidationException;

class GameController extends Controller
{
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
            ->when($filters['category'] ?? null, fn ($query, $id) => $query->where('category_id', $id), fn ($query) => $query->outsideEvents())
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
        // Nobody locks what isn't theirs. It's checked again afterwards, because it may have changed
        $event = $this->eventOf($this->validated($request));
        $game = DB::transaction(function () use ($request, $event) {
            if ($event) {
                Tournament::lock($event);
            }
            $this->lockTeams($request);

            return Game::create($this->withoutClash($this->validated($request)));
        });

        return redirect()->route('games.show', $game)->with('success', __('Game created successfully.'));
    }

    public function show(Game $game)
    {
        $game->load(['team1', 'team2', 'category', 'results', 'playerStats', 'events.player', 'events.team']);
        $stats = $game->playerStats->keyBy('player_id');
        $tally = $game->tally();
        $played = $game->teamsOfPlayers([]);

        // Whoever played keeps their place in that match, even if they have changed team since
        $squads = collect([$game->team1_id, $game->team2_id])->mapWithKeys(fn ($teamId) => [
            $teamId => Player::where(fn ($query) => $query->where('team_id', $teamId)->whereNotIn('id', $played->keys()))
                ->orWhereIn('id', $played->filter(fn ($id) => $id === $teamId)->keys())
                ->orderBy('name')->orderBy('last_name')->get(),
        ]);

        return view('games.show', compact('game', 'stats', 'squads', 'tally'));
    }

    public function edit(Request $request, Game $game)
    {
        Gate::authorize('manage', $game);

        return view('games.edit', ['game' => $game, ...$this->options($request)]);
    }

    public function update(Request $request, Game $game)
    {
        Gate::authorize('manage', $game);
        $event = $this->eventOf($this->validated($request));
        $game->locked(function () use ($request, $game) {
            $this->lockTeams($request);
            // Somebody may have just started it or saved its result
            $this->change($request, $game->refresh());
        }, array_filter([$event]));

        return redirect()->route('games.show', $game)->with('success', __('Game updated successfully.'));
    }

    private function change(Request $request, Game $game): void
    {
        $game->fill($this->withoutClash($this->validated($request), $game));

        if ($game->is_tiebreak && $game->isDirty(['category_id', 'team1_id', 'team2_id'])) {
            throw ValidationException::withMessages(['category_id' => __('The category and the teams of a tiebreak can\'t change.')]);
        }
        if ($game->isPlayed() && $game->isDirty(['category_id', 'team1_id', 'team2_id'])) {
            throw ValidationException::withMessages(['category_id' => __('This game already has a result. Delete the result before changing its category or teams.')]);
        }
        if ($game->isDirty(['category_id', 'team1_id', 'team2_id']) && ($game->started_at || $game->events()->exists())) {
            throw ValidationException::withMessages(['category_id' => __('This match has already started, so its category and teams can\'t change.')]);
        }
        if ($game->isDirty('game_date') && $game->started_at) {
            throw ValidationException::withMessages(['game_date' => __('This match has already started, so its date can\'t change.')]);
        }
        // Without a clock, the minute of each event is counted from this date
        $events = $game->events()->pluck('happened_at');
        if ($game->isDirty('game_date') && $events->isNotEmpty() && ($game->game_date->gt($events->first()) || $game->game_date->copy()->addHours(Game::MAX_HOURS)->lt($events->last()))) {
            throw ValidationException::withMessages(['game_date' => __('The events in the match log must happen within the :hours hours after the kick-off.', ['hours' => Game::MAX_HOURS])]);
        }
        if ($game->isPlayed() && ! $game->hasStarted()) {
            throw ValidationException::withMessages(['game_date' => __('This game already has a result, so it can\'t be moved to the future.')]);
        }

        $game->save();
    }

    public function destroy(Game $game)
    {
        Gate::authorize('manage', $game);
        $game->whileLocked(fn () => $game->delete());

        return redirect()->route('games.index')->with('success', __('Game deleted successfully.'));
    }

    /** The one that the match goes to, if any. It's locked before anything else, as in whatever changes its matches in bulk */
    private function eventOf(array $data): ?int
    {
        return Category::whereKey($data['category_id'])->value('tournament_id');
    }

    /** Two requests can't give the same team matches that are too close: the second one waits and sees the first */
    private function lockTeams(Request $request): void
    {
        Team::whereKey([$request->integer('team1_id'), $request->integer('team2_id')])->orderBy('id')->lockForUpdate()->get('id');
    }

    private function options(Request $request): array
    {
        $categories = Category::openTo($request->user())->orderBy('name')->get();
        $teams = Team::with('championships')->inCategories($categories->modelKeys())->orderBy('name')->get();

        return compact('categories', 'teams');
    }

    private function validated(Request $request): array
    {
        $team = Rule::in(Team::inCategories([$request->integer('category_id')])->pluck('id'));

        return $request->validate([
            'category_id' => ['required', Rule::in(Category::openTo($request->user())->pluck('id'))],
            'team1_id' => ['required', 'integer', $team],
            'team2_id' => ['required', 'integer', 'different:team1_id', $team],
            'game_date' => 'required|date|after:2000-01-01|before:2100-01-01',
            'venue' => 'nullable|string|max:255',
        ], [
            'category_id.in' => __('Choose a category that you organise or that has no organiser.'),
            'team1_id.in' => __('The local team must belong to the category.'),
            'team2_id.in' => __('The visiting team must belong to the category.'),
            'team2_id.different' => __('A team can\'t play against itself.'),
        ]);
    }

    /** Only once its teams are locked: until then their other matches may change */
    private function withoutClash(array $data, ?Game $game = null): array
    {
        $date = Carbon::parse($data['game_date']);
        $teams = [$data['team1_id'], $data['team2_id']];
        if (Game::whereKeyNot($game?->id)->clashing($date, $teams)->exists()) {
            throw ValidationException::withMessages(['game_date' => __('One of the teams has another game less than :hours hours apart.', ['hours' => Game::HOURS_BETWEEN_GAMES])]);
        }

        return $data;
    }
}
