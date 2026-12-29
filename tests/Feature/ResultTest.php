<?php

namespace Tests\Feature;

use App\Models\Category;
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
        $result = Result::create($this->data(['match_results' => 1]));
        $category = Category::createFor($this->user, ['name' => 'Junior']);
        $team = Team::create(['name' => 'Equipo Dos', 'slug' => 'equipo-dos', 'category_id' => $category->id]);
        $this->actingAs($this->user);

        $this->get(route('results.edit', $result))->assertOk()->assertSee('name="yellow_cards"', false);
        $this->put(route('results.update', $result), $this->data(['goals' => -1]))->assertSessionHasErrors('goals');

        $data = $this->data(['category_id' => $category->id, 'team_id' => $team->id, 'goals' => 5]);
        $this->put(route('results.update', $result), $data)->assertRedirect(route('results.show', $result));

        // 5 * 5 - 2 * 2 - 1 * 4 - 2 * 3 + 1 * 10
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
