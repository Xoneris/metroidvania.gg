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

    private function assertFinds(string $search, array $names): void
    {
        $found = $this->getJson('/search?q=' . urlencode($search))->assertOk()->json('*.name');
        $this->assertSame($names, $found, "Search: {$search}");
    }

    public function test_punctuation_accents_and_word_order_do_not_matter(): void
    {
        $lotus = "B\u{014D}: Path of the Teal Lotus";
        foreach (['Hollow Knight: Silksong', "Alwa's Legacy", 'Bio-Gun', 'B.I.O.T.A.', $lotus] as $i => $name) {
            $this->addGame($name, "game-{$i}");
        }

        $this->assertFinds('hollow knight silksong', ['Hollow Knight: Silksong']);
        $this->assertFinds('silksong hollow', ['Hollow Knight: Silksong']);
        $this->assertFinds('knight:silk', ['Hollow Knight: Silksong']);
        $this->assertFinds('alwas legacy', ["Alwa's Legacy"]);
        $this->assertFinds("alwa\u{2019}s", ["Alwa's Legacy"]);
        $this->assertFinds('bio gun', ['Bio-Gun']);
        $this->assertFinds('biogun', ['Bio-Gun']);
        $this->assertFinds('bio-gun', ['Bio-Gun']);
        $this->assertFinds('biota', ['B.I.O.T.A.']);
        $this->assertFinds('b.i.o.t.a', ['B.I.O.T.A.']);
        $this->assertFinds('bo path', [$lotus]);
        $this->assertFinds("b\u{014D}: path", [$lotus]);
        $this->assertFinds('hollow lotus', []);
    }

    public function test_best_matches_come_first(): void
    {
        foreach (['Akatori', 'Tales of Ori', 'Ori and the Will of the Wisps', 'Minoria', 'Ori and the Blind Forest'] as $i => $name) {
            $this->addGame($name, "game-{$i}");
        }

        $this->assertFinds('ori', [
            'Ori and the Blind Forest',
            'Ori and the Will of the Wisps',
            'Tales of Ori',
            'Akatori',
            'Minoria',
        ]);
    }

    public function test_a_search_of_only_symbols_finds_nothing(): void
    {
        $this->addGame('Ori', 'ori');

        $this->assertFinds('%%%', []);
        $this->assertFinds('___', []);
    }
}
