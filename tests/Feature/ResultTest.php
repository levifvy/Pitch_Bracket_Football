<?php

namespace Tests\Feature;

use App\Models\Category;
use App\Models\Game;
use App\Models\Result;
use App\Models\Team;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class ResultTest extends TestCase
{
    use RefreshDatabase;

    private User $user;

    private Team $team;

    protected function setUp(): void
    {
        parent::setUp();

        $this->user = User::factory()->create();
        $this->team = Team::createFor($this->user, [
            'name' => 'Equipo Uno',
            'slug' => 'equipo-uno',
            'category_id' => Category::createFor($this->user, ['name' => 'Senior'])->id,
            'description' => 'Equipo de prueba',
        ]);
    }

    private function data(array $overrides = []): array
    {
        return array_merge([
            'category_id' => $this->team->category_id,
            'team_id' => $this->team->id,
            'goals' => 4,
            'goals_against' => 4,
            'fouls_commited' => 2,
            'fouls_received' => 1,
            'red_cards' => 1,
            'yellow_cards' => 2,
        ], $overrides);
    }

    public function test_users_can_create_results(): void
    {
        $response = $this->actingAs($this->user)->post(route('results.store'), $this->data());

        $result = Result::sole();
        $response->assertRedirect(route('results.show', $result));
        // 4 * 5 - 2 * 2 - 1 * 4 - 2 * 3
        $this->assertDatabaseHas('results', $this->data(['score' => 6]));
        $this->get(route('results.show', $result))->assertSee('Equipo Uno')->assertSee(route('results.delete', $result));
    }

    public function test_invalid_results_are_rejected(): void
    {
        $otherCategory = Category::createFor($this->user, ['name' => 'Junior']);
        $this->actingAs($this->user);

        $this->post(route('results.store'), [])->assertSessionHasErrors(['category_id', 'team_id', 'goals']);
        $this->post(route('results.store'), $this->data(['goals' => -1]))->assertSessionHasErrors('goals');
        $this->post(route('results.store'), $this->data(['category_id' => $otherCategory->id]))->assertSessionHasErrors('team_id');

        $this->assertDatabaseCount('results', 0);
    }

    public function test_users_can_update_results(): void
    {
        $result = Result::create($this->data(['goals_against' => 1]));
        $category = Category::createFor($this->user, ['name' => 'Junior']);
        $team = Team::create(['name' => 'Equipo Dos', 'slug' => 'equipo-dos', 'category_id' => $category->id]);
        $this->actingAs($this->user);

        $this->get(route('results.edit', $result))->assertOk()->assertSee('name="yellow_cards"', false);
        $this->put(route('results.update', $result), $this->data(['goals' => -1]))->assertSessionHasErrors('goals');

        $data = $this->data(['category_id' => $category->id, 'team_id' => $team->id, 'goals' => 5]);
        $this->put(route('results.update', $result), $data)->assertRedirect(route('results.show', $result));

        // 5 * 5 - 2 * 2 - 1 * 4 - 2 * 3 + 1 * 10, because 5 - 4 is a win
        $this->assertDatabaseHas('results', [...$data, 'id' => $result->id, 'score' => 21]);
    }

    public function test_results_are_listed_and_only_users_see_the_actions(): void
    {
        $this->get(route('results.list'))->assertSee('There are no results yet.');
        $result = Result::create($this->data());

        $this->get(route('results.list'))
            ->assertSee('Equipo Uno')
            ->assertSee(route('results.show', $result))
            ->assertDontSee(route('results.edit', $result));

        $this->actingAs($this->user)
            ->get(route('results.list'))
            ->assertSee(route('results.edit', $result))
            ->assertSee(route('results.delete', $result));
    }

    public function test_every_page_shows_the_same_figures(): void
    {
        $rival = Team::createFor($this->user, ['name' => 'Equipo Dos', 'category_id' => $this->team->category_id]);
        $stats = fn (int $goals, int $fouls, int $received) => ['goals' => $goals, 'fouls_commited' => $fouls, 'fouls_received' => $received, 'yellow_cards' => 1, 'red_cards' => 0];
        foreach ([[3, 1], [2, 2], [0, 4]] as [$home, $away]) {
            Game::create(['category_id' => $this->team->category_id, 'team1_id' => $this->team->id, 'team2_id' => $rival->id, 'game_date' => now()->subDay()])
                ->recordResult($stats($home, 6, 7), $stats($away, 7, 6));
        }
        $this->actingAs($this->user);

        // 5 goals * 5 - 18 fouls * 2 - 3 yellow cards * 3, with one win, one draw and one loss
        $figures = ['played' => 3, 'wins' => 1, 'draws' => 1, 'losses' => 1, 'goals' => 5, 'goals_against' => 7, 'fouls_commited' => 18, 'fouls_received' => 21, 'yellow_cards' => 3, 'red_cards' => 0, 'score' => -20];
        $assertFigures = function (Team $team) use ($figures) {
            foreach ($figures as $figure => $value) {
                $this->assertSame($value, (int) $team->$figure, $figure);
            }
        };
        $find = fn ($teams) => $teams->firstWhere('id', $this->team->id);
        $assertFigures($find($this->get(route('results.index'))->viewData('teams')));
        $assertFigures($find($this->get(route('results.categories'))->viewData('tables')->sole()->teams));
        $assertFigures($find($this->get(route('categories.show', $this->team->category_id))->viewData('teams')));
        $assertFigures($this->get(route('results.list', ['team' => $this->team->id]))->assertSeeInOrder(['Drawn', 'Lost', 'Score'])->viewData('selected'));
        $assertFigures($this->get(route('teams.show', $this->team))->viewData('team'));
        $this->assertSame(-20, $find($this->get(route('home'))->viewData('topTeams'))->score);
        $this->get(route('results.index'))->assertDontSee('Includes earlier results');
    }

    public function test_results_without_the_rivals_goals_are_explained(): void
    {
        $old = Result::create($this->data(['goals_against' => null]));
        $old->forceFill(['carried_over' => true])->save();
        $this->actingAs($this->user);

        foreach ([route('results.index'), route('results.categories'), route('categories.show', $this->team->category_id), route('results.list', ['team' => $this->team->id]), route('teams.show', $this->team)] as $url) {
            $this->get($url)->assertSee('0*')->assertSee('Includes earlier results');
        }

        // New results need the rival's goals, but the earlier totals can still be corrected without them
        $this->post(route('results.store'), $this->data(['goals_against' => null]))->assertSessionHasErrors('goals_against');
        $this->get(route('results.edit', $old))->assertDontSee('name="goals_against"', false);
        $this->put(route('results.update', $old), $this->data(['goals' => 9, 'goals_against' => 1]))->assertSessionHasNoErrors();
        $this->assertNull($old->refresh()->goals_against);
        $this->assertSame(9, $old->goals);
    }

    public function test_the_rules_show_the_points_used_for_the_score(): void
    {
        $this->get(route('rules'))->assertSeeInOrder(['Win', '+10', 'Goal', '+5', 'Draw', '0', 'Foul committed', '−2', 'Yellow card', '−3', 'Red card', '−4', 'Loss', '−10']);
    }

    public function test_users_can_delete_results(): void
    {
        $result = Result::create($this->data());

        $this->actingAs($this->user)
            ->delete(route('results.destroy', $result))
            ->assertRedirect(route('results.list'));

        $this->assertModelMissing($result);
        $this->assertModelExists($this->team);
    }

    public function test_guests_cannot_create_or_delete_results(): void
    {
        $result = Result::create($this->data());

        $this->get(route('results.show', $result))->assertOk()->assertDontSee(route('results.delete', $result));
        $this->post(route('results.store'), $this->data())->assertRedirect(route('login'));
        $this->delete(route('results.destroy', $result))->assertRedirect(route('login'));

        $this->assertDatabaseCount('results', 1);
    }
}
