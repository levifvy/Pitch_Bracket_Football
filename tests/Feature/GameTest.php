<?php

namespace Tests\Feature;

use App\Models\Category;
use App\Models\Game;
use App\Models\Player;
use App\Models\Result;
use App\Models\Team;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class GameTest extends TestCase
{
    use RefreshDatabase;

    private User $user;

    private Category $category;

    private Team $home;

    private Team $away;

    protected function setUp(): void
    {
        parent::setUp();

        $this->user = User::factory()->create();
        $this->category = Category::createFor($this->user, ['name' => 'Senior']);
        [$this->home, $this->away] = array_map($this->team(...), ['Locales', 'Visitantes']);
        $this->actingAs($this->user);
    }

    private function team(string $name): Team
    {
        return Team::createFor($this->user, ['name' => $name, 'category_id' => $this->category->id, 'description' => 'Equipo de prueba']);
    }

    private function gameData(array $overrides = []): array
    {
        return array_merge([
            'category_id' => $this->category->id,
            'team1_id' => $this->home->id,
            'team2_id' => $this->away->id,
            'game_date' => now()->subDay()->format('Y-m-d H:i'),
        ], $overrides);
    }

    private function saveResult(Game $game, array $home = [], array $away = [], array $players = []): void
    {
        $none = ['goals' => 0, 'fouls_commited' => 0, 'yellow_cards' => 0, 'red_cards' => 0];
        $game->refresh()->recordResult([...$none, ...$home], [...$none, ...$away], $players);
    }

    public function test_games_are_validated(): void
    {
        $other = Category::createFor($this->user, ['name' => 'Junior']);
        $url = route('games.store');

        $this->post($url, $this->gameData(['team2_id' => $this->home->id]))->assertSessionHasErrors('team2_id');
        $this->post($url, $this->gameData(['category_id' => $other->id]))->assertSessionHasErrors(['team1_id', 'team2_id']);
        $this->post($url, $this->gameData(['game_date' => 'mañana']))->assertSessionHasErrors('game_date');
        $this->assertDatabaseCount('games', 0);

        $this->post($url, $this->gameData())->assertSessionHasNoErrors()->assertRedirect(route('games.show', Game::sole()));

        // A team can't play twice at the same time, but editing a game doesn't clash with itself
        $third = $this->team('Terceros');
        $this->post($url, $this->gameData(['team1_id' => $third->id]))->assertSessionHasErrors('game_date');
        $this->put(route('games.update', Game::sole()), $this->gameData(['venue' => 'Campo 1']))->assertSessionHasNoErrors();
        $this->assertDatabaseHas('games', ['venue' => 'Campo 1']);
    }

    public function test_saving_a_result_twice_counts_once(): void
    {
        $game = Game::create($this->gameData());

        $this->saveResult($game, ['goals' => 1], ['goals' => 3, 'fouls_commited' => 4]);
        $this->saveResult($game, ['goals' => 2, 'yellow_cards' => 1], ['goals' => 1, 'fouls_commited' => 3]);

        $this->assertDatabaseCount('results', 2);
        // 2 * 5 - 1 * 3 + 10
        $this->assertDatabaseHas('teams', ['id' => $this->home->id, 'goals' => 2, 'fouls_received' => 3, 'match_results' => 1, 'score' => 17]);
        // 1 * 5 - 3 * 2 - 10
        $this->assertDatabaseHas('teams', ['id' => $this->away->id, 'goals' => 1, 'fouls_received' => 0, 'match_results' => -1, 'score' => -11]);

        $record = Team::withRecord()->find($this->home->id);
        $this->assertSame([1, 1, 0, 0, 1], [$record->played, $record->wins, $record->draws, $record->losses, (int) $record->goals_against]);
    }

    public function test_deleting_a_result_or_a_game_removes_its_points(): void
    {
        $game = Game::create($this->gameData());
        $this->saveResult($game, ['goals' => 2]);
        $this->delete(route('games.result.destroy', $game))->assertSessionHasNoErrors();
        $this->assertSame(0, $this->home->fresh()->score);
        $this->assertFalse($game->fresh()->isPlayed());

        $this->saveResult($game, ['goals' => 2]);
        $this->assertSame(20, $this->home->fresh()->score);
        $this->delete(route('games.destroy', $game));
        $this->assertSame(0, $this->home->fresh()->score);
        $this->assertDatabaseCount('results', 0);
    }

    public function test_deleting_a_team_updates_its_rivals(): void
    {
        $game = Game::create($this->gameData());
        $this->saveResult($game, ['goals' => 2]);

        $this->delete(route('teams.destroy', $this->away));

        $this->assertModelMissing($game);
        $this->assertSame(0, $this->home->fresh()->score);
    }

    public function test_players_are_marked_and_rated_once_the_match_finishes(): void
    {
        $game = Game::create($this->gameData());
        [$scorer, $other] = Player::factory(2)->create(['team_id' => $this->home->id]);
        $stranger = Player::factory()->create(['team_id' => $this->team('Terceros')->id]);
        $url = route('games.result.update', $game);
        $this->put($url, ['players' => [$scorer->id => ['played' => 1]]])->assertSessionHas('error');
        $this->assertDatabaseCount('player_stats', 0);

        // The figures of a result are never changed from here, not even those that no event explains
        $this->saveResult($game, ['goals' => 3], [], [$scorer->id => ['goals' => 2]]);
        $this->put($url, ['players' => [$stranger->id => ['played' => 1]]])->assertSessionHasErrors('players');
        $this->put($url, ['players' => [$other->id => ['rating' => 11]]])->assertSessionHasErrors("players.$other->id.rating");
        $this->put($url, ['home' => ['goals' => 9], 'players' => [$other->id => ['played' => 1, 'rating' => 7, 'goals' => 5]]])->assertSessionHas('success');
        $this->assertDatabaseHas('player_stats', ['player_id' => $scorer->id, 'goals' => 2, 'rating' => null]);
        $this->assertDatabaseHas('player_stats', ['player_id' => $other->id, 'goals' => 0, 'rating' => 7]);
        $this->assertSame(3, $game->refresh()->goalsOf($this->home->id));
        $this->put($url, [])->assertSessionHas('success');
        $this->assertDatabaseCount('player_stats', 1);

        // Changing team later doesn't rewrite that match
        $scorer->update(['team_id' => $this->away->id]);
        $this->put($url, ['players' => [$scorer->id => ['played' => 1]]])->assertSessionHasNoErrors();
        $this->assertDatabaseHas('player_stats', ['player_id' => $scorer->id, 'team_id' => $this->home->id]);
        $this->get(route('results.players'))->assertOk()->assertSee($scorer->full_name);
        $this->get(route('players.show', $scorer))->assertOk()->assertSee('with Locales');
    }

    public function test_results_depend_on_the_date_and_lock_the_teams(): void
    {
        $game = Game::create($this->gameData(['game_date' => now()->addDay()]));
        $this->post(route('games.clock', $game), ['action' => 'finish'])->assertSessionHas('info');
        $this->saveResult($game);
        $this->assertTrue($game->refresh()->isPlayed());
        $this->assertTrue($game->hasStarted());

        $swapped = $this->gameData(['team1_id' => $this->away->id, 'team2_id' => $this->home->id]);
        $this->put(route('games.update', $game), $swapped)->assertSessionHasErrors('category_id');
        $this->put(route('games.update', $game), $this->gameData(['game_date' => now()->addWeek()->format('Y-m-d H:i')]))->assertSessionHasErrors('game_date');
    }

    public function test_the_controls_are_shown_to_whoever_can_save_the_result(): void
    {
        $game = Game::create($this->gameData(['game_date' => now()->addDay()]));
        $url = route('games.show', $game);
        $start = 'name="action" value="start"';

        // The figures can't be written by hand
        $this->get($url)->assertSee($start, false)->assertSee('This game is scheduled for')->assertDontSee('home[goals]')->assertDontSee('value="finish"', false);
        $this->get(route('games.index'))->assertSee('Open match');

        $this->actingAs(User::factory()->create());
        $this->get($url)->assertDontSee($start, false)->assertSee('Only the organiser of the category Senior or an administrator');

        // Without an organiser, any user can save the result, but not change or delete the game
        $this->category->forceFill(['user_id' => null])->save();
        $this->get($url)->assertSee($start, false)->assertDontSee('Edit game');
        $this->post(route('games.clock', $game), ['action' => 'start'])->assertSessionHas('success');
        $this->post(route('games.clock', $game), ['action' => 'finish'])->assertSessionHas('success');
        $this->assertTrue($game->refresh()->isPlayed());
        $this->delete(route('games.result.destroy', $game))->assertForbidden();
        $this->delete(route('games.destroy', $game))->assertForbidden();
    }

    public function test_results_of_a_game_are_changed_from_the_game(): void
    {
        $game = Game::create($this->gameData());
        $this->saveResult($game, ['goals' => 1]);
        $result = Result::firstWhere('team_id', $this->home->id);

        $this->get(route('results.edit', $result))->assertRedirect(route('games.show', $game));
        $this->delete(route('results.destroy', $result))->assertRedirect(route('games.show', $game));

        $this->assertDatabaseCount('results', 2);
    }

    public function test_games_are_filtered_and_the_view_is_remembered(): void
    {
        Game::create($this->gameData(['venue' => 'Campo viejo']));
        Game::create($this->gameData(['game_date' => now()->addDay(), 'venue' => 'Campo nuevo']));

        $this->get(route('games.index', ['status' => 'upcoming']))->assertSee('Campo nuevo')->assertDontSee('Campo viejo');
        $this->get(route('games.index', ['view' => 'list']))->assertCookie('games_view', 'list')->assertSee('<table', false);
        $this->withCookie('games_view', 'list')->get(route('games.index'))->assertSee('<table', false);
        $this->get(route('games.index', ['view' => 'grid']))->assertDontSee('<table', false);
    }
}
