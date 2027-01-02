<?php

namespace App\Http\Controllers;

use App\Models\Category;
use App\Models\Team;
use App\Models\Tournament;
use App\Support\TournamentBuilder;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Gate;
use Illuminate\Validation\Rule;

/**
 * Teams that enter a championship once it has been created, or leave it.
 */
class ChampionshipTeamController extends Controller
{
    /** From the page of the event: several teams enter one championship */
    public function store(Request $request, Category $category, TournamentBuilder $builder)
    {
        abort_unless($category->tournament_id, 404);
        Gate::authorize('manage', $category);
        $back = redirect()->to(route('events.show', $category->tournament_id) . "#championship-$category->id");
        $ids = array_unique($request->validate([
            'team_ids' => 'nullable|array|max:' . TournamentBuilder::MAX_TEAMS,
            'team_ids.*' => 'integer|exists:teams,id',
        ])['team_ids'] ?? []);

        return $ids ? $this->enter($category, $ids, $builder, $back) : $back->with('error', __('Choose at least one team to add.'));
    }

    /** From the page of the team: it enters one championship */
    public function enterTeam(Request $request, Team $team, TournamentBuilder $builder)
    {
        $id = $request->validate(['championship_id' => ['required', Rule::in(Category::openToTeams($request->user())->pluck('id'))]], [
            'championship_id.required' => __('Choose a championship.'),
            'championship_id.in' => __('Choose a championship that you organise and that has room for another team.'),
        ])['championship_id'];

        return $this->enter(Category::find($id), [$team->id], $builder, redirect()->route('teams.show', $team));
    }

    /** The organiser takes it out, or whoever manages the team withdraws it */
    public function destroy(Request $request, Category $category, Team $team, TournamentBuilder $builder)
    {
        abort_unless($category->entrants()->whereKey($team)->exists(), 404);
        abort_unless($request->user()->can('manage', $category) || $request->user()->can('manage', $team), 403);

        $error = DB::transaction(function () use ($category, $team, $builder) {
            Tournament::lock($category->tournament_id);
            Category::whereKey($category->id)->lockForUpdate()->first();
            $started = $team->games()->where('category_id', $category->id)
                ->where(fn ($query) => $query->whereNotNull('played_at')->orWhereNotNull('started_at')->orWhereHas('events'))->exists();
            if ($started || $team->results()->where('category_id', $category->id)->exists()) {
                return __(':name has already played in this championship. Delete its results first.', ['name' => $team->name]);
            }
            if ($category->entrants()->count() <= 2) {
                return __('A championship needs at least two teams.');
            }
            $builder->removeTeam($category, $team);
        });

        return redirect()->to(route('events.show', $category->tournament_id) . "#championship-$category->id")
            ->with(...$error ? ['error', $error] : ['success', __(':team is no longer in :championship.', ['team' => $team->name, 'championship' => $category->name])]);
    }

    private function enter(Category $category, array $ids, TournamentBuilder $builder, RedirectResponse $back): RedirectResponse
    {
        $result = DB::transaction(function () use ($category, $ids, $builder) {
            // The same order as for a tiebreak, so that neither waits for the other for ever
            Tournament::lock($category->tournament_id);
            Category::whereKey($category->id)->lockForUpdate()->first();
            $teams = Team::whereKey($ids)->whereDoesntHave('championships', fn ($query) => $query->whereKey($category->id))->get();
            if ($teams->isEmpty()) {
                return ['error', __('Already in this championship.')];
            }
            if ($category->entrants()->count() + $teams->count() > TournamentBuilder::MAX_TEAMS) {
                return ['error', __('A championship can have up to :count teams.', ['count' => TournamentBuilder::MAX_TEAMS])];
            }
            $builder->addTeams($category, $teams);

            return ['success', __(':teams added to :championship. The calendar has their matches.', ['teams' => $teams->pluck('name')->join(', ', ' ' . __('and') . ' '), 'championship' => $category->name])];
        }, 3);

        return $back->with(...$result);
    }
}
