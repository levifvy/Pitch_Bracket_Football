<?php

namespace Tests\Feature;

use App\Models\Category;
use App\Models\Game;
use App\Models\GameEvent;
use App\Models\Player;
use App\Models\Team;
use App\Models\User;
use App\Support\Scoreboard;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Carbon;
use Tests\TestCase;

class GameScreenTest extends TestCase
{
    use RefreshDatabase;

    private User $user;

    private Category $category;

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
        $this->category = Category::createFor($this->user, ['name' => 'Senior']);
        [$this->home, $this->away] = array_map(fn ($name) => Team::createFor($this->user, ['name' => $name, 'category_id' => $this->category->id]), ['Locales', 'Visitantes']);
        $this->ana = Player::factory()->create(['team_id' => $this->home->id, 'name' => 'Ana']);
        $this->eva = Player::factory()->create(['team_id' => $this->away->id, 'name' => 'Eva']);
        $this->game = Game::create(['category_id' => $this->category->id, 'team1_id' => $this->home->id, 'team2_id' => $this->away->id, 'game_date' => now(), 'venue' => 'Campo Norte']);
    }

    private function log(string $type, Player|Team $who): GameEvent
    {
        $event = new GameEvent(['type' => $type, 'team_id' => $who instanceof Player ? $who->team_id : $who->id, 'player_id' => $who instanceof Player ? $who->id : null, 'happened_at' => now()]);
        $this->game->changeEvents(fn () => $this->game->events()->save($event));

        return $event;
    }

    private function state(): array
    {
        return $this->getJson(Scoreboard::url($this->game, 'games.screen.data'))->assertOk()->json();
    }

    public function test_the_monitor_needs_the_link_but_no_account(): void
    {
        $this->get(Scoreboard::url($this->game))->assertOk()->assertSee('Locales')->assertSee('Visitantes')->assertSee('Senior, Campo Norte');
        $this->assertGuest();

        $this->get(route('games.screen', $this->game))->assertForbidden();
        $this->get(route('games.screen.data', $this->game))->assertForbidden();
        $other = Game::create([...$this->game->only('category_id', 'team1_id', 'team2_id'), 'game_date' => now()->addDay()]);
        $this->get(str_replace("games/{$this->game->id}/", "games/$other->id/", Scoreboard::url($this->game)))->assertForbidden();
    }

    public function test_only_whoever_runs_the_match_is_given_the_link(): void
    {
        $this->actingAs($this->user)->get(route('games.show', $this->game))->assertOk()->assertSee(Scoreboard::url($this->game));
        $this->actingAs(User::factory()->create())->get(route('games.show', $this->game))->assertOk()->assertDontSee('/screen');
    }

    public function test_it_follows_the_clock(): void
    {
        $state = $this->state();
        $this->assertSame([false, null, '18:00', 'Not started'], [$state['running'], $state['seconds'], $state['kickOff'], $state['status']]);

        $this->game->moveClock('start');
        $this->travel(150)->seconds();
        $state = $this->state();
        $this->assertSame([true, 150, null, 'In play'], [$state['running'], $state['seconds'], $state['kickOff'], $state['status']]);

        $this->game->moveClock('pause');
        $this->travel(10)->minutes();
        $state = $this->state();
        $this->assertSame([false, 150, 'Paused'], [$state['running'], $state['seconds'], $state['status']]);

        $this->game->moveClock('suspend', 'weather');
        $state = $this->state();
        $this->assertSame([false, 'Suspended', 'Reason: Bad weather.'], [$state['running'], $state['status'], $state['note']]);
    }

    public function test_it_says_what_happened_and_who_did_it(): void
    {
        $this->game->moveClock('start');
        $this->travel(150)->seconds();
        $goal = $this->log('goal', $this->ana);
        $this->log('foul', $this->eva);
        $this->log('own_goal', $this->eva);
        $this->log('staff_red_card', $this->away);

        $state = $this->state();
        $this->assertSame([2, 0], array_column($state['teams'], 'goals'));
        $this->assertSame([
            ['Goal', $this->ana->full_name, 0, 3],
            ['Foul', $this->eva->full_name, 1, 3],
            ['Own goal', $this->eva->full_name, 1, 3],
            ['Coach sent off', 'Coaching staff', 1, 3],
        ], array_map(fn ($event) => [$event['label'], $event['who'], $event['team'], $event['minute']], $state['events']));

        $this->game->changeEvents(fn () => $goal->annul('offside'));
        $state = $this->state();
        $this->assertSame([1, 0], array_column($state['teams'], 'goals'));
        $this->assertSame('Annulled: Offside', $state['events'][0]['annulled']);
    }

    public function test_players_sent_off_are_taken_away(): void
    {
        $this->game->moveClock('start');
        $this->assertSame([11, 11], array_column($this->state()['teams'], 'players'));

        $red = $this->log('red_card', $this->eva);
        $this->log('staff_red_card', $this->home);
        $this->assertSame([11, 10], array_column($this->state()['teams'], 'players'));
        $this->assertSame('10 players', $this->state()['teams'][1]['playersLabel']);

        $this->category->forceFill(['players_per_team' => 7])->save();
        $this->assertSame([7, 6], array_column($this->state()['teams'], 'players'));
        // They are still missing after the match
        $this->game->moveClock('finish');
        $this->game->refresh();
        $this->assertSame([7, 6], array_column($this->state()['teams'], 'players'));

        $this->game->changeEvents(fn () => $red->annul('mistake'));
        $this->assertSame([7, 7], array_column($this->state()['teams'], 'players'));
    }

    public function test_it_shows_how_the_match_ended(): void
    {
        $this->game->forceFill(['is_tiebreak' => true])->save();
        $this->game->moveClock('start');
        $this->travel(90)->minutes();
        $this->game->moveClock('finish');
        $this->game->refresh()->savePenalties(4, 3);

        $state = $this->state();
        $this->assertSame(['Full time', 5400, 'Penalties: 4–3. Locales wins.'], [$state['status'], $state['seconds'], $state['note']]);
    }

    public function test_the_link_keeps_the_language_it_was_made_in(): void
    {
        app()->setLocale('es');
        [$page, $data] = [Scoreboard::url($this->game), Scoreboard::url($this->game, 'games.screen.data')];
        app()->setLocale('en');

        $this->get($page)->assertOk()->assertSee('<html lang="es">', false);
        app()->setLocale('en');
        $this->getJson($data)->assertOk()->assertJsonPath('status', 'Sin empezar');
    }
}
