<?php

namespace App\Support;

use App\Models\Category;
use App\Models\Game;
use App\Models\Team;
use App\Models\Tournament;
use Illuminate\Support\Collection;

/**
 * The table of a championship and who wins it. Nothing of this is saved but the drawing of lots: if a
 * result changes, so does the title.
 */
class Title
{
    /** What puts one team above another, in this order */
    public const CRITERIA = [
        'points' => 'points',
        'difference' => 'goal difference',
        'goals' => 'goals scored',
        'direct' => 'matches between them',
        'cards' => 'fewer cards',
        'tiebreak' => 'tiebreak',
        'lots' => 'drawing of lots',
    ];

    /** @var Collection<int, Team> Every team with its record, in order */
    public Collection $table;

    /** Whether every match of the calendar has been played */
    public bool $over;

    public ?Team $champion = null;

    public ?string $criterion = null;

    /** @var Collection<int, Team> Teams that can still win a championship that ended level */
    public Collection $contenders;

    /** @var Collection<int, Game> Tiebreak matches without a winner yet */
    public Collection $open;

    /** @var Collection<int, Game> Tiebreak matches that decide nothing, because the table or an earlier one changed */
    public Collection $outdated;

    public function __construct(public readonly Category $category)
    {
        $games = $category->games()->with('results')->orderBy('round')->orderBy('id')->get();
        [$tiebreaks, $league] = $games->partition('is_tiebreak');
        $this->over = $league->isNotEmpty() && $league->every->isPlayed();

        $teams = $category->table();
        foreach ($teams as $team) {
            $team->points = $team->wins * Tournament::WIN + $team->draws * Tournament::DRAW;
            $team->difference = $team->goals - $team->goals_against;
            $team->average = $team->played ? $team->points / $team->played : 0;
            $team->direct = $team->tiebreak = 0;
        }
        foreach ($teams->groupBy(fn ($team) => json_encode([$team->average, $team->difference, $team->goals])) as $level) {
            $this->compareDirectly($level, $league->filter->isPlayed());
        }
        $this->table = $teams->sort(self::compare(...))->values();

        $this->decide($tiebreaks);
        $this->table = $this->table->sort(self::compare(...))->values();
    }

    /**
     * Championships may have more or fewer matches, so between them what counts is the average. In the
     * same championship it gives the same order as the points, once a round is complete.
     */
    public static function compare(Team $a, Team $b): int
    {
        return [...self::record($b), $b->tiebreak, $a->name] <=> [...self::record($a), $a->tiebreak, $b->name];
    }

    private static function record(Team $team): array
    {
        return [$team->average, $team->difference, $team->goals, $team->direct, -$team->red_cards, -$team->yellow_cards];
    }

    /** What puts the first team above the second one, or null if only their names do */
    public static function criterion(Team $first, Team $second): ?string
    {
        foreach (array_map(null, self::record($first), self::record($second)) as $i => [$a, $b]) {
            if ($a != $b) {
                return ['points', 'difference', 'goals', 'direct', 'cards', 'cards'][$i];
            }
        }

        return $first->tiebreak === $second->tiebreak ? null : 'tiebreak';
    }

    /** Whether the title is tied and there is no match left that can decide it */
    public function needsTiebreak(): bool
    {
        return $this->over && ! $this->champion && $this->contenders->count() > 1 && $this->open->isEmpty();
    }

    /**
     * Teams that are level are ranked by a table of the matches between them. Those that are level there
     * too are compared again among themselves, until nothing separates them.
     */
    private function compareDirectly(Collection $teams, Collection $games): void
    {
        $groups = [$teams];
        for ($i = 0; $i < count($groups);) {
            $ids = $groups[$i]->pluck('id')->all();
            $own = $groups[$i]->count() < 2 ? collect() : $games->filter(fn ($game) => in_array($game->team1_id, $ids, true) && in_array($game->team2_id, $ids, true));
            $split = $groups[$i]->groupBy(function ($team) use ($own) {
                $points = $difference = $goals = 0;
                foreach ($own->filter(fn ($game) => in_array($team->id, [$game->team1_id, $game->team2_id], true)) as $game) {
                    $for = $game->goalsOf($team->id);
                    $against = $game->goalsOf($game->team1_id === $team->id ? $game->team2_id : $game->team1_id);
                    $points += [-1 => 0, 0 => Tournament::DRAW, 1 => Tournament::WIN][$for <=> $against];
                    $difference += $for - $against;
                    $goals += $for;
                }

                // Padded, so that they can be sorted as text
                return sprintf('%05d %05d %05d', $points, $difference + 50000, $goals);
            })->sortKeysDesc()->values();

            if ($split->count() === 1) {
                $i++;
            } else {
                array_splice($groups, $i, 1, $split->all());
            }
        }
        foreach ($groups as $place => $group) {
            $group->each(fn ($team) => $team->direct = -$place);
        }
    }

    private function decide(Collection $tiebreaks): void
    {
        $this->contenders = $this->open = collect();
        $this->outdated = $tiebreaks->values();
        $first = $this->table->first();
        if (! $this->over || ! $first) {
            return;
        }

        $tied = $this->contenders = $this->table->filter(fn ($team) => self::record($team) == self::record($first))->values();
        [$this->outdated, $current] = [collect(), $tiebreaks];
        foreach ($current as $game) {
            $teams = $this->contenders->whereIn('id', [$game->team1_id, $game->team2_id]);
            if ($teams->count() < 2) {
                $this->outdated->push($game);
            } elseif ($winner = $game->winnerId()) {
                $teams->firstWhere('id', $winner)->tiebreak++;
                $this->contenders = $this->contenders->reject(fn ($team) => $teams->contains($team) && $team->id !== $winner)->values();
            } else {
                $this->open->push($game);
            }
        }

        if ($this->contenders->count() === 1) {
            $this->champion = $this->contenders->first();
            $second = $this->table->get(1);
            $this->criterion = $tied->count() > 1 ? 'tiebreak' : ($second ? self::criterion($first, $second) : 'points');
        } elseif ($this->category->lots_team_id && $this->contenders->pluck('id')->sort()->values()->all() === $this->category->lots_teams) {
            // If the teams that are level have changed since, those lots are worth nothing
            $this->champion = $this->contenders->firstWhere('id', $this->category->lots_team_id);
            $this->criterion = 'lots';
            $this->open = collect();
        }
        if ($this->champion) {
            $this->champion->tiebreak += 100;
        }
    }
}
