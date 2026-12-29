<?php

namespace Tests\Feature;

use App\Models\Category;
use App\Models\Game;
use App\Models\Player;
use App\Models\Team;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class PermissionTest extends TestCase
{
    use RefreshDatabase;

    private User $owner;

    private Category $category;

    private Team $team;

    private Player $player;

    private Game $game;

    protected function setUp(): void
    {
        parent::setUp();

        $this->owner = User::factory()->create();
        $this->category = Category::createFor($this->owner, ['name' => 'Senior']);
        [$this->team, $rival] = array_map(fn ($name) => Team::createFor($this->owner, ['name' => $name, 'category_id' => $this->category->id]), ['Uno', 'Dos']);
        $this->player = Player::factory()->create(['team_id' => $this->team->id, 'nif' => '12345678Z']);
        $this->game = Game::create(['category_id' => $this->category->id, 'team1_id' => $this->team->id, 'team2_id' => $rival->id, 'game_date' => now()->subDay()]);
    }

    public function test_users_cannot_manage_what_others_created(): void
    {
        $this->actingAs(User::factory()->create());

        foreach (['categories' => $this->category, 'teams' => $this->team, 'players' => $this->player, 'games' => $this->game] as $section => $model) {
            $this->get(route("$section.edit", $model))->assertForbidden();
            $this->put(route("$section.update", $model), [])->assertForbidden();
            $this->delete(route("$section.destroy", $model))->assertForbidden();
            $this->get(route("$section.show", $model))->assertOk()->assertDontSee(route("$section.edit", $model));
            $this->assertModelExists($model);
        }

        $this->put(route('games.result.update', $this->game), [])->assertForbidden();
        $this->post(route('games.store'), ['category_id' => $this->category->id])->assertSessionHasErrors('category_id');
        $this->post(route('results.store'), ['category_id' => $this->category->id])->assertSessionHasErrors('category_id');
        $this->post(route('players.store'), ['team_id' => $this->team->id])->assertSessionHasErrors('team_id');
        $this->get(route('players.show', $this->player))->assertDontSee('12345678Z');
    }

    public function test_any_user_can_create_games_in_categories_without_organiser(): void
    {
        $category = Category::factory()->create(['name' => 'Libre', 'user_id' => null]);
        [$home, $away] = Team::factory(2)->create(['category_id' => $category->id, 'user_id' => null]);
        $data = ['category_id' => $category->id, 'team1_id' => $home->id, 'team2_id' => $away->id, 'game_date' => now()->addDay()->format('Y-m-d\TH:i')];

        $this->post(route('games.store'), $data)->assertRedirect(route('login'));

        $this->actingAs(User::factory()->create());
        $this->get(route('games.create'))->assertOk()->assertSee('Libre')->assertSee($home->name)->assertDontSee('Senior');
        $this->post(route('games.store'), $data)->assertSessionHasNoErrors();

        $game = Game::where('category_id', $category->id)->sole();
        $this->get(route('games.show', $game))->assertOk();
        $this->delete(route('games.destroy', $game))->assertForbidden();
    }

    public function test_administrators_manage_everything(): void
    {
        $admin = User::factory()->create();
        $this->artisan('user:admin', ['email' => $admin->email])->assertSuccessful();
        $this->artisan('user:admin', ['email' => 'nadie@example.com'])->assertFailed();
        $this->actingAs($admin->fresh());

        $this->get(route('games.edit', $this->game))->assertOk()->assertSee('Senior');
        $this->get(route('players.show', $this->player))->assertSee('12345678Z');
        $this->delete(route('categories.destroy', $this->category))->assertRedirect(route('categories.index'));
        $this->assertDatabaseCount('teams', 0);
        $this->assertDatabaseCount('games', 0);

        $this->artisan('user:admin', ['email' => $admin->email, '--revoke' => true])->assertSuccessful();
        $this->assertFalse($admin->fresh()->is_admin);
    }

    public function test_users_cannot_make_themselves_administrators(): void
    {
        $this->actingAs($this->owner)->patch(route('profile.update'), ['name' => 'Ana', 'email' => 'ana@example.com', 'is_admin' => 1]);

        $this->assertFalse($this->owner->fresh()->is_admin);
    }

    public function test_deleting_never_reaches_what_belongs_to_others(): void
    {
        $guest = User::factory()->create();
        $team = Team::createFor($guest, ['name' => 'Invitados', 'category_id' => $this->category->id]);
        Game::create(['category_id' => $this->category->id, 'team1_id' => $this->team->id, 'team2_id' => $team->id, 'game_date' => now()]);

        $this->actingAs($this->owner)->delete(route('categories.destroy', $this->category))->assertSessionHas('error');
        $this->actingAs($guest)->delete(route('teams.destroy', $team))->assertSessionHas('error');

        $this->assertModelExists($this->category);
        $this->assertModelExists($team);
    }

    public function test_names_are_unique_and_similar_names_get_their_own_url(): void
    {
        $this->actingAs($this->owner);
        $data = ['category_id' => $this->category->id, 'description' => 'Descripción del equipo'];

        $this->post(route('teams.store'), [...$data, 'name' => 'Uno'])->assertSessionHasErrors('name');
        $this->post(route('teams.store'), [...$data, 'name' => 'Real A'])->assertRedirect(route('teams.show', 'real-a'));
        $this->post(route('teams.store'), [...$data, 'name' => 'Real-A'])->assertRedirect(route('teams.show', 'real-a-2'));
        $this->put(route('teams.update', $this->team), [...$data, 'name' => ''])->assertSessionHasErrors('name');
        $this->put(route('categories.update', $this->category), ['name' => 'Senior'])->assertSessionHasNoErrors();

        $other = Category::createFor($this->owner, ['name' => 'Junior']);
        $this->put(route('teams.update', $this->team), [...$data, 'name' => 'Uno', 'category_id' => $other->id])->assertSessionHasErrors('category_id');
    }

    public function test_search_finds_everything_but_guests_only_see_public_data(): void
    {
        $this->player->update(['name' => 'Unai', 'last_name' => 'Unzueta']);
        $url = route('search', ['q' => 'un']);

        $this->get($url)->assertOk()->assertSee(route('teams.show', $this->team))->assertDontSee('Unzueta')->assertDontSee(route('games.show', $this->game));
        $this->actingAs($this->owner)->get($url)->assertSee('Unzueta')->assertSee(route('games.show', $this->game));
        $this->get(route('search', ['q' => 'unzueta unai']))->assertSee('Unzueta');
        $this->get(route('search', ['q' => 'xyz']))->assertSee('Nothing matches');
        $this->get('/search?q[]=1')->assertRedirect();
    }

    public function test_results_can_be_seen_by_category_and_team(): void
    {
        $other = Category::createFor($this->owner, ['name' => 'Junior']);
        Team::createFor($this->owner, ['name' => 'Pequeños', 'category_id' => $other->id]);
        $this->game->recordResult(['goals' => 1], ['goals' => 0]);

        $this->get(route('results.categories', ['category' => $other->id]))->assertSee('Pequeños')->assertDontSee(route('teams.show', $this->team));
        $result = $this->get(route('results.list', ['team' => $this->team->id]))->assertOk()->viewData('results')->sole();
        $this->assertSame([$this->team->id, 'Won', 1, 0], [$result->team_id, $result->outcome(), $result->goals, $result->goals_against]);
    }
}
