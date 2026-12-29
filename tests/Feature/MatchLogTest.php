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

    private function log(string $type, Player|Team $who, ?string $time = null)
    {
        $who = $who instanceof Player ? "$who->team_id-$who->id" : "$who->id-";

        return $this->post(route('games.events.store', $this->game), ['type' => $type, 'who' => $who, 'happened_at' => $time]);
    }

    private function save(array $home = [], array $away = [], array $players = [])
    {
        $none = ['goals' => 0, 'fouls_commited' => 0, 'yellow_cards' => 0, 'red_cards' => 0];

        return $this->put(route('games.result.update', $this->game), ['home' => [...$none, ...$home], 'away' => [...$none, ...$away], 'players' => $players]);
    }

    public function test_a_live_match_records_who_did_what_and_when(): void
    {
        $this->game->update(['game_date' => now()->addDays(3)]);
        $this->log('goal', $this->ana)->assertSessionHasErrorsIn('event', 'happened_at');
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

        // Nothing counts until the result is saved
        $this->assertSame(0, $this->home->fresh()->score);
        $this->save(['goals' => 1], ['fouls_commited' => 1, 'red_cards' => 1], [
            $this->ana->id => ['played' => 1, 'goals' => 1, 'rating' => 8],
            $this->eva->id => ['played' => 1, 'fouls_commited' => 1, 'red_cards' => 1],
        ])->assertSessionHasNoErrors();
        $this->assertSame('played', $this->game->refresh()->status());
        $this->assertSame(15, $this->home->fresh()->score);
        $this->get(route('players.show', $this->ana))->assertSee("Goal 23' (18:22)");
        $this->clock('pause')->assertSessionHas('info');
    }

    public function test_the_result_must_match_the_log(): void
    {
        $this->clock('start');
        $this->log('goal', $this->ana);
        $this->log('own_goal', $this->ana);
        $this->log('goal', $this->away);

        $tally = $this->get(route('games.show', $this->game))->assertOk()->viewData('tally');
        $this->assertSame([1, 2], array_column($tally['teams'], 'goals'));

        $ana = [$this->ana->id => ['played' => 1, 'goals' => 1]];
        $this->save(['goals' => 1], ['goals' => 1], $ana)->assertSessionHasErrors('players');
        $this->save(['goals' => 1], ['goals' => 2])->assertSessionHasErrors('players');
        $this->assertFalse($this->game->refresh()->isPlayed());

        $this->save(['goals' => 1], ['goals' => 2], $ana)->assertSessionHasNoErrors();
        $this->assertDatabaseHas('player_stats', ['player_id' => $this->ana->id, 'goals' => 1]);
        $this->assertSame(-1, $this->home->fresh()->match_results);
    }

    public function test_events_added_later_explain_or_update_a_saved_result(): void
    {
        $this->game->update(['game_date' => now()->subDay()]);
        $this->save(['goals' => 2], [], [$this->ana->id => ['played' => 1, 'rating' => 9]]);
        $goals = fn () => [$this->game->refresh()->goalsOf($this->home->id), $this->ana->stats()->sole()->goals];
        $this->log('goal', $this->ana)->assertSessionHasErrorsIn('event', 'happened_at');

        // Two of the three goals were already in the result
        foreach ([[2, 1], [2, 2], [3, 3]] as $i => $expected) {
            $this->log('goal', $this->ana, "2026-12-29 18:1$i:00")->assertSessionHasNoErrors();
            $this->assertEquals($expected, $goals());
        }
        $this->assertSame(9, $this->ana->stats()->sole()->rating);
        $this->assertSame(25, $this->home->fresh()->score);

        $this->delete(route('games.events.destroy', [$this->game, $this->game->events()->first()]))->assertSessionHas('event');
        $this->assertEquals([2, 2], $goals());

        // Whoever hadn't been marked as a player took part after all
        $this->log('own_goal', $this->eva, '2026-12-29 18:30:00');
        $this->assertSame(3, $this->game->refresh()->goalsOf($this->home->id));
        $this->assertDatabaseHas('player_stats', ['player_id' => $this->eva->id, 'goals' => 0]);
    }

    public function test_events_are_validated(): void
    {
        $stranger = Player::factory()->create(['team_id' => Team::createFor($this->user, ['name' => 'Otros', 'category_id' => $this->game->category_id])->id]);
        $this->clock('start');
        $this->travel(30)->minutes();

        $this->log('goal', $stranger)->assertSessionHasErrorsIn('event', 'who');
        $this->post(route('games.events.store', $this->game), ['type' => 'goal', 'who' => $this->home->id . '-' . $this->eva->id])->assertSessionHasErrorsIn('event', 'who');
        $this->log('corner', $this->ana)->assertSessionHasErrorsIn('event', 'type');
        $this->log('goal', $this->ana, '2026-12-30 18:31:00')->assertSessionHasErrorsIn('event', 'happened_at');
        $this->log('goal', $this->ana, '2026-12-30 17:59:00')->assertSessionHasErrorsIn('event', 'happened_at');
        $this->assertDatabaseCount('game_events', 0);

        $this->log('yellow_card', $this->ana, '2026-12-30 18:10:00');
        $this->log('yellow_card', $this->ana, '2026-12-30 18:20:00')->assertSessionHas('event', fn ($text) => str_contains($text, 'red card too'));
        $this->log('yellow_card', $this->ana)->assertSessionHasErrorsIn('event', 'type');
        $this->log('red_card', $this->ana, '2026-12-30 18:15:00')->assertSessionHasErrorsIn('event', 'happened_at');
        $this->log('red_card', $this->ana, '2026-12-30 18:20:00')->assertSessionHasNoErrors();
        $this->log('foul', $this->ana, '2026-12-30 18:25:00')->assertSessionHasErrorsIn('event', 'who');
        $this->log('foul', $this->ana, '2026-12-30 18:05:00')->assertSessionHasNoErrors();

        // With events, the match can't be reset, moved or given other teams
        $this->clock('reset')->assertSessionHas('info');
        $data = ['category_id' => $this->game->category_id, 'team1_id' => $this->home->id, 'team2_id' => $this->away->id, 'game_date' => '2026-12-30T18:00'];
        $this->put(route('games.update', $this->game), [...$data, 'venue' => 'Campo 1'])->assertSessionHasNoErrors();
        $this->put(route('games.update', $this->game), [...$data, 'game_date' => '2026-12-30T17:00'])->assertSessionHasErrors('game_date');
        $this->put(route('games.update', $this->game), [...$data, 'team2_id' => $stranger->team_id])->assertSessionHasErrors('category_id');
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
        $this->get(route('games.show', $this->game))->assertOk()->assertSee($this->ana->full_name)->assertDontSee('Add to the log');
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
