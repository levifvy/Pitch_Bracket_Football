<?php

namespace Tests\Feature;

use App\Models\Category;
use App\Models\Team;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class TeamAccessTest extends TestCase
{
    use RefreshDatabase;

    private function createTeam(): Team
    {
        $category = Category::create(['name' => 'Senior']);

        return Team::create([
            'name' => 'Equipo Uno',
            'slug' => 'equipo-uno',
            'category_id' => $category->id,
            'description' => 'Equipo de prueba',
        ]);
    }

    public function test_guests_can_view_teams_and_results(): void
    {
        $team = $this->createTeam();

        $this->get(route('teams.index'))->assertOk();
        $this->get(route('teams.show', $team))->assertOk();
        $this->get(route('results.index'))->assertOk();
    }

    public function test_guests_cannot_modify_teams_or_results(): void
    {
        $team = $this->createTeam();

        $this->get(route('teams.create'))->assertRedirect(route('login'));
        $this->post(route('teams.store'), [])->assertRedirect(route('login'));
        $this->get(route('teams.edit', $team))->assertRedirect(route('login'));
        $this->put(route('teams.update', $team), ['name' => 'Otro'])->assertRedirect(route('login'));
        $this->delete(route('teams.destroy', $team))->assertRedirect(route('login'));
        $this->post(route('teams.storeResults'), [])->assertRedirect(route('login'));
        $this->post(route('results.store'), [])->assertRedirect(route('login'));

        $this->assertDatabaseHas('teams', ['id' => $team->id, 'name' => 'Equipo Uno']);
    }

    public function test_users_can_create_and_delete_teams(): void
    {
        $category = Category::create(['name' => 'Senior']);
        $user = User::factory()->create();

        $this->actingAs($user)->get(route('teams.create'))->assertOk();
        $this->actingAs($user)->post(route('teams.store'), [
            'category_id' => $category->id,
            'name' => 'Equipo Dos',
            'description' => 'Descripción del equipo',
        ])->assertRedirect(route('teams.show', 'equipo-dos'));

        $this->actingAs($user)->delete(route('teams.destroy', 'equipo-dos'))
            ->assertRedirect(route('teams.index'));
        $this->assertDatabaseMissing('teams', ['slug' => 'equipo-dos']);
    }
}
