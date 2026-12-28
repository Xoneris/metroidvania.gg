<?php

namespace Tests\Feature;

use App\Models\Games;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class SearchTest extends TestCase
{
    use RefreshDatabase;

    private function addGame(string $name, string $slug): void
    {
        Games::create([
            'name' => $name,
            'slug' => $slug,
            'developer' => 'Dev',
            'publisher' => 'Pub',
            'description' => 'Text',
            'demo' => 0,
            'early_access' => 0,
            'trailer' => '',
        ]);
    }

    public function test_it_finds_games_by_part_of_the_name(): void
    {
        $this->addGame('Hollow Knight', 'hollow-knight');
        $this->addGame('Blade of the Knight', 'blade-of-the-knight');
        $this->addGame('Ori', 'ori');

        $this->getJson('/search?q=KNIGHT')
            ->assertOk()
            ->assertJsonCount(2)
            ->assertJsonPath('0.name', 'Blade of the Knight')
            ->assertJsonPath('1.slug', 'hollow-knight');
    }

    public function test_it_returns_nothing_below_three_letters(): void
    {
        $this->addGame('Ori', 'ori');

        $this->getJson('/search?q=or')->assertOk()->assertExactJson([]);
        $this->getJson('/search?q=%20or%20')->assertOk()->assertExactJson([]);
        $this->getJson('/search')->assertOk()->assertExactJson([]);
        $this->getJson('/search?q[]=ori')->assertOk()->assertExactJson([]);
    }

    public function test_wildcard_characters_are_matched_literally(): void
    {
        $this->addGame('Ori', 'ori');
        $this->addGame('100%!_Game', '100-game');

        $this->getJson('/search?q=%25%25%25')->assertOk()->assertExactJson([]);
        $this->getJson('/search?q=___')->assertOk()->assertExactJson([]);
        $this->getJson('/search?q=' . urlencode('%!_'))->assertOk()->assertJsonCount(1);
    }
}
