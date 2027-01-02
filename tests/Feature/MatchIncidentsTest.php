<?php

namespace Tests\Feature;

use App\Models\Category;
use App\Models\Game;
use App\Models\GameEvent;
use App\Models\Player;
use App\Models\Team;
use App\Models\Tournament;
use App\Models\User;
use Illuminate\Database\Events\TransactionBeginning;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Event;
use PHPUnit\Framework\Attributes\DataProvider;
use Tests\TestCase;

/**
 * What goes wrong in a match: annulled goals, second yellow cards, suspensions and teams that don't turn up.
 */
class MatchIncidentsTest extends TestCase
{
    use RefreshDatabase;

    private User $user;

    private Team $home;

    private Team $away;

    private Player $ana;

    private Player $eva;

    private Game $game;

    protected function setUp(): void
    {
        parent::setUp();

        Carbon::setTestNow('2026-12-30 18:00:00');
        $this->user = User::factory()->create();
        $category = Category::createFor($this->user, ['name' => 'Senior']);
        [$this->home, $this->away] = array_map(fn ($name) => Team::createFor($this->user, ['name' => $name, 'category_id' => $category->id]), ['Locales', 'Visitantes']);
        $this->ana = Player::factory()->create(['team_id' => $this->home->id, 'name' => 'Ana']);
        $this->eva = Player::factory()->create(['team_id' => $this->away->id, 'name' => 'Eva']);
        $this->game = Game::create(['category_id' => $category->id, 'team1_id' => $this->home->id, 'team2_id' => $this->away->id, 'game_date' => now()]);
        $this->actingAs($this->user);
    }

    private function clock(string $action, array $data = [])
    {
        return $this->post(route('games.clock', $this->game), ['action' => $action, ...$data]);
    }

    private function log(string $type, Player|Team $who, array $data = [])
    {
        $who = $who instanceof Player ? "$who->team_id-$who->id" : "$who->id-";

        return $this->post(route('games.events.store', $this->game), ['type' => $type, 'who' => $who, ...$data]);
    }

    private function annul(GameEvent $event, string $reason = 'review')
    {
        return $this->patch(route('games.events.update', [$this->game, $event]), ['annulled' => 1, 'reason' => $reason]);
    }

    private function restore(GameEvent $event)
    {
        return $this->patch(route('games.events.update', [$this->game, $event]), ['annulled' => 0]);
    }

    private function forfeit(Team $loser, string $reason = 'no_show')
    {
        return $this->post(route('games.forfeit', $this->game), ['team' => $loser->id, 'reason' => $reason]);
    }

    private function goals(): array
    {
        $this->game = $this->game->fresh();

        return [$this->game->goalsOf($this->home->id), $this->game->goalsOf($this->away->id)];
    }

    public function test_an_annulled_goal_stays_in_the_log_but_does_not_count(): void
    {
        $this->clock('start');
        $this->travel(10)->minutes();
        $this->log('goal', $this->ana);
        $goal = GameEvent::sole();

        $this->patch(route('games.events.update', [$this->game, $goal]), ['annulled' => 1])->assertSessionHasErrorsIn('event', 'reason');
        $this->annul($goal, 'bad')->assertSessionHasErrorsIn('event', 'reason');
        $this->annul($goal, 'offside')->assertSessionHasNoErrors()->assertSessionHas('event');
        $page = $this->get(route('games.show', $this->game))->assertOk()->assertSee('Annulled: Offside')->assertSee('Make it count again');
        $this->assertSame([0, 0], array_column($page->viewData('tally')['teams'], 'goals'));

        $this->clock('finish');
        $this->assertSame([0, 0], $this->goals());

        // The result follows it after the match too
        $this->restore($goal)->assertSessionHasNoErrors();
        $this->assertSame([1, 0], $this->goals());
        $this->assertSame(15, $this->home->fresh()->score);
        $this->annul($goal);
        $this->annul($goal);
        $this->assertSame([0, 0], $this->goals());
        $this->assertSame(0, $this->home->fresh()->score);
        $this->get(route('players.show', $this->ana))->assertOk()->assertDontSee("Goal 11'");
    }

    public function test_the_second_yellow_card_is_also_a_red_one(): void
    {
        $this->clock('start');
        $this->log('yellow_card', $this->ana);
        $this->travel(5)->minutes();
        $this->log('yellow_card', $this->ana)->assertSessionHas('event', fn ($text) => str_contains($text, 'red card has been added'));
        $tally = fn () => $this->game->fresh()->tally()['teams'][$this->home->id];
        $this->assertSame([2, 1], [$tally()['yellow_cards'], $tally()['red_cards']]);

        // Without either of them, the player can go on
        $first = $this->game->events()->first();
        $this->annul($first, 'mistake');
        $this->assertSame([1, 0], [$tally()['yellow_cards'], $tally()['red_cards']]);
        $this->restore($first);
        $this->assertSame([2, 1], [$tally()['yellow_cards'], $tally()['red_cards']]);
        $this->assertDatabaseCount('game_events', 3);

        $this->annul($first);
        $this->travel(1)->minutes();
        $this->log('goal', $this->ana)->assertSessionHasNoErrors();
        $this->restore($first)->assertSessionHasErrorsIn('event', 'minute');
        $this->assertTrue($first->fresh()->isAnnulled());

        $this->delete(route('games.events.destroy', [$this->game, GameEvent::firstWhere('type', 'goal')]));
        $this->restore($first)->assertSessionHasNoErrors();
        $this->delete(route('games.events.destroy', [$this->game, $first]));
        $this->assertSame([1, 0], [$tally()['yellow_cards'], $tally()['red_cards']]);
    }

    public function test_a_direct_red_card_does_not_depend_on_the_yellow_ones(): void
    {
        $this->clock('start');
        $this->log('yellow_card', $this->ana);
        $this->log('red_card', $this->ana)->assertSessionHasNoErrors();
        $this->annul($this->game->events()->first());
        $this->assertSame(1, $this->game->fresh()->tally()['teams'][$this->home->id]['red_cards']);
    }

    public function test_what_was_forgotten_can_be_added_during_the_match(): void
    {
        $this->clock('start');
        $this->travel(30)->minutes();
        $this->log('foul', $this->ana, ['past_minute' => 12])->assertSessionHasNoErrors();
        $this->assertSame('18:11:00', GameEvent::sole()->happened_at->format('H:i:s'));
        $this->log('foul', $this->ana, ['past_minute' => 32])->assertSessionHasErrorsIn('event', 'minute');

        // The clock is stopped in minute 31, whatever the time is
        $this->clock('pause');
        $this->travel(10)->minutes();
        $this->log('foul', $this->ana, ['past_minute' => 35])->assertSessionHasErrorsIn('event', 'minute');
        $this->assertDatabaseCount('game_events', 1);
    }

    public function test_penalties_injuries_and_coaches(): void
    {
        $this->clock('start');
        $this->log('penalty_goal', $this->ana)->assertSessionHasNoErrors();
        $this->log('penalty_missed', $this->eva)->assertSessionHasNoErrors();
        $this->log('injury', $this->eva)->assertSessionHasNoErrors();
        $this->log('staff_red_card', $this->ana)->assertSessionHasErrorsIn('event', 'who');
        $this->log('staff_red_card', $this->away)->assertSessionHasNoErrors();
        $this->get(route('games.show', $this->game))->assertOk()->assertSee('Coach sent off, coaching staff')->assertSee('Penalty missed');
        $this->clock('finish');

        $this->assertSame([1, 0], $this->goals());
        $this->assertSame(0, $this->game->results->firstWhere('team_id', $this->away->id)->red_cards);
        $this->assertDatabaseHas('player_stats', ['player_id' => $this->ana->id, 'goals' => 1]);
        $this->assertDatabaseHas('player_stats', ['player_id' => $this->eva->id, 'goals' => 0, 'red_cards' => 0]);
    }

    public function test_a_suspended_match_goes_on_another_day(): void
    {
        $this->clock('suspend', ['reason' => 'weather'])->assertSessionHas('info');
        $this->clock('start');
        $this->travel(30)->minutes();
        $this->log('goal', $this->ana);
        $this->clock('suspend')->assertSessionHasErrorsIn('incident', 'reason');
        $this->clock('suspend', ['reason' => 'weather'])->assertSessionHas('success');
        $this->assertSame('suspended', $this->game->refresh()->status());

        $this->travel(3)->days();
        $this->get(route('games.show', $this->game))->assertOk()->assertSee('Match suspended (Bad weather)')->assertSee('Resume');
        $this->log('foul', $this->eva, ['minute' => 40])->assertSessionHasErrorsIn('event', 'minute');
        $this->log('foul', $this->eva, ['minute' => 20])->assertSessionHasNoErrors();
        $this->assertSame(30 * 60, $this->game->refresh()->playedSeconds());

        $this->clock('resume')->assertSessionHas('success');
        $this->assertSame('live', $this->game->refresh()->status());
        $this->travel(15)->minutes();
        $this->log('goal', $this->eva)->assertSessionHasNoErrors();
        $this->assertSame(46, $this->game->refresh()->minuteOf(GameEvent::latest('id')->first()));
        $this->clock('finish');
        $this->assertSame([1, 1], $this->goals());
        $this->assertSame([45 * 60, 0], [$this->game->playedSeconds(), $this->game->stoppedSeconds()]);
        $this->get(route('games.show', $this->game))->assertOk()->assertSee('(72:00:00)');
    }

    public function test_a_suspended_match_can_finish_as_it_was(): void
    {
        $this->clock('start');
        $this->travel(20)->minutes();
        $this->clock('pause');
        $this->travel(9)->hours();
        $this->clock('suspend', ['reason' => 'pitch'])->assertSessionHas('success');
        $this->travel(2)->days();
        $this->clock('finish')->assertSessionHas('success');
        $this->assertSame('2026-12-30 18:20:00', $this->game->refresh()->finishedAt()->toDateTimeString());
        $this->assertSame(20 * 60, $this->game->playedSeconds());
        $this->get(route('games.show', $this->game))->assertOk()->assertSee('Match suspended (Pitch or floodlights)')->assertDontSee('Play resumed');

        // Deleting its result leaves it as it was
        $this->delete(route('games.result.destroy', $this->game));
        $this->assertTrue($this->game->refresh()->isSuspended());
    }

    public function test_a_team_that_does_not_turn_up_loses(): void
    {
        $this->forfeit($this->away, 'bad')->assertSessionHasErrorsIn('incident', 'reason');
        $this->forfeit(Team::createFor($this->user, ['name' => 'Otros', 'category_id' => $this->game->category_id]))->assertSessionHasErrorsIn('incident', 'team');
        $this->forfeit($this->away)->assertSessionHas('success');
        $this->assertSame([3, 0], $this->goals());
        $this->assertSame([1, -1], [$this->home->fresh()->match_results, $this->away->fresh()->match_results]);
        $this->forfeit($this->home)->assertSessionHas('info');
        $this->get(route('games.show', $this->game))->assertOk()->assertSee('Match awarded: Visitantes loses.')->assertDontSee('Team that loses');

        $this->delete(route('games.result.destroy', $this->game));
        $this->assertNull($this->game->fresh()->forfeit_team_id);
        $this->assertSame(0, $this->home->fresh()->score);
    }

    public function test_a_match_can_be_awarded_during_it_or_after_it(): void
    {
        $this->clock('start');
        $this->travel(10)->minutes();
        $this->log('goal', $this->eva);
        $this->log('foul', $this->ana);
        $this->clock('finish');
        $this->assertSame([0, 1], $this->goals());

        $this->forfeit($this->away, 'ineligible')->assertSessionHas('success');
        $this->assertSame([3, 0], $this->goals());
        $this->assertSame(1, $this->game->results->firstWhere('team_id', $this->home->id)->fouls_commited);
        $this->assertDatabaseHas('player_stats', ['player_id' => $this->eva->id, 'goals' => 1]);

        // What is written down later doesn't change who won
        $this->log('goal', $this->eva, ['minute' => 3])->assertSessionHasNoErrors();
        $this->annul(GameEvent::firstWhere('type', 'goal'));
        $this->assertSame([3, 0], $this->goals());

        // Whoever was winning by more keeps their goals
        $this->game = Game::create([...$this->game->only('category_id', 'team1_id', 'team2_id'), 'game_date' => now()]);
        $this->clock('start');
        foreach (range(1, 4) as $goal) {
            $this->log('goal', $this->ana);
        }
        $this->forfeit($this->away, 'walked_off');
        $this->assertSame([4, 0], $this->goals());
        $this->assertSame('played', $this->game->status());
    }

    /** What somebody else does once the next request has read the match, but before it changes it */
    private function meanwhile(callable $change): void
    {
        $done = false;
        Game::retrieved(function () use (&$done, $change) {
            if (! $done) {
                $done = true;
                $change(Game::find($this->game->id));
            }
        });
    }

    public function test_the_reason_must_suit_what_is_annulled(): void
    {
        $this->clock('start');
        $this->log('foul', $this->ana);
        $this->annul(GameEvent::sole(), 'offside')->assertSessionHasErrorsIn('event', 'reason');
        $this->annul(GameEvent::sole(), 'referee')->assertSessionHasNoErrors();
    }

    public function test_the_red_card_of_two_yellow_ones_does_not_come_back_alone(): void
    {
        $this->clock('start');
        $this->log('yellow_card', $this->ana);
        $this->log('yellow_card', $this->ana);
        $this->annul($this->game->events()->first());
        $red = GameEvent::firstWhere('type', 'red_card');
        $this->restore($red)->assertSessionHasErrorsIn('event', 'type');
        $this->assertTrue($red->fresh()->isAnnulled());
    }

    public function test_a_match_that_went_on_another_day_can_be_edited(): void
    {
        $this->clock('start');
        $this->clock('suspend', ['reason' => 'weather']);
        $this->travel(3)->days();
        $this->clock('resume');
        $this->log('goal', $this->ana);
        $this->put(route('games.update', $this->game), [...$this->game->only('category_id', 'team1_id', 'team2_id'), 'game_date' => '2026-12-30T18:00', 'venue' => 'Campo 2'])->assertSessionHasNoErrors();
        $this->assertSame('Campo 2', $this->game->fresh()->venue);
    }

    public function test_saving_the_players_respects_an_award_made_meanwhile(): void
    {
        $this->clock('start');
        $this->log('goal', $this->eva);
        $this->clock('finish');
        $this->meanwhile(fn (Game $game) => $game->forfeit($this->away->id, 'ineligible'));
        $this->put(route('games.result.update', $this->game), ['players' => [$this->ana->id => ['played' => 1]]])->assertSessionHasNoErrors();
        $this->assertSame([3, 0], $this->goals());
    }

    public function test_the_players_must_belong_to_the_teams_as_they_are_now(): void
    {
        $this->clock('start');
        $this->clock('finish');
        $other = Team::createFor($this->user, ['name' => 'Otros', 'category_id' => $this->game->category_id]);
        $this->meanwhile(function (Game $game) use ($other) {
            $game->clearResult();
            $game->forceFill(['team2_id' => $other->id])->save();
            $game->recordResult(['goals' => 1], ['goals' => 0]);
        });
        $this->put(route('games.result.update', $this->game), ['players' => [$this->eva->id => ['played' => 1]]])->assertSessionHasErrors('players');
        $this->assertDatabaseCount('player_stats', 0);
    }

    public function test_a_match_started_meanwhile_keeps_its_date(): void
    {
        $this->meanwhile(fn (Game $game) => $game->moveClock('start'));
        $this->put(route('games.update', $this->game), [...$this->game->only('category_id', 'team1_id', 'team2_id'), 'game_date' => '2027-01-05T18:00'])->assertSessionHasErrors('game_date');
        $this->assertTrue($this->game->fresh()->isLive());
    }

    public function test_a_match_deleted_meanwhile_is_not_found(): void
    {
        $this->meanwhile(fn (Game $game) => $game->delete());
        $this->clock('start')->assertNotFound();
    }

    /** Resetting the event, its tiebreaks and its lots lock the event first, so they wait for this and this for them */
    public function test_whatever_changes_a_match_locks_its_event_first(): void
    {
        $event = Tournament::createFor($this->user, ['name' => 'Copa']);
        $this->game->category->forceFill(['tournament_id' => $event->id])->save();
        $league = Category::createFor($this->user, ['name' => 'Liga']);
        $entrant = Team::createFor($this->user, ['name' => 'Otros', 'category_id' => $this->game->category_id]);
        $match = [...$this->game->only('category_id', 'team1_id', 'team2_id'), 'game_date' => '2026-12-30T18:00'];
        $changes = [
            'edit' => fn () => $this->put(route('games.update', $this->game), [...$match, 'venue' => 'Campo 2'])->assertSessionHasNoErrors(),
            'new match' => fn () => $this->post(route('games.store'), [...$match, 'game_date' => '2027-01-02T18:00'])->assertSessionHasNoErrors(),
            'entry' => fn () => $this->post(route('championships.teams.store', $this->game->category_id), ['team_ids' => [$entrant->id]])->assertSessionHas('success'),
            'new team' => fn () => $this->post(route('teams.store'), ['name' => 'Nuevos', 'description' => 'Un equipo de prueba', 'category_id' => $league->id, 'championship_id' => $this->game->category_id])->assertSessionHasNoErrors(),
            'clock' => fn () => $this->clock('start'),
            'event' => fn () => $this->log('goal', $this->ana),
            'finish' => fn () => $this->clock('finish'),
            'players' => fn () => $this->put(route('games.result.update', $this->game), ['players' => []]),
            'award' => fn () => $this->forfeit($this->away),
            'delete' => fn () => $this->delete(route('games.result.destroy', $this->game)),
            'result' => fn () => Game::find($this->game->id)->recordResult(['goals' => 1], ['goals' => 0]),
            'penalties' => fn () => Game::find($this->game->id)->savePenalties(3, 2),
            'delete match' => fn () => $this->delete(route('games.destroy', $this->game))->assertSessionHas('success'),
        ];
        $first = $waiting = null;
        Event::listen(TransactionBeginning::class, function () use (&$waiting) {
            $waiting = true;
        });
        DB::listen(function ($query) use (&$first, &$waiting) {
            if ($waiting) {
                $first ??= $query->sql;
            }
        });
        foreach ($changes as $name => $change) {
            $first = $waiting = null;
            $change();
            // SQLite has no row locks, so its queries don't show them
            $lock = DB::getDriverName() === 'sqlite' ? '' : '.* for update$';
            $this->assertMatchesRegularExpression("/from [`\"]tournaments[`\"]$lock/", (string) $first, $name);
        }
    }

    #[DataProvider('changes')]
    public function test_a_match_moved_meanwhile_locks_the_event_it_is_in_now(string $change): void
    {
        [$old, $new] = array_map(function ($name) {
            $event = Tournament::createFor($this->user, ['name' => $name]);
            $category = (new Category(['name' => "$name: Liga"]))->forceFill(['tournament_id' => $event->id, 'user_id' => $this->user->id]);
            $category->save();
            $category->entrants()->attach([$this->home->id, $this->away->id]);

            return $category;
        }, ['Copa', 'Otra']);
        $this->game->forceFill(['category_id' => $old->id])->save();
        $this->meanwhile(fn (Game $game) => $game->forceFill(['category_id' => $new->id])->save());

        $locked = [];
        Event::listen(TransactionBeginning::class, function () use (&$locked) {
            $locked[] = [];
        });
        DB::listen(function ($query) use (&$locked) {
            if ($locked && preg_match('/^select \* from [`"]tournaments[`"] where [`"]tournaments[`"]\.[`"]id[`"] = \?/', $query->sql)) {
                $locked[array_key_last($locked)][] = $query->bindings[0];
            }
        });
        match ($change) {
            'edit' => $this->put(route('games.update', $this->game), ['category_id' => $old->id, 'team1_id' => $this->home->id, 'team2_id' => $this->away->id, 'game_date' => '2026-12-30T18:00'])->assertSessionHasNoErrors(),
            'delete' => $this->delete(route('games.destroy', $this->game))->assertSessionHas('success'),
            'clock' => $this->clock('start')->assertSessionHas('success'),
        };
        $this->assertContains($new->tournament_id, array_merge(...$locked));
    }

    public static function changes(): array
    {
        return [['edit'], ['delete'], ['clock']];
    }

    #[DataProvider('changes')]
    public function test_a_match_given_to_somebody_else_meanwhile_is_not_changed(string $change): void
    {
        $theirs = Category::createFor(User::factory()->create(), ['name' => 'Suya']);
        $this->meanwhile(fn (Game $game) => $game->forceFill(['category_id' => $theirs->id])->save());
        $response = match ($change) {
            'edit' => $this->put(route('games.update', $this->game), [...$this->game->only('category_id', 'team1_id', 'team2_id'), 'game_date' => '2026-12-30T18:00', 'venue' => 'Campo 2']),
            'delete' => $this->delete(route('games.destroy', $this->game)),
            'clock' => $this->clock('start'),
        };
        $response->assertForbidden();
        $game = $this->game->fresh();
        $this->assertSame([$theirs->id, null, null], [$game->category_id, $game->venue, $game->started_at]);
    }

    public function test_a_clash_that_is_over_by_the_time_it_is_checked_does_not_count(): void
    {
        $over = false;
        Event::listen(TransactionBeginning::class, function () use (&$over) {
            if (! $over) {
                $over = true;
                Game::whereKey($this->game->id)->update(['game_date' => '2027-02-01 18:00']);
            }
        });
        $match = [...$this->game->only('category_id', 'team1_id', 'team2_id'), 'game_date' => '2026-12-30T18:30'];
        $this->post(route('games.store'), $match)->assertSessionHasNoErrors();
        $this->post(route('games.store'), $match)->assertSessionHasErrors('game_date');
        $this->assertDatabaseCount('games', 2);
    }

    public function test_nobody_locks_an_event_that_is_not_theirs(): void
    {
        $event = Tournament::createFor($this->user, ['name' => 'Copa']);
        $this->game->category->forceFill(['tournament_id' => $event->id])->save();
        $match = [...$this->game->only('category_id', 'team1_id', 'team2_id'), 'game_date' => '2027-01-02T18:00'];
        $stranger = User::factory()->create();
        $own = Game::create([...$match, 'category_id' => Category::createFor($stranger, ['name' => 'Suya'])->id, 'game_date' => '2027-01-09 18:00']);
        $this->actingAs($stranger);

        $transactions = 0;
        Event::listen(TransactionBeginning::class, function () use (&$transactions) {
            $transactions++;
        });
        $events = [];
        DB::listen(function ($query) use (&$events) {
            if (preg_match('/^select .* from [`"]tournaments[`"]/', $query->sql)) {
                $events[] = $query->sql;
            }
        });
        $this->post(route('games.store'), $match)->assertSessionHasErrors('category_id');
        $this->put(route('games.update', $own), $match)->assertSessionHasErrors('category_id');
        $this->assertSame([0, []], [$transactions, $events]);
    }

    public function test_the_minute_follows_a_clock_moved_meanwhile(): void
    {
        $this->clock('start');
        $this->travel(10)->minutes();
        $this->clock('pause');
        $this->travel(20)->minutes();
        $this->clock('resume');
        $this->travel(10)->minutes();
        // The request still believes that the match was never stopped
        $breaks = $this->game->fresh()->breaks;
        Game::whereKey($this->game->id)->update(['breaks' => null]);
        $this->meanwhile(fn (Game $game) => $game->forceFill(['breaks' => $breaks])->save());
        $this->log('foul', $this->ana, ['past_minute' => 15])->assertSessionHasNoErrors();
        $this->assertSame(15, $this->game->fresh()->minuteOf(GameEvent::sole()));
    }

    public function test_only_whoever_saves_the_result_handles_incidents(): void
    {
        $this->clock('start');
        $this->log('goal', $this->ana);
        $goal = GameEvent::sole();
        $this->actingAs(User::factory()->create());

        $this->annul($goal)->assertForbidden();
        $this->forfeit($this->home)->assertForbidden();
        $this->clock('suspend', ['reason' => 'weather'])->assertForbidden();
        $this->get(route('games.show', $this->game))->assertOk()->assertDontSee('Annul')->assertDontSee('Award the match');
    }
}
