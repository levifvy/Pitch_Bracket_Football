<?php

namespace Database\Seeders;

use Illuminate\Database\Seeder;
use App\Models\User;
use App\Models\Category;
use App\Models\Player;
use App\Models\Game;
use App\Models\GameEvent;
use App\Models\Team;


class DatabaseSeeder extends Seeder
{
    /**
     * Seed the application's database.
     */
    public function run(): void
    {
        // Each category has its own organiser, who also registered its teams
        User::factory(5)->create()->each(function (User $user) {
            $category = Category::factory()->create(['user_id' => $user->id]);
            $teams = Team::factory(4)->create(['category_id' => $category->id, 'user_id' => $user->id]);
            $teams->each(fn (Team $team) => Player::factory(6)->create(['team_id' => $team->id]));

            // One round played, one still to come
            foreach ([[0, 1, -7], [2, 3, -6], [0, 2, 7], [1, 3, 8]] as [$home, $away, $days]) {
                $game = Game::create([
                    'category_id' => $category->id,
                    'team1_id' => $teams[$home]->id,
                    'team2_id' => $teams[$away]->id,
                    'game_date' => now()->addDays($days)->setTime(18, 0),
                    'venue' => fake()->streetName(),
                ]);

                if ($days < 0) {
                    $this->play($game);
                }
            }
        });
    }

    private function play(Game $game): void
    {
        $players = [];
        $totals = [];

        foreach ([$game->team1_id, $game->team2_id] as $teamId) {
            foreach (Player::where('team_id', $teamId)->pluck('id') as $id) {
                $players[$id] = [
                    'goals' => fake()->randomElement([0, 0, 0, 1, 2]),
                    'fouls_commited' => fake()->numberBetween(0, 2),
                    'yellow_cards' => fake()->randomElement([0, 0, 0, 0, 1]),
                    'red_cards' => 0,
                ];
                foreach ($players[$id] as $stat => $value) {
                    for ($n = 0; $n < $value; $n++) {
                        $game->events()->create([
                            'team_id' => $teamId,
                            'player_id' => $id,
                            'type' => array_search($stat, GameEvent::STATS),
                            'happened_at' => $game->game_date->copy()->addSeconds(fake()->numberBetween(60, 90 * 60)),
                        ]);
                    }
                    $totals[$teamId][$stat] = ($totals[$teamId][$stat] ?? 0) + $value;
                }
                $players[$id]['rating'] = fake()->numberBetween(4, 10);
            }
        }

        $game->recordResult($totals[$game->team1_id], $totals[$game->team2_id], $players);
    }
}
