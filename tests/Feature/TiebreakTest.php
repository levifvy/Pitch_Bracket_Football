<?php

namespace Tests\Feature;

use App\Models\Category;
use App\Models\Game;
use App\Models\Player;
use App\Models\Team;
use App\Models\Tournament;
use App\Models\User;
use App\Support\MatchSimulator;
use App\Support\Title;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Carbon;
use PHPUnit\Framework\Attributes\DataProvider;
use Tests\TestCase;

/**
 * Championships whose first teams end level, and how the title is decided.
 */
class TiebreakTest extends TestCase
{
    use RefreshDatabase;

    private User $user;

    private Tournament $event;

    private Category $category;

    /** @var array<string, Team> */
    private array $teams;

    protected function setUp(): void
    {
        parent::setUp();

        Carbon::setTestNow('2026-12-30 18:00:00');
        $this->user = User::factory()->create();
        $this->actingAs($this->user);
    }

    /** Everybody draws 0-0 but for these results: ['AB' => [2, 1]] */
    private function championship(int $teams, array $results = []): void
    {
        $this->event = Tournament::createFor($this->user, ['name' => 'Copa']);
        $this->category = (new Category(['name' => 'Copa: Liga']))->forceFill(['tournament_id' => $this->event->id, 'user_id' => $this->user->id, 'players_per_team' => 5, 'legs' => 1]);
        $this->category->save();
        foreach (array_slice(range('A', 'F'), 0, $teams) as $name) {
            $this->teams[$name] = Team::createFor($this->user, ['name' => $name, 'category_id' => $this->category->id]);
            Player::factory()->count(5)->create(['team_id' => $this->teams[$name]->id]);
        }
        $this->category->entrants()->attach(collect($this->teams)->pluck('id'));
        $names = array_keys($this->teams);
        $round = 0;
        foreach ($names as $i => $one) {
            foreach (array_slice($names, $i + 1) as $other) {
                $game = Game::forceCreate(['category_id' => $this->category->id, 'team1_id' => $this->teams[$one]->id, 'team2_id' => $this->teams[$other]->id, 'game_date' => now()->subDays(20 - $round), 'round' => ++$round]);
                [$home, $away] = $results[$one . $other] ?? [0, 0];
                $game->recordResult(['goals' => $home], ['goals' => $away]);
            }
        }
    }

    private function title(): Title
    {
        return new Title($this->category->fresh());
    }

    private function create(array $data = [])
    {
        return $this->post(route('championships.tiebreak', $this->category), ['game_date' => '2026-12-30 12:00', ...$data]);
    }

    private function tiebreak(): Game
    {
        return Game::where('is_tiebreak', true)->latest('id')->first();
    }

    private function penalties(Game $game, int $one, int $other)
    {
        return $this->post(route('games.penalties', $game), ['penalties1' => $one, 'penalties2' => $other]);
    }

    public function test_the_alphabet_does_not_choose_the_champion(): void
    {
        $this->championship(2);

        $this->assertNull($this->title()->champion);
        $this->assertTrue($this->title()->needsTiebreak());
        $this->get(route('events.show', $this->event))->assertOk()->assertSee(['Title undecided', 'Create tiebreak', 'Draw lots'])->assertDontSee('Champion:');

        $this->actingAs(User::factory()->create())->get(route('events.show', $this->event))->assertSee('Title undecided')->assertDontSee('Create tiebreak');
        $this->create()->assertForbidden();
        $this->post(route('championships.lots', $this->category))->assertForbidden();
    }

    public function test_points_and_goals_come_first(): void
    {
        // A has one more point than B, who beat it
        $this->championship(4, ['AB' => [0, 1], 'AC' => [2, 1], 'AD' => [1, 0], 'BC' => [1, 1], 'BD' => [1, 1]]);
        $this->assertSame(['A', 'points'], [$this->title()->champion->name, $this->title()->criterion]);
    }

    public function test_goal_difference_comes_before_the_matches_between_them(): void
    {
        $this->championship(3, ['AB' => [0, 1], 'AC' => [2, 0], 'BC' => [1, 2]]);
        $this->assertSame(['A', 'difference'], [$this->title()->champion->name, $this->title()->criterion]);
    }

    public function test_a_direct_win_decides_between_level_teams(): void
    {
        // Both have 6 points, 3 goals and a difference of +2
        $this->championship(4, ['AB' => [0, 1], 'AC' => [2, 0], 'AD' => [1, 0], 'BC' => [0, 1], 'BD' => [2, 0], 'CD' => [0, 0]]);
        $title = $this->title();
        [$first, $second] = [$title->table[0], $title->table[1]];
        $this->assertSame([[6, 2, 3], [6, 2, 3]], [[$first->points, $first->difference, $first->goals], [$second->points, $second->difference, $second->goals]]);
        $this->assertSame(['B', 'direct'], [$title->champion->name, $title->criterion]);
        $this->get(route('events.show', $this->event))->assertSee(['Champion: B', 'Decided by: matches between them.']);
        $this->assertSame('B', $this->event->fresh()->leaders()->sole()->name);
    }

    public function test_penalties_decide_a_tiebreak_without_changing_the_table(): void
    {
        $this->championship(2);
        $before = $this->title()->table->map->only('points', 'goals', 'played')->all();
        $this->create()->assertSessionHas('success');
        $game = $this->tiebreak();
        $this->create()->assertSessionHas('info');
        $this->assertSame(1, Game::where('is_tiebreak', true)->count());
        $this->get(route('games.show', $game))->assertOk()->assertSee('If it ends in a draw, there are penalties.')->assertDontSee('Save penalties');
        $this->penalties($game, 4, 3)->assertSessionHas('info');

        $player = Player::where('team_id', $game->team1_id)->first();
        $other = Player::where('team_id', $game->team2_id)->first();
        foreach ([$player, $other] as $who) {
            $this->post(route('games.events.store', $game), ['type' => 'goal', 'who' => "$who->team_id-$who->id", 'minute' => 5])->assertSessionHasNoErrors();
        }
        $this->post(route('games.clock', $game), ['action' => 'finish'])->assertRedirect(route('games.show', $game) . '#penalties');
        $this->get(route('games.show', $game))->assertSee('Save penalties');
        $this->get(route('events.show', $this->event))->assertSee(['Title undecided', 'the penalties are missing']);

        foreach ([[3, 3], [4, 0], [5, 2], [7, 5]] as $score) {
            $this->penalties($game, ...$score)->assertSessionHasErrorsIn('penalties', 'penalties1');
        }
        $this->assertNull($game->fresh()->penalties1);
        $this->penalties($game, 3, 4)->assertSessionHas('success');
        $title = $this->title();
        $this->assertSame([$game->team2_id, 'tiebreak'], [$title->champion->id, $title->criterion]);
        $this->assertSame($game->team2_id, $title->table->first()->id);
        $this->assertSame($before, $title->table->map->only('points', 'goals', 'played')->all());
        $this->assertSame(0, (int) $this->teams['A']->fresh()->goals);
        $this->assertSame(1, (int) $player->fresh()->newQuery()->withMerit([$this->category->id])->find($player->id)->goals);
        $this->get(route('games.show', $game))->assertSee('Penalties: 3–4.');
        $this->get(route('events.show', $this->event))->assertSee(['Champion:', '3–4']);
        $this->get(route('results.categories', ['event' => $this->event->id]))->assertOk();
        $this->get(route('results.list', ['event' => $this->event->id, 'team' => $this->teams['A']->id]))->assertOk()->assertViewHas('selected', fn ($team) => $team->goals === 0 && $team->played === 1);

        // A goal that is added later makes the penalties unnecessary
        $this->post(route('games.events.store', $game), ['type' => 'goal', 'who' => "$player->team_id-$player->id", 'minute' => 6])->assertSessionHasNoErrors();
        $this->assertNull($game->fresh()->penalties1);
        $this->assertSame($game->team1_id, $this->title()->champion->id);
    }

    public function test_the_date_of_a_tiebreak_is_checked(): void
    {
        $this->championship(2);
        $bag = 'tiebreak' . $this->category->id;
        $this->create(['game_date' => '2026-01-01 12:00'])->assertSessionHasErrorsIn($bag, 'game_date');
        $this->create(['game_date' => ''])->assertSessionHasErrorsIn($bag, 'game_date');
        $this->create(['extra_time' => 1])->assertSessionHasNoErrors();
        $this->assertTrue($this->tiebreak()->extra_time);

        $other = Team::createFor($this->user, ['name' => 'Z', 'category_id' => $this->category->id]);
        $this->put(route('games.update', $this->tiebreak()), ['category_id' => $this->category->id, 'team1_id' => $this->teams['A']->id, 'team2_id' => $other->id, 'game_date' => '2026-12-30 12:00'])->assertSessionHasErrors('category_id');
    }

    public function test_three_teams_play_until_one_is_left(): void
    {
        $this->championship(3);
        $this->create();
        $first = $this->tiebreak();
        $this->assertSame(1, Game::where('is_tiebreak', true)->count());
        $first->recordResult(['goals' => 2], ['goals' => 0]);
        $title = $this->title();
        $this->assertTrue($title->needsTiebreak());
        $this->assertEqualsCanonicalizing(collect($this->teams)->pluck('id')->diff([$first->team2_id])->values()->all(), $title->contenders->pluck('id')->all());

        $this->create(['game_date' => '2026-12-30 15:00'])->assertSessionHas('success');
        $final = $this->tiebreak();
        $final->recordResult(['goals' => 0], ['goals' => 1]);
        $this->assertSame($final->team2_id, $this->title()->champion->id);

        // Whoever had lost the first one wins it after all, so the final had the wrong team
        $first->fresh()->recordResult(['goals' => 0], ['goals' => 1]);
        $title = $this->title();
        $this->assertNull($title->champion);
        $this->assertSame([$final->id], $title->outdated->pluck('id')->all());
        $this->get(route('events.show', $this->event))->assertSee('some of its matches no longer count');
    }

    public function test_lots_are_drawn_once_and_only_count_for_that_tie(): void
    {
        $this->championship(2);
        $this->create();
        $this->post(route('championships.lots', $this->category))->assertSessionHas('success');
        $this->assertSame(0, Game::where('is_tiebreak', true)->count());
        $title = $this->title();
        $this->assertSame('lots', $title->criterion);
        $champion = $title->champion->id;
        $this->post(route('championships.lots', $this->category))->assertSessionHas('info');
        $this->create()->assertSessionHas('info');
        $this->assertSame($champion, $this->title()->champion->id);
        $this->get(route('events.show', $this->event))->assertSee(['Decided by: drawing of lots.', 'Drawn by ' . $this->user->name], false);

        $this->category->games()->first()->recordResult(['goals' => 1], ['goals' => 0]);
        $this->assertSame(['A', 'points'], [$this->title()->champion->name, $this->title()->criterion]);
    }

    public function test_lots_wait_for_a_match_that_has_started(): void
    {
        $this->championship(2);
        $this->create();
        $game = $this->tiebreak();
        $this->post(route('games.clock', $game), ['action' => 'start']);
        $this->post(route('championships.lots', $this->category))->assertSessionHas('error');

        // Without penalties it decides nothing, so there can be lots, and after them it's too late for penalties
        $this->post(route('games.clock', $game), ['action' => 'finish']);
        $this->post(route('championships.lots', $this->category))->assertSessionHas('success');
        $this->penalties($game, 5, 4)->assertSessionHas('error');
        $this->assertSame('lots', $this->title()->criterion);
    }

    #[DataProvider('shootOuts')]
    public function test_impossible_shoot_outs_are_rejected(int $one, int $other, bool $possible): void
    {
        $this->assertSame($possible, Game::possiblePenalties($one, $other));
        $this->assertSame($possible, Game::possiblePenalties($other, $one));
    }

    public static function shootOuts(): array
    {
        return [[3, 0, true], [4, 1, true], [5, 3, true], [5, 4, true], [1, 0, true], [12, 11, true], [4, 0, false], [5, 2, false], [7, 5, false], [6, 6, false], [0, 0, false]];
    }

    /** Every order of goals and misses, whichever team goes first, stopping once one can't be caught */
    public function test_the_possible_shoot_outs_are_all_that_can_be_reached(): void
    {
        $reached = [];
        $kick = function (array $goals, array $left, int $side) use (&$kick, &$reached) {
            if ($goals[0] > $goals[1] + $left[1] || $goals[1] > $goals[0] + $left[0]) {
                return $reached["$goals[0]-$goals[1]"] = true;
            }
            if ($left === [0, 0]) {
                // Sudden death goes on from here with a difference of one
                return $reached['level'] = true;
            }
            $left[$side]--;
            $kick($goals, $left, 1 - $side);
            $goals[$side]++;
            $kick($goals, $left, 1 - $side);
        };
        $kick([0, 0], [5, 5], 0);
        $kick([0, 0], [5, 5], 1);

        foreach (range(0, 5) as $one) {
            foreach (range(0, 5) as $other) {
                $this->assertSame(isset($reached["$one-$other"]), Game::possiblePenalties($one, $other), "$one-$other");
            }
        }
    }

    public function test_points_come_first_even_with_an_extra_match(): void
    {
        // A: 5 points in 3 matches. B: 4 in 2
        $this->championship(3, ['AC' => [1, 0], 'BC' => [1, 0]]);
        $extra = Game::create(['category_id' => $this->category->id, 'team1_id' => $this->teams['A']->id, 'team2_id' => $this->teams['C']->id, 'game_date' => now()->subDay()]);
        $extra->recordResult(['goals' => 0], ['goals' => 0]);
        $this->assertSame(['A', 'points'], [$this->title()->champion->name, $this->title()->criterion]);
        $this->assertSame('A', $this->event->fresh()->leaders()->sole()->name);
        // Between championships it's the average, and B has a better one
        $this->assertSame('B', $this->event->fresh()->standings()->first()->name);
    }

    public function test_a_tiebreak_counts_only_against_its_own_championship(): void
    {
        $this->championship(2);
        $this->create();
        // B wins it, so its table is B, A
        $game = $this->tiebreak();
        $game->recordResult(['goals' => (int) ($game->team1_id === $this->teams['B']->id)], ['goals' => (int) ($game->team2_id === $this->teams['B']->id)]);
        $other = (new Category(['name' => 'Copa: Otra']))->forceFill(['tournament_id' => $this->event->id, 'user_id' => $this->user->id, 'players_per_team' => 5, 'legs' => 1]);
        $other->save();
        $teams = array_map(fn ($name) => Team::createFor($this->user, ['name' => $name, 'category_id' => $other->id]), ['AA', 'AB']);
        $other->entrants()->attach(collect($teams)->pluck('id'));
        Game::create(['category_id' => $other->id, 'team1_id' => $teams[0]->id, 'team2_id' => $teams[1]->id, 'game_date' => now()->subDay()])->recordResult(['goals' => 0], ['goals' => 0]);

        // By name: A, AA, AB, B. The places of A and B are still theirs, but B goes first
        $this->assertSame(['B', 'AA', 'AB', 'A'], $this->event->fresh()->standings()->pluck('name')->all());
    }

    public function test_simulated_shoot_outs_are_possible(): void
    {
        $shootOut = new \ReflectionMethod(MatchSimulator::class, 'penalties');
        for ($i = 0; $i < 500; $i++) {
            [$one, $other] = $shootOut->invoke(new MatchSimulator);
            $this->assertTrue(Game::possiblePenalties($one, $other), "$one-$other");
        }
    }

    public function test_the_simulator_breaks_ties_and_reset_forgets_them(): void
    {
        $this->championship(6);
        $simulated = app(MatchSimulator::class)->play($this->event, true);
        $this->assertGreaterThanOrEqual(5, $simulated);
        $this->assertSame('tiebreak', $this->title()->criterion);
        foreach (Game::where('is_tiebreak', true)->get() as $game) {
            $this->assertNotNull($game->winnerId());
            $this->assertTrue($game->played_at->isPast());
        }

        $this->delete(route('events.reset', $this->event))->assertSessionHas('success');
        $this->assertSame([0, 15], [Game::where('is_tiebreak', true)->count(), Game::count()]);
        $this->assertFalse($this->title()->over);
    }

    public function test_simulated_extra_time(): void
    {
        $this->championship(2);
        $this->create(['extra_time' => 1]);
        $game = $this->tiebreak();
        for ($i = 0; $i < 40; $i++) {
            app(MatchSimulator::class)->play($this->event, false);
            $game = $game->fresh();
            $this->assertNotNull($game->winnerId());
            $this->assertContains($game->playedSeconds(), [2400, 3200]);
            $game->hasPenalties() && $this->assertSame(3200, $game->playedSeconds());
            $game->clearResult();
            $game->events()->delete();
            $game->forceFill(['started_at' => null, 'breaks' => null])->save();
        }
    }
}
