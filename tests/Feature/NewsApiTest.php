<?php

namespace Tests\Feature;

use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class NewsApiTest extends TestCase
{
    use RefreshDatabase;

    private array $news = [
        'title' => 'Noticia',
        'content' => 'Contenido',
        'source' => 'Prueba',
        'url' => 'https://example.com/noticia',
    ];

    public function test_guests_cannot_create_news(): void
    {
        $this->postJson('/api/news', $this->news)->assertUnauthorized();

        $this->assertDatabaseCount('news', 0);
    }

    public function test_invalid_tokens_cannot_create_news(): void
    {
        $this->withToken('token-falso')->postJson('/api/news', $this->news)->assertUnauthorized();

        $this->assertDatabaseCount('news', 0);
    }

    public function test_news_can_be_created_with_a_token(): void
    {
        $token = User::factory()->create()->createToken('test')->plainTextToken;

        $this->withToken($token)->postJson('/api/news', $this->news)->assertCreated();

        $this->assertDatabaseHas('news', ['url' => $this->news['url']]);
    }
}
