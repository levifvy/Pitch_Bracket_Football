<?php

namespace App\Http\Controllers;

use App\Models\Category;
use App\Models\Team;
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
            ->when($filters['category'] ?? null, fn ($query, $id) => $query->where('category_id', $id), fn ($query) => $query->outsideEvents())
            ->orderBy('name')
            ->paginate(24)
            ->withQueryString();
        $categories = Category::orderBy('name')->get();

        return view('teams.index', compact('teams', 'categories'));
    }

    public function create()
    {
        return view('teams.create', ['categories' => Category::orderBy('name')->get()]);
    }

    public function store(Request $request)
    {
        $team = Team::createFor($request->user(), $this->validated($request));
        $team->saveImage($request);

        return redirect()->route('teams.show', $team)->with('success', 'Team created successfully.');
    }

    public function show(string $slug)
    {
        $team = Team::with('category')->withRecord()->where('slug', $slug)->firstOrFail();
        $games = $team->games()->with(['team1', 'team2', 'category', 'results'])->latest('game_date')->take(10)->get();
        $players = $team->players()->withMerit()->ranked()->get();

        return view('teams.show', compact('team', 'games', 'players'));
    }

    public function edit(Team $team)
    {
        Gate::authorize('manage', $team);

        return view('teams.edit', ['team' => $team, 'categories' => Category::orderBy('name')->get()]);
    }

    public function update(Request $request, Team $team)
    {
        Gate::authorize('manage', $team);
        $team->fill($this->validated($request, $team));

        if ($team->isDirty('category_id') && $team->games()->exists()) {
            throw ValidationException::withMessages(['category_id' => 'This team has games in its category, so it can\'t change to another one.']);
        }

        // The slug doesn't change, so links to the team keep working
        DB::transaction(function () use ($team) {
            $team->save();
            $team->results()->update(['category_id' => $team->category_id]);
        });
        $team->saveImage($request);

        return redirect()->route('teams.show', $team)->with('success', 'Team updated successfully.');
    }

    public function destroy(Team $team)
    {
        Gate::authorize('manage', $team);

        // Deleting a team deletes its games, which belong to the organiser and change the rivals' scores
        if ($team->games()->exists() && Gate::denies('manage', $team->category)) {
            return back()->with('error', 'This team has games, so only the organiser of its category can delete it.');
        }

        DB::transaction(fn () => $team->delete());

        return redirect()->route('teams.index')->with('success', 'Team deleted successfully.');
    }

    private function validated(Request $request, ?Team $team = null): array
    {
        return $request->validate([
            'category_id' => 'required|integer|exists:categories,id',
            'name' => ['required', 'string', 'max:50', Rule::unique('teams')->ignore($team)],
            'description' => 'required|string|min:10|max:2000',
            ...Team::imageRules(),
        ], attributes: ['name' => 'team name', 'category_id' => 'category']);
    }
}
