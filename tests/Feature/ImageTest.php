<?php

namespace Tests\Feature;

use App\Models\Category;
use App\Models\Player;
use App\Models\Team;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Storage;
use Tests\TestCase;

class ImageTest extends TestCase
{
    use RefreshDatabase;

    private User $user;

    private Team $team;

    protected function setUp(): void
    {
        parent::setUp();

        Storage::fake('local');
        $this->user = User::factory()->create();
        $category = Category::createFor($this->user, ['name' => 'Senior']);
        $this->team = Team::createFor($this->user, ['name' => 'Uno', 'category_id' => $category->id, 'description' => 'Equipo de prueba']);
    }

    /** A real 1x1 PNG, so that the tests don't need the GD extension */
    private function picture(): UploadedFile
    {
        return UploadedFile::fake()->createWithContent('image.png', base64_decode('iVBORw0KGgoAAAANSUhEUgAAAAEAAAABCAYAAAAfFcSJAAAADUlEQVR42mNk+M9QDwADhgGAWjR9awAAAABJRU5ErkJggg=='));
    }

    private function teamData(array $data): array
    {
        return [...$this->team->only(['name', 'category_id', 'description']), ...$data];
    }

    public function test_the_crest_of_a_team_is_uploaded_replaced_and_removed(): void
    {
        $url = route('teams.update', $this->team);
        $this->get(route('teams.image', $this->team))->assertNotFound();

        $this->actingAs($this->user)->put($url, $this->teamData(['image' => $this->picture()]))->assertSessionHasNoErrors();
        $first = $this->team->refresh()->image;
        Storage::disk('local')->assertExists($first);
        $this->get(route('results.index'))->assertSee($this->team->imageUrl());

        $this->put($url, $this->teamData(['image' => $this->picture()]));
        Storage::disk('local')->assertMissing($first)->assertExists($this->team->refresh()->image);

        // Saving the form without choosing a picture keeps the current one
        $this->put($url, $this->teamData(['name' => 'Otro nombre']));
        $this->assertNotNull($this->team->refresh()->image);

        auth()->logout();
        $this->get($this->team->imageUrl())->assertOk()->assertHeader('Content-Type', 'image/png');

        $this->actingAs($this->user)->put($url, $this->teamData(['remove_image' => 1]));
        $this->assertNull($this->team->refresh()->image);
        $this->assertSame([], Storage::disk('local')->allFiles());
    }

    public function test_photos_of_players_are_only_for_registered_users_and_are_deleted_with_them(): void
    {
        $data = ['name' => 'Ana', 'last_name' => 'Ruiz', 'age' => 20, 'position' => Player::POSITIONS[0], 'nif' => '12345678Z', 'team_id' => $this->team->id];
        $this->actingAs($this->user)->post(route('players.store'), [...$data, 'image' => $this->picture()])->assertSessionHasNoErrors();
        $player = Player::sole();
        $this->get(route('results.players'))->assertSee($player->imageUrl());
        $this->get($player->imageUrl())->assertOk();

        auth()->logout();
        $this->get($player->imageUrl())->assertRedirect(route('login'));

        $this->actingAs($this->user)->delete(route('categories.destroy', $this->team->category_id));
        $this->assertModelMissing($player);
        $this->assertSame([], Storage::disk('local')->allFiles());
    }

    public function test_only_pictures_are_accepted_and_only_from_whoever_manages_the_team(): void
    {
        $url = route('teams.update', $this->team);
        $this->actingAs($this->user);
        foreach (['page.php' => '<?php echo 1;', 'crest.svg' => '<svg xmlns="http://www.w3.org/2000/svg"/>', 'crest.png' => 'text'] as $name => $content) {
            $this->put($url, $this->teamData(['image' => UploadedFile::fake()->createWithContent($name, $content)]))->assertSessionHasErrors('image');
        }

        $this->actingAs(User::factory()->create())->put($url, $this->teamData(['image' => $this->picture()]))->assertForbidden();
        $this->assertNull($this->team->refresh()->image);
    }
}
