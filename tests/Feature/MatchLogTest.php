<?php

namespace Tests\Feature;

use App\Models\Category;
use App\Models\Game;
use App\Models\GameEvent;
use App\Models\Player;
use App\Models\Team;
use App\Models\User;
use Database\Seeders\DatabaseSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Carbon;
use Tests\TestCase;

class MatchLogTest extends TestCase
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

    private function clock(string $action)
    {
        return $this->post(route('games.clock', $this->game), ['action' => $action]);
    }

    private function log(string $type, Player|Team $who, ?int $minute = null)
    {
        $who = $who instanceof Player ? "$who->team_id-$who->id" : "$who->id-";

        return $this->post(route('games.events.store', $this->game), ['type' => $type, 'who' => $who, 'minute' => $minute]);
    }

    public function test_a_live_match_records_who_did_what_and_when(): void
    {
        $this->game->update(['game_date' => now()->addDays(3)]);
        $this->log('goal', $this->ana, 5)->assertSessionHasErrorsIn('event', 'minute');
        $this->clock('start')->assertSessionHas('success');
        $this->assertSame('live', $this->game->refresh()->status());
        $this->assertSame('2026-12-30 18:00:00', $this->game->game_date->toDateTimeString());
        $this->clock('start')->assertSessionHas('info');

        $this->travel(22)->minutes();
        $this->travel(10)->seconds();
        $this->log('goal', $this->ana)->assertSessionHasNoErrors()->assertRedirect(route('games.show', $this->game) . '#match-log');

        // The minutes don't count the half-time break
        $this->travelTo('2026-12-30 18:45:00');
        $this->clock('pause')->assertSessionHas('success');
        $this->get(route('games.show', $this->game))->assertOk()->assertSee('Resume');
        $this->travelTo('2026-12-30 19:00:00');
        $this->clock('resume')->assertSessionHas('success');
        $this->travelTo('2026-12-30 19:05:30');
        $this->log('foul', $this->eva);
        $this->log('red_card', $this->eva);

        $events = $this->game->refresh()->events;
        $this->assertSame(['2026-12-30 18:22:10', '2026-12-30 19:05:30', '2026-12-30 19:05:30'], $events->map(fn ($event) => $event->happened_at->toDateTimeString())->all());
        $this->assertSame([23, 51, 51], $events->map(fn ($event) => $this->game->minuteOf($event))->all());
        $this->get(route('games.show', $this->game))->assertOk()
            ->assertSeeInOrder(['Kick-off', "23'", 'Goal', $this->ana->full_name, '30 Dec 2026, 18:22:10', 'Clock paused', 'Play resumed', "51'", 'Foul', $this->eva->full_name], false);

        // Nothing counts until the match finishes
        $this->assertSame(0, $this->home->fresh()->score);
        $this->travelTo('2026-12-30 19:45:20');
        $this->clock('pause');
        $this->travelTo('2026-12-30 19:50:00');
        $this->clock('finish')->assertSessionHas('success');
        $this->assertSame('played', $this->game->refresh()->status());
        $this->assertSame(15, $this->home->fresh()->score);
        $this->assertDatabaseHas('player_stats', ['player_id' => $this->eva->id, 'fouls_commited' => 1, 'red_cards' => 1]);

        // 45 minutes, and 45:20 after a break of 15. The last pause doesn't count either
        $this->travel(3)->days();
        $this->assertSame(90 * 60 + 20, $this->game->playedSeconds());
        $this->get(route('games.show', $this->game))->assertOk()
            ->assertSeeInOrder(['01:30:20', '18:00:00', '19:50:00', 'Pause 1', '18:45:00', '19:00:00', '15:00', 'Pause 2', '19:45:20', '04:40', 'Full time, '], false)
            ->assertDontSee('value="finish"', false);
        $this->get(route('players.show', $this->ana))->assertSee("Goal 23' (18:22)");
        $this->clock('pause')->assertSessionHas('info');
        $this->clock('finish')->assertSessionHas('info');
    }

    public function test_the_time_is_always_the_real_one_during_the_match(): void
    {
        $this->clock('start');
        $this->travel(150)->seconds();
        $this->post(route('games.events.store', $this->game), ['type' => 'goal', 'who' => "{$this->home->id}-{$this->ana->id}", 'minute' => 1, 'happened_at' => '2026-12-30 18:00:10'])->assertSessionHasNoErrors();
        $this->assertSame('2026-12-30 18:02:30', GameEvent::sole()->happened_at->toDateTimeString());
        $this->get(route('games.show', $this->game))->assertOk()->assertDontSee('name="minute"', false)->assertDontSee('datetime-local');
    }

    public function test_the_result_is_what_the_log_adds_up_to(): void
    {
        $this->clock('start');
        $this->log('goal', $this->ana);
        $this->log('own_goal', $this->ana);
        $this->log('goal', $this->away)->assertSessionHasErrorsIn('event', 'who');
        $this->eva->delete();
        $this->log('goal', $this->away)->assertSessionHasNoErrors();

        $tally = $this->get(route('games.show', $this->game))->assertOk()->viewData('tally');
        $this->assertSame([1, 2], array_column($tally['teams'], 'goals'));
        $this->clock('finish');
        $this->assertSame([1, 2], [$this->game->refresh()->goalsOf($this->home->id), $this->game->goalsOf($this->away->id)]);
        $this->assertDatabaseHas('player_stats', ['player_id' => $this->ana->id, 'goals' => 1]);
        $this->assertSame(-1, $this->home->fresh()->match_results);
    }

    public function test_a_match_nobody_finished_and_one_that_goes_on(): void
    {
        $this->clock('start');
        $this->travel(9)->hours();
        $this->clock('pause')->assertSessionHas('info');
        $this->get(route('games.show', $this->game))->assertOk()->assertSee('Not finished');
        $this->clock('finish')->assertSessionHas('success');
        $this->assertSame(Game::MAX_HOURS * 3600, $this->game->refresh()->playedSeconds());

        // Without its result, a match goes on from where it finished
        $other = $this->game = Game::create([...$this->game->only('category_id', 'team1_id', 'team2_id'), 'game_date' => now()]);
        $this->clock('start');
        $this->travel(10)->minutes();
        $this->clock('finish');
        $this->travel(5)->minutes();
        $this->delete(route('games.result.destroy', $other));
        $this->assertTrue($other->refresh()->isPaused());
        $this->clock('resume');
        $this->travel(1)->minutes();
        $this->assertSame(11 * 60, $other->refresh()->playedSeconds());
    }

    public function test_the_time_stopped_and_the_kick_off_are_shown_right(): void
    {
        $this->clock('start');
        $this->log('goal', $this->ana);
        // Both in the same second
        $this->get(route('games.show', $this->game))->assertSeeInOrder(['Match log', 'Kick-off, ', 'Goal, ']);

        $this->travel(30)->minutes();
        $this->clock('pause');
        $this->travel(3)->days();
        $this->assertSame((Game::MAX_HOURS * 60 - 30) * 60, $this->game->refresh()->stoppedSeconds());
        $this->get(route('games.show', $this->game))->assertSee('3:30:00');
    }

    public function test_matches_without_clock_are_written_down_later(): void
    {
        $this->game->update(['game_date' => now()->subDay()]);
        $this->get(route('games.show', $this->game))->assertOk()->assertSee('Already played without the clock?')->assertSee('name="minute"', false);
        $this->log('goal', $this->ana)->assertSessionHasErrorsIn('event', 'minute');
        $this->log('goal', $this->ana, 12)->assertSessionHasNoErrors();
        $this->assertSame(12, $this->game->refresh()->minuteOf(GameEvent::sole()));
        $this->clock('finish')->assertSessionHas('success');
        $this->assertSame([1, null], [$this->game->refresh()->goalsOf($this->home->id), $this->game->finishedAt()]);
        $this->get(route('games.show', $this->game))->assertOk()->assertSee('Nobody used the clock');

        // What is added or deleted later changes the result too
        $this->log('own_goal', $this->eva, 30);
        $this->assertSame(2, $this->game->refresh()->goalsOf($this->home->id));
        $this->assertDatabaseHas('player_stats', ['player_id' => $this->eva->id, 'goals' => 0]);
        $this->delete(route('games.events.destroy', [$this->game, $this->game->events()->first()]))->assertSessionHas('event');
        $this->assertSame(1, $this->game->refresh()->goalsOf($this->home->id));
    }

    public function test_events_explain_a_result_that_was_written_by_hand(): void
    {
        $this->game->update(['game_date' => now()->subDay()]);
        $none = ['goals' => 0, 'fouls_commited' => 0, 'yellow_cards' => 0, 'red_cards' => 0];
        $this->game->recordResult([...$none, 'goals' => 2], $none, [$this->ana->id => ['rating' => 9]]);

        // Two of the three goals were already in the result
        foreach ([[2, 1], [2, 2], [3, 3]] as $i => $expected) {
            $this->log('goal', $this->ana, 10 + $i)->assertSessionHasNoErrors();
            $this->assertEquals($expected, [$this->game->refresh()->goalsOf($this->home->id), $this->ana->stats()->sole()->goals]);
        }
        $this->assertSame(9, $this->ana->stats()->sole()->rating);
        $this->assertSame(25, $this->home->fresh()->score);
    }

    public function test_events_added_after_the_match_respect_its_pauses(): void
    {
        $this->clock('start');
        $this->travelTo('2026-12-30 18:45:00');
        $this->clock('pause');
        $this->travelTo('2026-12-30 19:00:00');
        $this->clock('resume');
        $this->travelTo('2026-12-30 19:45:30');
        $this->clock('finish');

        $this->log('goal', $this->ana, 92)->assertSessionHasErrorsIn('event', 'minute');
        foreach ([1 => '18:00:00', 45 => '18:44:00', 46 => '19:00:00', 91 => '19:45:00'] as $minute => $time) {
            $this->log('goal', $this->ana, $minute)->assertSessionHasNoErrors();
            $event = GameEvent::latest('id')->first();
            $this->assertSame([$time, $minute], [$event->happened_at->format('H:i:s'), $this->game->refresh()->minuteOf($event)]);
        }
    }

    public function test_events_are_validated(): void
    {
        $stranger = Player::factory()->create(['team_id' => Team::createFor($this->user, ['name' => 'Otros', 'category_id' => $this->game->category_id])->id]);
        $this->clock('start');
        $this->travel(30)->minutes();

        $this->log('goal', $stranger)->assertSessionHasErrorsIn('event', 'who');
        $this->post(route('games.events.store', $this->game), ['type' => 'goal', 'who' => $this->home->id . '-' . $this->eva->id])->assertSessionHasErrorsIn('event', 'who');
        $this->log('corner', $this->ana)->assertSessionHasErrorsIn('event', 'type');
        $this->assertDatabaseCount('game_events', 0);

        $this->log('yellow_card', $this->ana);
        $this->travel(5)->minutes();
        $this->log('yellow_card', $this->ana)->assertSessionHas('event', fn ($text) => str_contains($text, 'red card has been added too'));
        $this->log('yellow_card', $this->ana)->assertSessionHasErrorsIn('event', 'type');
        $this->log('red_card', $this->ana)->assertSessionHasErrorsIn('event', 'type');
        $this->travel(1)->minutes();
        $this->log('foul', $this->ana)->assertSessionHasErrorsIn('event', 'who');

        // With events, the match can't be reset, moved or given other teams
        $this->clock('reset')->assertSessionHas('info');
        $data = ['category_id' => $this->game->category_id, 'team1_id' => $this->home->id, 'team2_id' => $this->away->id, 'game_date' => '2026-12-30T18:00'];
        $this->put(route('games.update', $this->game), [...$data, 'venue' => 'Campo 1'])->assertSessionHasNoErrors();
        $this->put(route('games.update', $this->game), [...$data, 'game_date' => '2026-12-30T17:00'])->assertSessionHasErrors('game_date');
        $this->put(route('games.update', $this->game), [...$data, 'team2_id' => $stranger->team_id])->assertSessionHasErrors('category_id');

        // Once it has finished, the order between what happened matters too
        $this->clock('finish');
        $this->log('foul', $this->eva, 20);
        $this->log('red_card', $this->eva, 10)->assertSessionHasErrorsIn('event', 'minute');
        $this->log('red_card', $this->eva, 20)->assertSessionHasNoErrors();
        $this->log('foul', $this->eva, 25)->assertSessionHasErrorsIn('event', 'who');
        $this->log('foul', $this->eva, 5)->assertSessionHasNoErrors();
    }

    public function test_only_whoever_saves_the_result_changes_the_log(): void
    {
        $this->clock('start');
        $this->log('goal', $this->ana);
        $event = GameEvent::sole();
        $other = Game::create([...$this->game->only('category_id', 'team1_id', 'team2_id'), 'game_date' => now()->subWeek()]);
        $this->delete(route('games.events.destroy', [$other, $event]))->assertNotFound();

        $this->actingAs(User::factory()->create());
        $this->clock('pause')->assertForbidden();
        $this->log('goal', $this->ana)->assertForbidden();
        $this->delete(route('games.events.destroy', [$this->game, $event]))->assertForbidden();
        $this->get(route('games.show', $this->game))->assertOk()->assertSee($this->ana->full_name)->assertDontSee('What happened?');
        $this->assertModelExists($event);

        // Deleting the player keeps the goal
        $this->ana->delete();
        $this->assertNull($event->fresh()->player_id);
        $this->get(route('games.show', $this->game))->assertOk()->assertSee('unknown player');
    }

    public function test_the_example_data_matches_its_log(): void
    {
        $this->seed(DatabaseSeeder::class);

        foreach (Game::has('events')->with('results', 'events')->get() as $game) {
            foreach ($game->tally()['teams'] as $teamId => $stats) {
                $this->assertEquals($stats, $game->results->firstWhere('team_id', $teamId)->only(array_keys($stats)));
            }
        }
    }
}
