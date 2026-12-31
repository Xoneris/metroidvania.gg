<?php

namespace Tests\Feature;

use App\Models\Games;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Inertia\Testing\AssertableInertia as Assert;
use Tests\TestCase;

class GamePageTest extends TestCase
{
    use RefreshDatabase;

    private function addGame(string $slug, string $developer = 'Dev', string $publisher = 'Pub'): void
    {
        Games::create([
            'name' => $slug,
            'slug' => $slug,
            'developer' => $developer,
            'publisher' => $publisher,
            'description' => 'Text',
            'demo' => 0,
            'early_access' => 0,
            'trailer' => '',
        ]);
    }

    private function assertStudioHasGames(string $address, array $slugs): void
    {
        $this->get($address)
            ->assertOk()
            ->assertInertia(fn (Assert $page) => $page
                ->component('SinglePage')
                ->where('games', fn ($games) => $games->pluck('slug')->all() === $slugs)
            );
    }

    public function test_a_game_is_shown_with_each_studio_on_its_own(): void
    {
        $this->addGame('well-dweller', 'Kyle Thompson', 'Kyle Thompson, Top Hat Studios, Inc.');

        $this->get('/Game/well-dweller')
            ->assertOk()
            ->assertInertia(fn (Assert $page) => $page
                ->component('GamePage')
                ->where('singleGame.slug', 'well-dweller')
                ->where('developers', ['Kyle Thompson'])
                ->where('publishers', ['Kyle Thompson', 'Top Hat Studios, Inc.'])
            );
    }

    public function test_an_unknown_game_shows_the_not_found_page(): void
    {
        $this->get('/Game/unknown')
            ->assertNotFound()
            ->assertInertia(fn (Assert $page) => $page->component('NotFound'));

        $this->get('/Game/UNKNOWN')->assertNotFound();
    }

    public function test_capital_letters_redirect_to_the_game(): void
    {
        $this->addGame('well-dweller');

        $this->get('/Game/Well-Dweller')->assertStatus(301)->assertRedirect('/Game/well-dweller');
    }

    public function test_every_wrong_address_shows_the_not_found_page_except_the_api(): void
    {
        $this->get('/nothing-here')
            ->assertNotFound()
            ->assertInertia(fn (Assert $page) => $page->component('NotFound'));

        $this->getJson('/api/nothing-here')->assertNotFound()->assertJsonStructure(['message']);
    }

    public function test_a_publisher_lists_all_its_games_however_the_name_is_written(): void
    {
        $this->addGame('well-dweller', 'Kyle Thompson', 'Kyle Thompson, Top Hat Studios, Inc.');
        $this->addGame('crypt-custodian', 'Kyle Thompson', 'Kyle Thompson, Top Hat Studios Inc');
        $this->addGame('steamdolls', 'The Shady Gentlemen', 'The Shady Gentlemen, Top Hat Studios Inc');
        $this->addGame('islets', 'Kyle Thompson', 'Armor Games Studios');

        $this->assertStudioHasGames('/publisher/' . rawurlencode('Top Hat Studios, Inc.'), ['well-dweller', 'crypt-custodian', 'steamdolls']);
        $this->assertStudioHasGames('/publisher/Kyle%20Thompson', ['well-dweller', 'crypt-custodian']);
        $this->assertStudioHasGames('/developer/Kyle%20Thompson', ['well-dweller', 'crypt-custodian', 'islets']);

        # Links to several publishers at once were used before and may still be around.
        $this->assertStudioHasGames('/publisher/' . rawurlencode('Kyle Thompson, Top Hat Studios, Inc.'), ['well-dweller', 'crypt-custodian']);
    }

    public function test_stray_quotes_around_studios_are_ignored(): void
    {
        $this->addGame('blade-chimera', '\"Team Ladybug, WSS playground\"', 'PLAYISM');

        $this->assertStudioHasGames('/developer/WSS%20playground', ['blade-chimera']);
    }
}
