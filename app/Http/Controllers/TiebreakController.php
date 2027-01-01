<?php

namespace App\Http\Controllers;

use App\Models\Category;
use App\Models\Game;
use App\Models\Tournament;
use App\Support\Title;
use App\Support\TournamentBuilder;
use Illuminate\Http\Request;
use Illuminate\Support\Arr;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Gate;
use Illuminate\Validation\ValidationException;

/**
 * Championships that end level: matches between the teams that are tied or, if they can't be played, lots.
 */
class TiebreakController extends Controller
{
    public function store(Request $request, Category $category, TournamentBuilder $builder)
    {
        $this->authorizeTitle($category);
        $data = $request->validateWithBag("tiebreak$category->id", [
            'game_date' => 'required|date|after:2000-01-01|before:2100-01-01',
            'extra_time' => 'nullable|boolean',
        ]);
        $date = Carbon::parse($data['game_date']);

        $created = DB::transaction(function () use ($category, $builder, $date, $data) {
            $title = $this->lockedTitle($category, true);
            if (! $title->needsTiebreak()) {
                return false;
            }
            $teams = $title->contenders->pluck('id')->all();
            $problem = match (true) {
                $date->lt($category->games()->max('game_date')) => __('The tiebreak can\'t be before the last match of the championship.'),
                Game::clashing($date, $teams)->exists() => __('One of the teams has another game less than :hours hours apart.', ['hours' => Game::HOURS_BETWEEN_GAMES]),
                default => null,
            };
            if ($problem) {
                throw ValidationException::withMessages(['game_date' => $problem])->errorBag("tiebreak$category->id");
            }
            $builder->addTiebreak($category, $title->contenders, $date, (bool) ($data['extra_time'] ?? false));

            return true;
        }, 3);

        return $this->back($category, ...$created ? ['success', __('The tiebreak is in the calendar.')] : ['info', __('There is no tie to break now.')]);
    }

    public function drawLots(Request $request, Category $category)
    {
        $this->authorizeTitle($category);

        return $this->back($category, ...DB::transaction(function () use ($request, $category) {
            $title = $this->lockedTitle($category);
            if (! $title->over || $title->champion || $title->contenders->count() < 2) {
                return ['info', __('There is no tie to break now.')];
            }
            [$played, $waiting] = $title->open->partition->isPlayed();
            if ($waiting->contains(fn ($game) => $game->started_at || $game->events()->exists())) {
                return ['error', __('A tiebreak match has already started. Finish it or delete it before drawing lots.')];
            }
            $waiting->each->delete();

            $champion = Arr::random($title->contenders->all());
            $category->forceFill([
                'lots_team_id' => $champion->id,
                'lots_teams' => $title->contenders->pluck('id')->sort()->values()->all(),
                'lots_at' => now(),
                'lots_by' => $request->user()->id,
            ])->save();

            return ['success', __(':team wins the title by lots.', ['team' => $champion->name])];
        }, 3));
    }

    private function authorizeTitle(Category $category): void
    {
        abort_unless($category->tournament_id, 404);
        Gate::authorize('manage', $category);
    }

    /** Two people can't break the same tie at once */
    private function lockedTitle(Category $category, bool $scheduling = false): Title
    {
        Tournament::lock($category->tournament_id, $scheduling);
        Category::whereKey($category->id)->lockForUpdate()->first();

        return new Title($category->refresh());
    }

    private function back(Category $category, string $type, string $message)
    {
        return redirect()->to(route('events.show', $category->tournament_id) . "#championship-$category->id")->with($type, $message);
    }
}
