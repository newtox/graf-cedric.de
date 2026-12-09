<?php

namespace Tests\Feature;

use App\Models\Game;
use App\Models\Tag;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class PublicPagesTest extends TestCase
{
    use RefreshDatabase;

    public function test_home_page_lists_latest_games(): void
    {
        $game = Game::factory()->create(['title' => 'Pixel Quest']);
        $game->tags()->attach(Tag::factory()->create());

        $this->get('/')->assertOk()->assertSee('Pixel Quest');
    }

    public function test_about_page_loads(): void
    {
        $this->get('/about')->assertOk();
    }

    public function test_games_index_loads(): void
    {
        Game::factory()->count(3)->create();

        $this->get('/games')->assertOk();
    }

    public function test_game_page_is_reachable_by_slug(): void
    {
        $game = Game::factory()->create(['title' => 'Pixel Quest']);

        $this->get('/games/'.$game->slug)->assertOk()->assertSee('Pixel Quest');
    }

    public function test_numeric_game_id_redirects_to_slug(): void
    {
        $game = Game::factory()->create();

        $this->get('/games/'.$game->id)->assertRedirect(route('games.show', $game))->assertStatus(301);
    }

    public function test_unknown_game_returns_404(): void
    {
        $this->get('/games/does-not-exist')->assertNotFound();
    }

    public function test_language_switch_stores_locale(): void
    {
        $this->from('/')->get('/language/en')->assertRedirect('/');

        $this->assertSame('en', session('locale'));
    }

    public function test_unsupported_language_is_ignored(): void
    {
        $this->from('/')->get('/language/fr');

        $this->assertNull(session('locale'));
    }
}
