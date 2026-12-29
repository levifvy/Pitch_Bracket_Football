<?php

namespace Tests\Feature;

use App\Mail\ContactUsMailable;
use App\Models\Category;
use App\Models\Game;
use App\Models\News;
use App\Models\Player;
use App\Models\Result;
use App\Models\Team;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Mail;
use PHPUnit\Framework\Attributes\DataProvider;
use Tests\TestCase;

class PagesTest extends TestCase
{
    use RefreshDatabase;

    private User $user;

    /**
     * Creates one record of each model and returns the value of every URL placeholder.
     * IDs can't be hardcoded: MySQL doesn't reset AUTO_INCREMENT when a test is rolled back.
     */
    private function seedData(): array
    {
        $this->user = User::factory()->create();
        $category = Category::createFor($this->user, ['name' => 'Senior']);
        [$team1, $team2] = collect(['uno', 'dos'])->map(fn ($name) => Team::createFor($this->user, [
            'name' => $name,
            'slug' => $name,
            'category_id' => $category->id,
            'description' => 'Equipo de prueba',
        ]));
        $player = Player::factory()->create(['team_id' => $team1->id]);
        $game = Game::create([
            'category_id' => $category->id,
            'team1_id' => $team1->id,
            'team2_id' => $team2->id,
            'game_date' => now(),
        ]);
        $result = Result::create(['category_id' => $category->id, 'team_id' => $team1->id]);
        $news = News::create([
            'title' => 'Noticia',
            'content' => 'Contenido',
            'source' => 'Prueba',
            'url' => 'https://example.com/noticia',
            'published_at' => now(),
        ]);

        return [
            '{category}' => $category->id,
            '{player}' => $player->id,
            '{game}' => $game->id,
            '{result}' => $result->id,
            '{news}' => $news->id,
        ];
    }

    public static function publicPages(): array
    {
        return self::pages(['/', '/sites', '/about', '/rules', '/contactUs', '/teams', '/search', '/search?q=uno', '/teams/uno', '/results', '/results/list', '/results/categories', '/results/{result}']);
    }

    public static function privatePages(): array
    {
        return self::pages([
            '/dashboard', '/profile', '/news', '/news/{news}',
            '/teams/create', '/teams/uno/edit',
            '/results/players', '/results/create', '/results/{result}/edit', '/results/{result}/delete',
            '/games', '/games?view=list', '/games/create', '/games/{game}', '/games/{game}/edit',
            '/categories', '/categories/create', '/categories/{category}', '/categories/{category}/edit',
            '/players', '/players/create', '/players/{player}', '/players/{player}/edit',
        ]);
    }

    private static function pages(array $urls): array
    {
        return array_combine($urls, array_map(fn ($url) => [$url], $urls));
    }

    #[DataProvider('publicPages')]
    public function test_public_pages_are_displayed(string $url): void
    {
        $url = strtr($url, $this->seedData());

        $this->get($url)->assertOk();
    }

    #[DataProvider('privatePages')]
    public function test_private_pages_require_login_and_are_displayed(string $url): void
    {
        $url = strtr($url, $this->seedData());

        $this->get($url)->assertRedirect(route('login'));
        $this->actingAs($this->user)->get($url)->assertOk();
    }

    public function test_the_name_of_the_application_is_displayed(): void
    {
        $this->get('/')->assertSee('Home · Pitch_Bracket_Football')->assertDontSee('Manager Football Teams');
    }

    public function test_contact_form_sends_the_email(): void
    {
        Mail::fake();
        $contact = [
            'name' => 'Ana',
            'email' => 'ana@example.com',
            'subject' => 'Hola',
            'message' => 'Mensaje de prueba',
        ];

        $this->post(route('contactUs.store'), $contact)->assertRedirect(route('contactUs.index'));

        Mail::assertSent(ContactUsMailable::class);
        (new ContactUsMailable($contact))->assertSeeInHtml('Mensaje de prueba');
    }
}
