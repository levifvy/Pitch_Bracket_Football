<?php

namespace App\Http\Controllers;

use App\Models\Category;
use App\Models\Team;
use App\Models\Tournament;
use App\Support\TournamentBuilder;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Gate;
use Illuminate\Validation\Rule;
use Illuminate\Validation\ValidationException;

class TeamController extends Controller
{
    public function index(Request $request)
    {
        $filters = $request->validate(['q' => 'nullable|string|max:100', 'category' => 'nullable|integer']);
        $teams = Team::with('category')
            ->search($filters['q'] ?? null)
            ->when($filters['category'] ?? null, fn ($query, $id) => $query->inCategories([$id]), fn ($query) => $query->outsideEvents())
            ->orderBy('name')
            ->paginate(24)
            ->withQueryString();
        $categories = Category::orderBy('name')->get();

        return view('teams.index', compact('teams', 'categories'));
    }

    public function create(Request $request)
    {
        return view('teams.create', [
            'categories' => $this->categories(),
            'championships' => Category::openToTeams($request->user())->orderBy('name')->get(),
        ]);
    }

    public function store(Request $request, TournamentBuilder $builder)
    {
        $data = $this->validated($request);
        $championship = $request->validate(
            ['championship_id' => ['nullable', Rule::in(Category::openToTeams($request->user())->pluck('id'))]],
            ['championship_id.in' => __('Choose a championship that you organise and that has room for another team.')],
        )['championship_id'] ?? null;

        $event = $championship ? Category::whereKey($championship)->value('tournament_id') : null;

        $team = DB::transaction(function () use ($request, $data, $championship, $event, $builder) {
            if ($event) {
                Tournament::lock($event);
            }
            $team = Team::createFor($request->user(), $data);
            if ($championship) {
                $builder->addTeams(Category::whereKey($championship)->lockForUpdate()->first(), collect([$team]));
            }

            return $team;
        });
        $team->saveImage($request);

        return redirect()->route('teams.show', $team)->with('success', __('Team created successfully.'));
    }

    public function show(Request $request, string $slug)
    {
        $team = Team::with(['category', 'championships.tournament'])->withRecord()->where('slug', $slug)->firstOrFail();
        $games = $team->games()->with(['team1', 'team2', 'category', 'results'])->latest('game_date')->take(10)->get();
        $players = $team->players()->withMerit()->ranked()->get();

        $available = $request->user()
            ? Category::openToTeams($request->user())->whereNotIn('id', $team->championships->modelKeys())->orderBy('name')->get()
            : collect();

        return view('teams.show', compact('team', 'games', 'players', 'available'));
    }

    public function edit(Team $team)
    {
        Gate::authorize('manage', $team);

        return view('teams.edit', ['team' => $team, 'categories' => $this->categories($team)]);
    }

    public function update(Request $request, Team $team)
    {
        Gate::authorize('manage', $team);
        $team->fill($this->validated($request, $team));

        if ($team->isDirty('category_id') && $team->games()->where('category_id', $team->getOriginal('category_id'))->exists()) {
            throw ValidationException::withMessages(['category_id' => __('This team has games in its category, so it can\'t change to another one.')]);
        }

        // The slug doesn't change, so links to the team keep working
        $old = $team->getOriginal('category_id');
        DB::transaction(function () use ($team, $old) {
            $team->save();
            $team->results()->where('category_id', $old)->update(['category_id' => $team->category_id]);
        });
        $team->saveImage($request);

        return redirect()->route('teams.show', $team)->with('success', __('Team updated successfully.'));
    }

    public function destroy(Team $team)
    {
        Gate::authorize('manage', $team);

        // Deleting a team deletes its games, which belong to the organiser and change the rivals' scores
        if (Team::playForOthers([$team->id], auth()->user())) {
            return back()->with('error', __('This team has games that somebody else organises, so only an administrator can delete it.'));
        }

        DB::transaction(fn () => $team->delete());

        return redirect()->route('teams.index')->with('success', __('Team deleted successfully.'));
    }

    /** Championships have their own way in, so only the one that the team already has as its category is listed */
    private function categories(?Team $team = null)
    {
        return Category::outsideEvents()->orWhere('id', $team?->category_id)->orderBy('name')->get();
    }

    private function validated(Request $request, ?Team $team = null): array
    {
        return $request->validate([
            'category_id' => ['required', 'integer', Rule::in($this->categories($team)->modelKeys())],
            'name' => ['required', 'string', 'max:50', Rule::unique('teams')->ignore($team)],
            'description' => [$team?->category->tournament_id ? 'nullable' : 'required', 'string', 'min:10', 'max:2000'],
            ...Team::imageRules(),
        ], attributes: ['name' => __('team name'), 'category_id' => __('category')]);
    }
}
