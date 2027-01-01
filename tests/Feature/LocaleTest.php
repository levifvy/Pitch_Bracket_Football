<?php

namespace Tests\Feature;

use App\Models\Category;
use App\Models\Game;
use App\Models\GameEvent;
use App\Models\Player;
use App\Models\Team;
use App\Models\User;
use App\Support\Title;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Blade;
use Illuminate\Support\Facades\File;
use Illuminate\Support\Facades\Mail;
use PHPUnit\Framework\Attributes\DataProvider;
use Tests\TestCase;

class LocaleTest extends TestCase
{
    use RefreshDatabase;

    public static function locales(): array
    {
        return [
            'English' => ['en', 'en', 'Log in'],
            'French' => ['fr', 'fr', 'Se connecter'],
            'German' => ['de', 'de', 'Anmelden'],
            'Spanish' => ['es', 'es', 'Iniciar sesión'],
            'Catalan' => ['ca', 'ca', 'Inicia la sessió'],
            'Korean' => ['ko', 'ko', '로그인'],
            'Chinese' => ['zh_CN', 'zh-CN', '登录'],
            'Japanese' => ['ja', 'ja', 'ログイン'],
        ];
    }

    #[DataProvider('locales')]
    public function test_the_language_can_be_chosen(string $locale, string $lang, string $text): void
    {
        $this->from('/rules')->post('/locale', ['locale' => $locale])
            ->assertRedirect('/rules')
            ->assertPlainCookie('locale', $locale);

        foreach (['/rules', '/login'] as $page) {
            $this->withUnencryptedCookie('locale', $locale)->get($page)
                ->assertOk()
                ->assertSee('<html lang="'.$lang.'">', false)
                ->assertSee($text);
        }
    }

    public function test_unknown_languages_are_rejected(): void
    {
        $this->post('/locale', ['locale' => 'xx'])->assertSessionHasErrors('locale')->assertCookieMissing('locale');
        $this->post('/locale', ['locale' => ['es']])->assertSessionHasErrors('locale');
        $this->withUnencryptedCookie('locale', '../en')->get('/rules')->assertOk()->assertSee('<html lang="en">', false);
    }

    public function test_error_pages_and_validation_are_translated(): void
    {
        $this->withUnencryptedCookie('locale', 'es');

        $this->get('/nothing-here')->assertNotFound()->assertSee('Esta página no existe o se ha movido');
        $this->post('/login', [])->assertSessionHasErrors(['email' => 'El campo correo electrónico es obligatorio.']);
    }

    public function test_every_language_translates_every_text(): void
    {
        $views = collect(File::allFiles(resource_path('views')))->map(fn ($file) => Blade::compileString($file->getContents()));
        $code = collect(File::allFiles(app_path()))->map(fn ($file) => $file->getContents());
        $used = $views->concat($code)->flatMap(function ($php) {
            $tokens = array_values(array_filter(token_get_all($php), fn ($token) => ! is_array($token) || $token[0] !== T_WHITESPACE));

            return collect($tokens)->keys()
                ->filter(fn ($i) => is_array($tokens[$i]) && in_array($tokens[$i][1], ['__', 'trans_choice'], true) && ($tokens[$i + 2][0] ?? null) === T_CONSTANT_ENCAPSED_STRING)
                ->map(fn ($i) => stripslashes(substr($tokens[$i + 2][1], 1, -1)));
        })->reject(fn ($text) => str_starts_with($text, 'auth.'))
            ->concat([...GameEvent::TYPES, ...array_values(GameEvent::ANNULMENTS), ...array_values(Game::SUSPENSIONS), ...array_values(Game::FORFEITS), ...array_values(Title::CRITERIA)])
            ->concat(array_map(fn ($position) => str_replace('_', ' ', $position), Player::POSITIONS))
            ->unique();
        $this->assertContains('Log in', $used);
        $this->assertContains('Team created successfully.', $used);

        $names = function (string $text) {
            preg_match_all('/:[a-z]+\d?/i', $text, $matches);

            return collect($matches[0])->unique()->sort()->values()->all();
        };
        foreach (array_diff(array_keys(config('app.locales')), ['en']) as $locale) {
            $texts = File::json(lang_path("$locale.json"));
            $this->assertSame([], $used->diff(array_keys($texts))->values()->all(), "Missing in $locale.json");
            // Only single words that are the same in both languages may stay as they are
            $same = collect($texts)->filter(fn ($translation, $text) => $translation === $text)->keys();
            $this->assertLessThan(count($texts) / 10, $same->count(), "$locale.json isn't translated");
            $this->assertSame([], $same->filter(fn ($text) => preg_match_all('/\pL{2,}/u', preg_replace('/:\w+/', '', $text)) > 1)->values()->all(), "Still in English in $locale.json");
            foreach ($texts as $text => $translation) {
                $this->assertNotSame('', $translation, "$locale: $text");
                // Dates are written with letters after a colon too, but they aren't names
                if (! str_contains($text, 'H:i')) {
                    $this->assertSame($names($text), $names($translation), "$locale: $text");
                }
            }
        }
    }

    public function test_errors_before_the_routes_are_translated(): void
    {
        $this->withUnencryptedCookie('locale', 'es');
        // In memory, because the usual file would stop the real application too
        config(['app.maintenance' => ['driver' => 'cache', 'store' => 'array']]);
        $this->app->maintenanceMode()->activate(['status' => 503]);

        $this->get('/rules')->assertServiceUnavailable()->assertSee('<html lang="es">', false)->assertSee('Volver al inicio');
    }

    public function test_month_names_and_account_emails_are_translated(): void
    {
        $user = User::factory()->create();
        $this->withUnencryptedCookie('locale', 'es')->post('/forgot-password', ['email' => $user->email])->assertSessionHasNoErrors();
        $this->assertSame('Restablece tu contraseña', Mail::mailer()->getSymfonyTransport()->messages()->sole()->getOriginalMessage()->getSubject());

        $category = (new Category(['name' => 'Senior']))->forceFill(['user_id' => $user->id, 'created_at' => '2026-01-15 12:00:00']);
        $category->save();
        $this->actingAs($user)->get(route('categories.show', $category))->assertOk()->assertSee('15 ene')->assertDontSee('15 Jan');
    }

    public function test_invented_teams_are_described_in_the_language_of_the_visitor(): void
    {
        $this->actingAs(User::factory()->create())->withUnencryptedCookie('locale', 'fr');
        $this->post(route('events.store'), ['name' => 'Copa', 'championships' => [['name' => 'Liga', 'players_per_team' => 5, 'legs' => 1, 'teams' => "Uno\r\nDos\r\nTres\r\nCuatro\r\nCinco\r\nSeis"]]])->assertSessionHasNoErrors();
        $team = Team::firstWhere('name', 'Uno');
        $this->assertNull($team->description);
        $this->get(route('teams.show', $team))->assertSee('Équipe fictive de Copa.');

        $this->withUnencryptedCookie('locale', 'es');
        $this->get(route('teams.show', $team))->assertSee('Equipo ficticio de Copa.');
        $data = ['name' => 'Uno', 'category_id' => $team->category_id];
        $this->get(route('teams.edit', $team))->assertOk()->assertSee('placeholder="Equipo ficticio de Copa."', false);
        $this->put(route('teams.update', $team), [...$data, 'description' => ''])->assertSessionHasNoErrors();
        $this->put(route('teams.update', $team), [...$data, 'description' => 'Escrita a mano'])->assertSessionHasNoErrors();
        $this->get(route('teams.show', $team))->assertSee('Escrita a mano')->assertDontSee('Equipo ficticio');
    }

    public function test_texts_with_numbers_dates_and_names_are_translated(): void
    {
        $user = User::factory()->create();
        $this->withUnencryptedCookie('locale', 'es')->actingAs($user);

        $this->post(route('categories.store'), ['name' => 'Senior'])->assertSessionHas('success', 'Categoría creada correctamente.');
        $category = Category::sole();
        $this->get(route('categories.index'))->assertOk()->assertSee('0 equipos, 0 partidos')->assertSee('Se eliminarán Senior y todos sus equipos');
        $this->assertSame('1 equipo', trans_choice(':count team|:count teams', 1));

        $this->withUnencryptedCookie('locale', 'ja')->get(route('categories.show', $category))->assertOk()->assertSee($category->created_at->format('Y年n月j日'));
    }
}
