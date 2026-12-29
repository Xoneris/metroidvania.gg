<?php

namespace Tests\Feature;

use App\Models\Games;
use App\Models\SubmitGames;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Storage;
use Tests\TestCase;

class SubmitGameThumbnailTest extends TestCase
{
    use RefreshDatabase;

    # 1x1 pixel images, so the tests don't need PHP's image extension
    private const PNG = 'iVBORw0KGgoAAAANSUhEUgAAAAEAAAABCAYAAAAfFcSJAAAADUlEQVR42mNk+M9QDwADhgGAWjR9awAAAABJRU5ErkJggg==';
    private const JPG = '/9j/4AAQSkZJRgABAQEASABIAAD/2wBDAP//////////////////////////////////////////////////////////////////////////////////////wAALCAABAAEBAREA/8QAFAABAAAAAAAAAAAAAAAAAAAAA//EABQQAQAAAAAAAAAAAAAAAAAAAAD/2gAIAQEAAD8AR//Z';

    protected function setUp(): void
    {
        parent::setUp();

        Storage::fake('public');
        Http::fake();
    }

    private function file(string $name, string $content): UploadedFile
    {
        return UploadedFile::fake()->createWithContent($name, $content);
    }

    private function game(array $changes = []): array
    {
        return array_merge([
            'name' => 'My Game',
            'slug' => 'my-game',
            'developer' => 'Dev',
            'publisher' => 'Pub',
            'description' => 'Text',
            'release_window' => '2027',
            'demo' => 0,
            'early_access' => 0,
            'trailer' => 'https://www.youtube.com/watch?v=x',
        ], $changes);
    }

    private function assertRejected(array $changes, string $field): void
    {
        $files = Storage::disk('public')->allFiles();
        $submitted = SubmitGames::count();

        $this->post('/SubmitGames', $this->game($changes))->assertSessionHasErrors($field);

        $this->assertSame($files, Storage::disk('public')->allFiles());
        $this->assertSame($submitted, SubmitGames::count());
        Http::assertNothingSent();
    }

    public function test_a_jpg_is_accepted(): void
    {
        foreach (['jpg', 'jpeg', 'JPG'] as $i => $extension) {
            $this->post('/SubmitGames', $this->game([
                'slug' => "game-$i",
                'thumbnail' => $this->file("a.$extension", base64_decode(self::JPG)),
            ]))->assertSessionHasNoErrors();

            Storage::disk('public')->assertExists("thumbnails/game-$i.jpg");
        }

        $this->assertSame(3, SubmitGames::count());
    }

    public function test_a_png_is_saved_with_a_jpg_name(): void
    {
        $this->post('/SubmitGames', $this->game([
            'thumbnail' => $this->file('a.png', base64_decode(self::PNG)),
        ]))->assertSessionHasNoErrors();

        $this->assertSame(['thumbnails/my-game.jpg'], Storage::disk('public')->allFiles());
        $this->assertSame(1, SubmitGames::where('slug', 'my-game')->count());
        Http::assertSent(fn ($request) => str_ends_with($request['embeds'][0]['image']['url'], '/my-game.jpg'));
    }

    public function test_other_files_are_rejected(): void
    {
        $php = '<?php echo 1;';

        $this->assertRejected(['thumbnail' => $this->file('a.php', $php)], 'thumbnail');
        $this->assertRejected(['thumbnail' => $this->file('a.jpg', $php)], 'thumbnail');
        $this->assertRejected(['thumbnail' => $this->file('a.php', base64_decode(self::JPG))], 'thumbnail');
        $this->assertRejected(['thumbnail' => $this->file('a.png', "\x89PNG\r\n\x1a\n" . $php)], 'thumbnail');
        $this->assertRejected(['thumbnail' => $this->file('a.svg', '<svg xmlns="http://www.w3.org/2000/svg"/>')], 'thumbnail');
        $this->assertRejected(['thumbnail' => $this->file('a.gif', base64_decode('R0lGODlhAQABAAAAACH5BAEAAAAALAAAAAABAAEAAAIBAAA='))], 'thumbnail');
        $this->assertRejected(['thumbnail' => 'a.jpg'], 'thumbnail');
        $this->assertRejected([], 'thumbnail');
    }

    public function test_an_existing_thumbnail_is_never_overwritten(): void
    {
        $image = fn () => $this->file('a.png', base64_decode(self::PNG));

        Storage::disk('public')->put('thumbnails/my-game.jpg', 'original');
        $this->assertRejected(['thumbnail' => $image()], 'slug');
        Storage::disk('public')->assertExists('thumbnails/my-game.jpg', 'original');

        Games::create($this->game(['slug' => 'on-the-site']));
        $this->assertRejected(['slug' => 'on-the-site', 'thumbnail' => $image()], 'slug');

        SubmitGames::create($this->game(['slug' => 'submitted']));
        $this->assertRejected(['slug' => 'submitted', 'thumbnail' => $image()], 'slug');
    }

    public function test_the_slug_can_not_point_to_another_folder(): void
    {
        foreach (['../my-game', 'a/b', 'a\\b', "a\0b", '', null, ['a']] as $slug) {
            $this->assertRejected([
                'slug' => $slug,
                'thumbnail' => $this->file('a.png', base64_decode(self::PNG)),
            ], 'slug');
        }
    }

    public function test_nothing_is_saved_when_the_game_can_not_be_stored(): void
    {
        $this->post('/SubmitGames', $this->game([
            'developer' => null,
            'thumbnail' => $this->file('a.png', base64_decode(self::PNG)),
        ]))->assertServerError();

        $this->assertSame([], Storage::disk('public')->allFiles());
        $this->assertSame(0, SubmitGames::count());
    }

    public function test_the_dashboard_can_still_replace_a_thumbnail(): void
    {
        Storage::disk('public')->put('thumbnails/my-game.jpg', 'original');

        $this->actingAs(User::factory()->create())->post('/Game/New', $this->game([
            'thumbnail' => $this->file('a.png', base64_decode(self::PNG)),
        ]))->assertSuccessful();

        $this->assertSame(['thumbnails/my-game.jpg'], Storage::disk('public')->allFiles());
        Storage::disk('public')->assertExists('thumbnails/my-game.jpg', base64_decode(self::PNG));
    }
}
