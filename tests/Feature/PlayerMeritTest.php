<?php

namespace Tests\Feature;

use App\Models\Category;
use App\Models\Game;
use App\Models\Player;
use App\Models\Team;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class PlayerMeritTest extends TestCase
{
    use RefreshDatabase;

    public function test_players_are_ranked_by_merit(): void
    {
        $user = User::factory()->create();
        $category = Category::createFor($user, ['name' => 'Senior']);
        [$home, $away] = array_map(fn ($name) => Team::createFor($user, ['name' => $name, 'category_id' => $category->id]), ['Uno', 'Dos']);
        $striker = Player::factory()->create(['team_id' => $home->id, 'position' => 'Striker_(ST)']);
        $keeper = Player::factory()->create(['team_id' => $home->id, 'position' => 'Goalkeeper_(GK)']);
        $rival = Player::factory()->create(['team_id' => $away->id, 'position' => 'Striker_(ST)']);
        $absent = Player::factory()->create(['team_id' => $away->id, 'position' => 'Striker_(CF)']);
        $this->actingAs($user);

        $none = ['goals' => 0, 'fouls_commited' => 0, 'yellow_cards' => 0, 'red_cards' => 0];
        $save = function (array $homeStats, array $awayStats, array $players) use ($category, $home, $away, $none) {
            $game = Game::create(['category_id' => $category->id, 'team1_id' => $home->id, 'team2_id' => $away->id, 'game_date' => now()->subDay()]);

            $played = array_map(fn ($stats) => array_diff_key($stats, ['played' => 1, 'rating' => 1]), $players);
            $game->recordResult([...$none, ...$homeStats], [...$none, ...$awayStats], $played);

            return $this->put(route('games.result.update', $game), ['players' => $players]);
        };
        $save(['goals' => 1, 'fouls_commited' => 1, 'yellow_cards' => 1], [], [
            $striker->id => ['played' => 1, 'goals' => 1, 'fouls_commited' => 1, 'yellow_cards' => 1],
            $keeper->id => ['played' => 1, 'rating' => 10],
            $rival->id => ['played' => 1, 'rating' => 2],
        ])->assertSessionHasNoErrors();
        $save([], [], [$keeper->id => ['played' => 1, 'rating' => 7], $rival->id => ['played' => 1]])->assertSessionHasNoErrors();

        $players = $this->get(route('results.players'))->assertOk()->viewData('players');
        $this->assertSame([$keeper->id, $striker->id, $rival->id, $absent->id], $players->modelKeys());
        // Keeper: win 3 + rating 5, draw 1 + rating 2. Striker: win 3 + goal 5 - foul 2 - card 3. Rival: rating -3, draw 1
        $this->assertSame([11, 3, -2, 0], $players->pluck('merit')->all());
        $this->assertSame([2, 1, 2, 0], $players->pluck('played')->all());
        $this->assertSame(8.5, $players[0]->rating);
        $this->assertNull($players[1]->rating);

        // Every page works it out in the same way, match by match too
        foreach ($players as $player) {
            $page = $this->get(route('players.show', $player->id))->assertOk();
            $this->assertSame($player->merit, $page->viewData('player')->merit);
            $this->assertSame($player->merit, $page->viewData('stats')->sum(fn ($stat) => $stat->merit()));
        }
        $this->assertSame([11, 3], $this->get(route('teams.show', $home))->viewData('players')->pluck('merit')->all());
        $this->assertSame([$keeper->id, $striker->id, $rival->id], $this->get(route('dashboard'))->viewData('topPlayers')->modelKeys());

        $strikers = $this->get(route('results.players', ['category' => $category->id, 'position' => 'Striker_(ST)']))->viewData('players');
        $this->assertSame([$striker->id, $rival->id], $strikers->modelKeys());
    }
}
